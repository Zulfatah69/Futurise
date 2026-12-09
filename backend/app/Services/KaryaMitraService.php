<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Karya;
use App\Models\KaryaMitra;
use App\Models\KaryaMitraHasil;
use App\Models\KaryaMitraKontribusi;
use App\Models\Mitra;
use Illuminate\Support\Facades\DB;

class KaryaMitraService
{
    /**
     * Buat kolaborasi baru antara karya lolos kurasi dan mitra aktif.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPartnership(array $data): KaryaMitra
    {
        return DB::transaction(function () use ($data): KaryaMitra {
            $karya = Karya::find((int) ($data['karya_id'] ?? 0));
            if (! $karya) {
                throw new DomainException('Karya tidak ditemukan.', 404);
            }

            if ($karya->status !== 'lolos') {
                throw new DomainException('Kolaborasi hanya dapat dibuat untuk karya yang berstatus lolos kurasi.', 422);
            }

            $mitra = Mitra::find((int) ($data['mitra_id'] ?? 0));
            if (! $mitra || ! $mitra->aktif) {
                throw new DomainException('Mitra tidak ditemukan atau berstatus nonaktif.', 422);
            }

            $peran = (string) $data['peran'];

            $duplicate = KaryaMitra::query()
                ->where('karya_id', $karya->id)
                ->where('mitra_id', $mitra->id)
                ->where('peran', $peran)
                ->exists();

            if ($duplicate) {
                throw new DomainException(
                    'Kolaborasi dengan kombinasi karya, mitra, dan peran yang sama sudah terdaftar.',
                    409
                );
            }

            $this->assertValidDates($data['tanggal_mulai'] ?? null, $data['tanggal_selesai'] ?? null);

            $status = (string) ($data['status'] ?? 'diusulkan');
            $persetujuanMitra = (bool) ($data['persetujuan_mitra'] ?? false);
            $persetujuanPeserta = (bool) ($data['persetujuan_peserta'] ?? false);

            $this->assertApprovalRules($status, $persetujuanMitra, $persetujuanPeserta);

            $partnership = KaryaMitra::create([
                'karya_id'            => $karya->id,
                'mitra_id'            => $mitra->id,
                'peran'               => $peran,
                'ringkasan'           => $data['ringkasan'] ?? null,
                'status'              => $status,
                'tanggal_mulai'       => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai'     => $data['tanggal_selesai'] ?? null,
                'persetujuan_mitra'   => $persetujuanMitra,
                'persetujuan_peserta' => $persetujuanPeserta,
                'tampil_publik'       => array_key_exists('tampil_publik', $data) ? (bool) $data['tampil_publik'] : true,
                'kepemilikan_hki'     => $data['kepemilikan_hki'] ?? 'belum_ditentukan',
                'nomor_perjanjian'    => $data['nomor_perjanjian'] ?? null,
                'dokumen_perjanjian'  => $data['dokumen_perjanjian'] ?? null,
                'urutan'              => (int) ($data['urutan'] ?? 0),
            ]);

            return $partnership->load(['karya', 'mitra', 'kontribusis', 'hasils']);
        });
    }

    /**
     * Perbarui data & status kolaborasi karya-mitra dengan row locking.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePartnership(KaryaMitra $partnership, array $data): KaryaMitra
    {
        return DB::transaction(function () use ($partnership, $data): KaryaMitra {
            $locked = KaryaMitra::whereKey($partnership->id)->lockForUpdate()->firstOrFail();

            $karyaId = (int) ($data['karya_id'] ?? $locked->karya_id);
            $mitraId = (int) ($data['mitra_id'] ?? $locked->mitra_id);
            $peran = (string) ($data['peran'] ?? $locked->peran);

            $duplicate = KaryaMitra::query()
                ->where('karya_id', $karyaId)
                ->where('mitra_id', $mitraId)
                ->where('peran', $peran)
                ->where('id', '!=', $locked->id)
                ->exists();

            if ($duplicate) {
                throw new DomainException(
                    'Kolaborasi dengan kombinasi karya, mitra, dan peran yang sama sudah terdaftar.',
                    409
                );
            }

            $mulai = array_key_exists('tanggal_mulai', $data)
                ? $data['tanggal_mulai']
                : $locked->tanggal_mulai?->format('Y-m-d');
            $selesai = array_key_exists('tanggal_selesai', $data)
                ? $data['tanggal_selesai']
                : $locked->tanggal_selesai?->format('Y-m-d');

            $this->assertValidDates($mulai, $selesai);

            $status = (string) ($data['status'] ?? $locked->status);
            $persetujuanMitra = array_key_exists('persetujuan_mitra', $data)
                ? (bool) $data['persetujuan_mitra']
                : (bool) $locked->persetujuan_mitra;
            $persetujuanPeserta = array_key_exists('persetujuan_peserta', $data)
                ? (bool) $data['persetujuan_peserta']
                : (bool) $locked->persetujuan_peserta;

            $this->assertApprovalRules($status, $persetujuanMitra, $persetujuanPeserta);

            $locked->update($data);

            return $locked->fresh(['karya', 'mitra', 'kontribusis', 'hasils']);
        });
    }

    /**
     * Ringkasan pemantauan tindak lanjut kolaborasi (H+30).
     *
     * @return array<string, mixed>
     */
    public function getFollowUpSummary(?int $festivalId = null): array
    {
        $query = KaryaMitra::query();
        if ($festivalId !== null) {
            $query->whereHas('karya', fn ($q) => $q->where('festival_id', $festivalId));
        }

        $partnershipIds = (clone $query)->pluck('id')->all();

        $byStatus = (clone $query)
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->all();

        $totalKontribusiNilai = empty($partnershipIds)
            ? 0.0
            : (float) KaryaMitraKontribusi::whereIn('karya_mitra_id', $partnershipIds)->sum('nilai');

        $totalHasil = empty($partnershipIds)
            ? 0
            : KaryaMitraHasil::whereIn('karya_mitra_id', $partnershipIds)->count();

        $totalNilaiHasil = empty($partnershipIds)
            ? 0.0
            : (float) KaryaMitraHasil::whereIn('karya_mitra_id', $partnershipIds)->sum('nilai');

        return [
            'festival_id'             => $festivalId,
            'total_kolaborasi'        => count($partnershipIds),
            'berdasarkan_status'      => $byStatus,
            'total_nilai_kontribusi'  => round($totalKontribusiNilai, 2),
            'total_luaran_hasil'      => $totalHasil,
            'total_nilai_luaran'      => round($totalNilaiHasil, 2),
        ];
    }

    private function assertValidDates(?string $mulai, ?string $selesai): void
    {
        if ($mulai !== null && $selesai !== null && $selesai < $mulai) {
            throw new DomainException('Tanggal selesai kolaborasi tidak boleh lebih awal dari tanggal mulai.', 422);
        }
    }

    private function assertApprovalRules(string $status, bool $persetujuanMitra, bool $persetujuanPeserta): void
    {
        if ($status === 'aktif' && (! $persetujuanMitra || ! $persetujuanPeserta)) {
            throw new DomainException(
                'Status kolaborasi hanya dapat diubah menjadi aktif setelah persetujuan mitra dan peserta keduanya diberikan.',
                422
            );
        }
    }
}
