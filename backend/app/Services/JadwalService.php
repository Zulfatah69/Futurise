<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Jadwal;
use App\Models\Juri;
use App\Models\Karya;
use App\Models\Lokasi;
use Illuminate\Support\Facades\DB;

class JadwalService
{
    /**
     * Buat atau perbarui jadwal acara/presentasi/penjurian dengan pengecekan bentrok lokasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSchedule(array $data, ?Jadwal $existing = null): Jadwal
    {
        return DB::transaction(function () use ($data, $existing): Jadwal {
            $festivalId = (int) ($data['festival_id'] ?? $existing?->festival_id);
            $lokasiId = (int) ($data['lokasi_id'] ?? $existing?->lokasi_id);
            $karyaId = array_key_exists('karya_id', $data)
                ? ($data['karya_id'] !== null ? (int) $data['karya_id'] : null)
                : $existing?->karya_id;

            $tanggal = (string) ($data['tanggal'] ?? $existing?->tanggal?->format('Y-m-d'));
            $waktuMulai = $this->normalizeTime((string) ($data['waktu_mulai'] ?? $existing?->waktu_mulai));
            $waktuSelesai = $this->normalizeTime((string) ($data['waktu_selesai'] ?? $existing?->waktu_selesai));
            $status = (string) ($data['status'] ?? $existing?->status ?? 'terjadwal');

            if ($waktuSelesai <= $waktuMulai) {
                throw new DomainException('Waktu selesai harus lebih besar dari waktu mulai.', 422);
            }

            $lokasi = Lokasi::whereKey($lokasiId)->lockForUpdate()->first();
            if (! $lokasi || (int) $lokasi->festival_id !== $festivalId) {
                throw new DomainException('Lokasi tidak ditemukan atau bukan milik festival yang dipilih.', 422);
            }

            if ($karyaId !== null) {
                $karya = Karya::find($karyaId);
                if (! $karya || (int) $karya->festival_id !== $festivalId) {
                    throw new DomainException('Karya tidak ditemukan atau bukan milik festival yang dipilih.', 422);
                }
            }

            if (! in_array($status, ['dibatalkan', 'ditunda'], true)) {
                $conflict = Jadwal::query()
                    ->where('lokasi_id', $lokasiId)
                    ->whereDate('tanggal', $tanggal)
                    ->whereNotIn('status', ['dibatalkan', 'ditunda'])
                    ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->where('waktu_mulai', '<', $waktuSelesai)
                    ->where('waktu_selesai', '>', $waktuMulai)
                    ->exists();

                if ($conflict) {
                    throw new DomainException(
                        'Jadwal bentrok dengan sesi lain di lokasi dan rentang waktu yang sama.',
                        409
                    );
                }
            }

            $payload = [
                'festival_id'      => $festivalId,
                'karya_id'         => $karyaId,
                'lokasi_id'        => $lokasiId,
                'jenis'            => $data['jenis'] ?? $existing?->jenis ?? 'presentasi',
                'judul_sesi'       => $data['judul_sesi'] ?? $existing?->judul_sesi,
                'tanggal'          => $tanggal,
                'waktu_mulai'      => $waktuMulai,
                'waktu_selesai'    => $waktuSelesai,
                'urutan_tampil'    => $data['urutan_tampil'] ?? $existing?->urutan_tampil ?? 0,
                'status'           => $status,
                'is_tampil_publik' => array_key_exists('is_tampil_publik', $data)
                    ? (bool) $data['is_tampil_publik']
                    : ($existing?->is_tampil_publik ?? true),
                'catatan'          => array_key_exists('catatan', $data) ? $data['catatan'] : $existing?->catatan,
            ];

            if ($existing) {
                $existing->update($payload);

                return $existing->fresh(['festival', 'lokasi', 'karya', 'juri']);
            }

            return Jadwal::create($payload)->load(['festival', 'lokasi', 'karya', 'juri']);
        });
    }

    /**
     * Tugaskan juri ke sebuah jadwal sambil mencegah bentrok waktu juri.
     */
    public function assignJudge(Jadwal $jadwal, Juri $juri): Jadwal
    {
        return DB::transaction(function () use ($jadwal, $juri): Jadwal {
            $lockedJadwal = Jadwal::whereKey($jadwal->id)->lockForUpdate()->firstOrFail();

            if (! $juri->aktif) {
                throw new DomainException('Juri berstatus nonaktif tidak dapat ditugaskan.', 422);
            }

            if ($lockedJadwal->juri()->where('juri.id', $juri->id)->exists()) {
                throw new DomainException('Juri sudah ditugaskan pada jadwal tersebut.', 409);
            }

            $tanggal = $lockedJadwal->tanggal->format('Y-m-d');
            $mulai = $this->normalizeTime((string) $lockedJadwal->waktu_mulai);
            $selesai = $this->normalizeTime((string) $lockedJadwal->waktu_selesai);

            $judgeConflict = $juri->jadwal()
                ->where('jadwal.id', '!=', $lockedJadwal->id)
                ->whereDate('jadwal.tanggal', $tanggal)
                ->whereNotIn('jadwal.status', ['dibatalkan', 'ditunda'])
                ->where('jadwal.waktu_mulai', '<', $selesai)
                ->where('jadwal.waktu_selesai', '>', $mulai)
                ->exists();

            if ($judgeConflict) {
                throw new DomainException(
                    'Juri sudah memiliki jadwal sesi lain yang bertabrakan pada waktu tersebut.',
                    409
                );
            }

            $lockedJadwal->juri()->attach($juri->id);

            return $lockedJadwal->fresh(['festival', 'lokasi', 'karya', 'juri']);
        });
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}
