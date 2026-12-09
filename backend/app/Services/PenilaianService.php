<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Juri;
use App\Models\Karya;
use App\Models\KriteriaPenilaian;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PenilaianService
{
    public function __construct(
        protected ?AuditLogService $auditLogService = null
    ) {
        $this->auditLogService ??= app(AuditLogService::class);
    }

    /**
     * Daftar karya berstatus lolos yang ditugaskan kepada juri melalui jadwal_juri.
     */
    public function assignedWorksForJudge(Juri $juri, ?int $festivalId = null): Collection
    {
        $jadwalsQuery = $juri->jadwal()
            ->whereNotIn('jadwal.status', ['dibatalkan']);

        if ($festivalId !== null) {
            $jadwalsQuery->where('jadwal.festival_id', $festivalId);
        }

        $jadwals = $jadwalsQuery->get(['jadwal.id', 'jadwal.festival_id', 'jadwal.karya_id', 'jadwal.jenis']);

        $assignedKaryaIds = $jadwals->pluck('karya_id')->filter()->unique()->values()->all();

        $existingAssessedIds = Penilaian::query()
            ->where('juri_id', $juri->id)
            ->pluck('karya_id')
            ->unique()
            ->all();

        $generalJuryFestivalIds = $jadwals
            ->filter(fn ($j) => $j->karya_id === null && in_array($j->jenis, ['penjurian', 'presentasi', 'demo'], true))
            ->pluck('festival_id')
            ->unique()
            ->values()
            ->all();

        $explicitIds = array_values(array_unique(array_merge($assignedKaryaIds, $existingAssessedIds)));

        if (empty($explicitIds) && empty($generalJuryFestivalIds)) {
            return new Collection();
        }

        return Karya::query()
            ->with(['festival', 'submitter', 'penilaians' => fn ($q) => $q->where('juri_id', $juri->id)->with('detail')])
            ->where('status', 'lolos')
            ->when($festivalId !== null, fn ($q) => $q->where('festival_id', $festivalId))
            ->where(function ($q) use ($explicitIds, $generalJuryFestivalIds): void {
                if (! empty($explicitIds)) {
                    $q->whereIn('id', $explicitIds);
                }

                if (! empty($generalJuryFestivalIds)) {
                    $q->orWhereIn('festival_id', $generalJuryFestivalIds);
                }
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Memastikan juri memang ditugaskan untuk menilai karya ini (kecuali override panitia).
     */
    public function isJudgeAssignedToWork(Juri $juri, Karya $karya): bool
    {
        return $juri->jadwal()
            ->where('jadwal.festival_id', $karya->festival_id)
            ->whereNotIn('jadwal.status', ['dibatalkan'])
            ->where(function ($q) use ($karya): void {
                $q->where('jadwal.karya_id', $karya->id)
                    ->orWhere(function ($sub): void {
                        $sub->whereNull('jadwal.karya_id')
                            ->whereIn('jadwal.jenis', ['penjurian', 'presentasi', 'demo']);
                    });
            })
            ->exists();
    }

    /**
     * Simpan atau perbarui penilaian (draft) beserta rincian skor per kriteria.
     *
     * @param  array<string, mixed>  $data
     */
    public function upsertAssessment(array $data, ?Penilaian $existing = null): Penilaian
    {
        return DB::transaction(function () use ($data, $existing): Penilaian {
            $karyaId = $existing ? $existing->karya_id : (int) ($data['karya_id'] ?? 0);
            $juriId = $existing ? $existing->juri_id : (int) ($data['juri_id'] ?? 0);
            $tahap = (string) ($data['tahap'] ?? ($existing?->tahap ?? 'seleksi'));

            $karya = Karya::find($karyaId);
            if (! $karya) {
                throw new DomainException('Karya tidak ditemukan.', 404);
            }

            if ($karya->status !== 'lolos') {
                throw new DomainException('Hanya karya berstatus lolos kurasi yang dapat dinilai.', 422);
            }

            $juri = Juri::find($juriId);
            if (! $juri || ! $juri->aktif) {
                throw new DomainException('Juri tidak ditemukan atau berstatus nonaktif.', 422);
            }

            if ($existing) {
                $penilaian = Penilaian::whereKey($existing->id)->lockForUpdate()->firstOrFail();
            } else {
                $penilaian = Penilaian::query()
                    ->where('karya_id', $karya->id)
                    ->where('juri_id', $juri->id)
                    ->where('tahap', $tahap)
                    ->lockForUpdate()
                    ->first();

                if ($penilaian) {
                    throw new DomainException(
                        'Penilaian untuk kombinasi karya, juri, dan tahap tersebut sudah ada.',
                        409
                    );
                }
            }

            if ($penilaian && $penilaian->status === 'final') {
                throw new DomainException('Penilaian final sudah dikunci dan tidak dapat diubah.', 409);
            }

            $details = $data['details'] ?? [];
            $validatedDetails = $this->validateDetails($karya, $details);

            if (! $penilaian) {
                $penilaian = Penilaian::create([
                    'karya_id' => $karya->id,
                    'juri_id'  => $juri->id,
                    'tahap'    => $tahap,
                    'catatan'  => $data['catatan'] ?? null,
                    'status'   => 'draft',
                ]);
            } else {
                $penilaian->update([
                    'catatan' => array_key_exists('catatan', $data) ? $data['catatan'] : $penilaian->catatan,
                ]);
            }

            if (! empty($validatedDetails)) {
                $submittedKriteriaIds = [];

                foreach ($validatedDetails as $item) {
                    $submittedKriteriaIds[] = $item['kriteria_id'];

                    PenilaianDetail::updateOrCreate(
                        [
                            'penilaian_id' => $penilaian->id,
                            'kriteria_id'  => $item['kriteria_id'],
                        ],
                        [
                            'skor'     => $item['skor'],
                            'komentar' => $item['komentar'] ?? null,
                        ]
                    );
                }

                if (($data['replace_details'] ?? true) === true) {
                    $penilaian->detail()
                        ->whereNotIn('kriteria_id', $submittedKriteriaIds)
                        ->delete();
                }
            }

            $penilaian->hitungTotalSkor();

            $this->auditLogService->record(
                $existing ? 'assessment.updated' : 'assessment.created',
                $penilaian,
                null,
                $penilaian->only(['karya_id', 'juri_id', 'tahap', 'total_skor', 'status']),
                "Penilaian karya #{$penilaian->karya_id} oleh juri #{$penilaian->juri_id} disimpan."
            );

            if (($data['status'] ?? null) === 'final') {
                return $this->finalize($penilaian);
            }

            return $penilaian->fresh(['karya', 'juri', 'detail.kriteria']);
        });
    }

    /**
     * Finalisasi dan kunci penilaian (tidak dapat diubah/dihapus lagi).
     */
    public function finalize(Penilaian $penilaian): Penilaian
    {
        return DB::transaction(function () use ($penilaian): Penilaian {
            $locked = Penilaian::whereKey($penilaian->id)
                ->with(['karya', 'detail.kriteria'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'final') {
                throw new DomainException('Penilaian ini sudah difinalisasi dan dikunci.', 409);
            }

            $requiredIds = KriteriaPenilaian::query()
                ->where('festival_id', $locked->karya->festival_id)
                ->pluck('id')
                ->all();

            $filledIds = $locked->detail->pluck('kriteria_id')->unique()->all();

            if (empty($filledIds)) {
                throw new DomainException('Minimal satu rincian skor kriteria harus diisi sebelum finalisasi.', 422);
            }

            $missingIds = array_diff($requiredIds, $filledIds);
            if (! empty($requiredIds) && ! empty($missingIds)) {
                throw new DomainException(
                    'Seluruh kriteria penilaian festival wajib diisi sebelum finalisasi.',
                    422
                );
            }

            $locked->status = 'final';
            $locked->dinilai_pada = now();
            $locked->hitungTotalSkor();

            $this->auditLogService->record(
                'assessment.finalized',
                $locked,
                ['status' => 'draft'],
                $locked->only(['karya_id', 'juri_id', 'tahap', 'total_skor', 'status']),
                "Penilaian karya #{$locked->karya_id} oleh juri #{$locked->juri_id} difinalisasi dan dikunci."
            );

            return $locked->fresh(['karya', 'juri', 'detail.kriteria']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $details
     * @return array<int, array{kriteria_id: int, skor: float, komentar: ?string}>
     */
    private function validateDetails(Karya $karya, array $details): array
    {
        if (empty($details)) {
            return [];
        }

        $kriteriaMap = KriteriaPenilaian::query()
            ->where('festival_id', $karya->festival_id)
            ->get()
            ->keyBy('id');

        $seen = [];
        $result = [];

        foreach ($details as $item) {
            $kriteriaId = (int) ($item['kriteria_id'] ?? 0);

            if (isset($seen[$kriteriaId])) {
                throw new DomainException('Kriteria penilaian tidak boleh duplikat dalam satu penilaian.', 422);
            }

            $kriteria = $kriteriaMap->get($kriteriaId);
            if (! $kriteria) {
                throw new DomainException(
                    "Kriteria penilaian ID {$kriteriaId} tidak ditemukan pada festival karya ini.",
                    422
                );
            }

            $skor = (float) ($item['skor'] ?? -1);
            if ($skor < (float) $kriteria->skor_min || $skor > (float) $kriteria->skor_maks) {
                throw new DomainException(
                    "Skor untuk kriteria '{$kriteria->nama}' harus antara {$kriteria->skor_min} dan {$kriteria->skor_maks}.",
                    422
                );
            }

            $seen[$kriteriaId] = true;
            $result[] = [
                'kriteria_id' => $kriteriaId,
                'skor'        => $skor,
                'komentar'    => isset($item['komentar']) ? (string) $item['komentar'] : null,
            ];
        }

        return $result;
    }
}
