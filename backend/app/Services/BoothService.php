<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Booth;
use App\Models\BoothPenghuni;
use App\Models\Karya;
use App\Models\Mitra;
use App\Models\Sponsor;
use Illuminate\Support\Facades\DB;

class BoothService
{
    public function __construct(
        protected ?AuditLogService $auditLogService = null
    ) {
        $this->auditLogService ??= app(AuditLogService::class);
    }

    /**
     * Alokasikan penghuni (tepat 1 dari karya, sponsor, atau mitra) ke booth.
     * Menegakkan BR-03 (maksimal 2 karya dari kampus yang sama dalam 1 booth kampus),
     * BR-04 (sponsor sekaligus exhibitor tidak menggandakan booth aktif pada festival sama),
     * dan BR-05 (anti bentrok/double-booking booth).
     *
     * @param  array<string, mixed>  $data
     */
    public function allocateOccupant(Booth $booth, array $data, ?BoothPenghuni $existing = null): BoothPenghuni
    {
        return DB::transaction(function () use ($booth, $data, $existing): BoothPenghuni {
            $lockedBooth = Booth::whereKey($booth->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooth->status === 'tidak_tersedia') {
                throw new DomainException('Booth berstatus tidak tersedia dan tidak dapat dialokasikan.', 422);
            }

            $karyaId = ! empty($data['karya_id']) ? (int) $data['karya_id'] : null;
            $sponsorId = ! empty($data['sponsor_id']) ? (int) $data['sponsor_id'] : null;
            $mitraId = ! empty($data['mitra_id']) ? (int) $data['mitra_id'] : null;

            $selectedEntities = array_filter([$karyaId, $sponsorId, $mitraId], fn ($v) => $v !== null);
            if (count($selectedEntities) !== 1) {
                throw new DomainException(
                    'Penghuni booth wajib memilih tepat satu entitas: karya_id, sponsor_id, atau mitra_id.',
                    422
                );
            }

            $tanggal = (string) ($data['tanggal'] ?? $existing?->tanggal?->format('Y-m-d'));
            $jamMulai = $this->normalizeTime((string) ($data['jam_mulai'] ?? $existing?->jam_mulai));
            $jamSelesai = $this->normalizeTime((string) ($data['jam_selesai'] ?? $existing?->jam_selesai));

            if ($jamSelesai <= $jamMulai) {
                throw new DomainException('Jam selesai harus lebih besar dari jam mulai.', 422);
            }

            $karya = null;
            $defaultName = null;

            if ($karyaId !== null) {
                $karya = Karya::with('submitter')->find($karyaId);
                if (! $karya || (int) $karya->festival_id !== (int) $lockedBooth->festival_id) {
                    throw new DomainException('Karya tidak ditemukan pada festival booth ini.', 422);
                }

                if ($karya->status !== 'lolos') {
                    throw new DomainException('Hanya karya berstatus lolos kurasi yang dapat menempati booth.', 422);
                }

                $defaultName = $karya->judul;
            } elseif ($sponsorId !== null) {
                $sponsor = Sponsor::find($sponsorId);
                if (! $sponsor) {
                    throw new DomainException('Sponsor tidak ditemukan.', 422);
                }

                $defaultName = $sponsor->nama;
            } elseif ($mitraId !== null) {
                $mitra = Mitra::find($mitraId);
                if (! $mitra) {
                    throw new DomainException('Mitra tidak ditemukan.', 422);
                }

                $defaultName = $mitra->nama;
            }

            $status = (string) ($data['status'] ?? $existing?->status ?? 'dipesan');

            // BR-04 & UAT 04: Organisasi sponsor sekaligus exhibitor tidak boleh menggandakan booth aktif pada edisi festival sama
            if (! in_array($status, ['batal', 'selesai'], true) && ($sponsorId !== null || $mitraId !== null)) {
                $normalizedOrg = $this->normalizeInstitution($defaultName);

                $duplicateOrgBooth = BoothPenghuni::query()
                    ->with(['sponsor:id,nama', 'mitra:id,nama'])
                    ->whereHas('booth', fn ($q) => $q->where('festival_id', $lockedBooth->festival_id))
                    ->where('booth_id', '!=', $lockedBooth->id)
                    ->whereNotIn('status', ['batal', 'selesai'])
                    ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->where(function ($q) use ($sponsorId, $mitraId, $normalizedOrg): void {
                        if ($sponsorId !== null) {
                            $q->orWhere('sponsor_id', $sponsorId);
                        }
                        if ($mitraId !== null) {
                            $q->orWhere('mitra_id', $mitraId);
                        }
                        if ($normalizedOrg !== '') {
                            $q->orWhereHas('sponsor', fn ($s) => $s->whereRaw('LOWER(TRIM(nama)) = ?', [$normalizedOrg]))
                                ->orWhereHas('mitra', fn ($m) => $m->whereRaw('LOWER(TRIM(nama)) = ?', [$normalizedOrg]));
                        }
                    })
                    ->exists();

                if ($duplicateOrgBooth) {
                    throw new DomainException(
                        'Organisasi sponsor/exhibitor ini sudah memiliki alokasi booth aktif pada festival ini (BR-04 melarang penggandaan booth).',
                        409
                    );
                }
            }

            if (! in_array($status, ['batal', 'selesai'], true)) {
                $overlaps = BoothPenghuni::query()
                    ->with('karya.submitter')
                    ->where('booth_id', $lockedBooth->id)
                    ->whereDate('tanggal', $tanggal)
                    ->whereNotIn('status', ['batal', 'selesai'])
                    ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->where('jam_mulai', '<', $jamSelesai)
                    ->where('jam_selesai', '>', $jamMulai)
                    ->get();

                if ($overlaps->isNotEmpty()) {
                    $allowedCampusShare = $this->canShareCampusBooth($karya, $overlaps);

                    if (! $allowedCampusShare) {
                        throw new DomainException(
                            'Booth sudah dialokasikan pada rentang waktu tersebut (bentrok penempatan).',
                            409
                        );
                    }
                }
            }

            $payload = [
                'booth_id'    => $lockedBooth->id,
                'karya_id'    => $karyaId,
                'sponsor_id'  => $sponsorId,
                'mitra_id'    => $mitraId,
                'nama_tampil' => ! empty($data['nama_tampil']) ? (string) $data['nama_tampil'] : $defaultName,
                'tanggal'     => $tanggal,
                'jam_mulai'   => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'status'      => $status,
                'catatan'     => $data['catatan'] ?? $existing?->catatan,
            ];

            if ($existing) {
                $existing->update($payload);
                $occupant = $existing->fresh(['booth', 'karya', 'sponsor', 'mitra']);
            } else {
                $occupant = BoothPenghuni::create($payload)->load(['booth', 'karya', 'sponsor', 'mitra']);
            }

            $this->syncBoothStatus($lockedBooth);

            $this->auditLogService->record(
                $existing ? 'booth_occupant.updated' : 'booth_occupant.allocated',
                $occupant,
                null,
                $occupant->only(['booth_id', 'karya_id', 'sponsor_id', 'mitra_id', 'nama_tampil', 'tanggal', 'status']),
                "Alokasi penghuni '{$occupant->nama_tampil}' pada booth {$lockedBooth->kode}."
            );

            return $occupant;
        });
    }

    /**
     * Check-in penghuni booth pada hari acara.
     */
    public function checkInOccupant(BoothPenghuni $occupant): BoothPenghuni
    {
        return DB::transaction(function () use ($occupant): BoothPenghuni {
            $lockedOccupant = BoothPenghuni::whereKey($occupant->id)->lockForUpdate()->firstOrFail();
            $lockedBooth = Booth::whereKey($lockedOccupant->booth_id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedOccupant->status, ['batal', 'selesai'], true)) {
                throw new DomainException('Alokasi penghuni yang sudah batal atau selesai tidak dapat check-in.', 422);
            }

            if ($lockedOccupant->status === 'check_in') {
                throw new DomainException('Penghuni booth ini sudah melakukan check-in.', 409);
            }

            $lockedOccupant->update([
                'status'        => 'check_in',
                'check_in_pada' => now(),
            ]);

            $this->syncBoothStatus($lockedBooth);

            $this->auditLogService->record(
                'booth_occupant.checked_in',
                $lockedOccupant,
                ['status' => 'dipesan'],
                ['status' => 'check_in', 'booth_id' => $lockedBooth->id],
                "Check-in penghuni '{$lockedOccupant->nama_tampil}' di booth {$lockedBooth->kode}."
            );

            return $lockedOccupant->fresh(['booth', 'karya', 'sponsor', 'mitra']);
        });
    }

    /**
     * Hapus alokasi penghuni dan sinkronkan status ketersediaan booth.
     */
    public function removeOccupant(BoothPenghuni $occupant): void
    {
        DB::transaction(function () use ($occupant): void {
            $lockedBooth = Booth::whereKey($occupant->booth_id)->lockForUpdate()->firstOrFail();
            $snapshot = $occupant->only(['id', 'booth_id', 'nama_tampil', 'status']);
            $occupant->delete();
            $this->syncBoothStatus($lockedBooth);

            $this->auditLogService->record(
                'booth_occupant.removed',
                'BoothPenghuni',
                $snapshot,
                null,
                "Alokasi penghuni '{$snapshot['nama_tampil']}' dihapus dari booth {$lockedBooth->kode}."
            );
        });
    }

    /**
     * BR-03: 1 booth kampus dapat menampung maksimal 2 karya dari institusi kampus yang sama.
     */
    private function canShareCampusBooth(?Karya $incomingKarya, $overlaps): bool
    {
        if (! $incomingKarya || $overlaps->count() >= 2) {
            return false;
        }

        $incomingInstitution = $this->normalizeInstitution($incomingKarya->submitter?->institusi);
        if ($incomingInstitution === '') {
            return false;
        }

        foreach ($overlaps as $existingOccupant) {
            if (! $existingOccupant->karya_id || ! $existingOccupant->karya) {
                return false;
            }

            if ((int) $existingOccupant->karya_id === (int) $incomingKarya->id) {
                return false;
            }

            $existingInstitution = $this->normalizeInstitution($existingOccupant->karya->submitter?->institusi);
            if ($existingInstitution === '' || $existingInstitution !== $incomingInstitution) {
                return false;
            }
        }

        return true;
    }

    private function normalizeInstitution(?string $institution): string
    {
        return mb_strtolower(trim((string) $institution));
    }

    private function syncBoothStatus(Booth $booth): void
    {
        if ($booth->status === 'tidak_tersedia') {
            return;
        }

        $activeStatuses = $booth->penghunis()
            ->whereNotIn('status', ['batal', 'selesai'])
            ->pluck('status');

        if ($activeStatuses->contains('check_in')) {
            $booth->update(['status' => 'terisi']);
        } elseif ($activeStatuses->isNotEmpty()) {
            $booth->update(['status' => 'dipesan']);
        } else {
            $booth->update(['status' => 'tersedia']);
        }
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}
