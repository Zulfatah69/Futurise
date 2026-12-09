<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BoothZona;
use App\Models\Festival;
use App\Models\InteraksiKarya;
use App\Models\Jadwal;
use App\Models\Karya;
use App\Models\Kunjungan;
use App\Models\Pengunjung;
use App\Models\PengunjungFestival;
use Illuminate\Support\Facades\DB;

class VisitorService
{
    /**
     * Pendaftaran pengunjung pada suatu festival (menghasilkan kode_tiket acak).
     *
     * @param  array<string, mixed>  $data
     */
    public function registerVisitor(array $data): PengunjungFestival
    {
        return DB::transaction(function () use ($data): PengunjungFestival {
            $festival = Festival::find((int) $data['festival_id']);
            if (! $festival) {
                throw new DomainException('Festival tidak ditemukan.', 404);
            }

            $email = mb_strtolower(trim((string) $data['email']));

            $pengunjung = Pengunjung::query()->where('email', $email)->lockForUpdate()->first();

            $profileData = [
                'nama_lengkap'   => $data['nama_lengkap'],
                'email'          => $email,
                'no_telepon'     => $data['no_telepon'] ?? $pengunjung?->no_telepon,
                'jenis_kelamin'  => $data['jenis_kelamin'] ?? $pengunjung?->jenis_kelamin ?? 'tidak_menyebutkan',
                'tahun_lahir'    => $data['tahun_lahir'] ?? $pengunjung?->tahun_lahir,
                'kota'           => $data['kota'] ?? $pengunjung?->kota,
                'provinsi'       => $data['provinsi'] ?? $pengunjung?->provinsi,
                'jenis'          => $data['jenis'] ?? $pengunjung?->jenis ?? 'umum',
                'institusi'      => $data['institusi'] ?? $pengunjung?->institusi,
                'minat'          => $data['minat'] ?? $pengunjung?->minat,
                'setuju_syarat'  => (bool) ($data['setuju_syarat'] ?? true),
                'setuju_promosi' => (bool) ($data['setuju_promosi'] ?? false),
            ];

            if ($pengunjung) {
                $pengunjung->update($profileData);
            } else {
                $pengunjung = Pengunjung::create($profileData);
            }

            $alreadyRegistered = PengunjungFestival::query()
                ->where('festival_id', $festival->id)
                ->where('pengunjung_id', $pengunjung->id)
                ->exists();

            if ($alreadyRegistered) {
                throw new DomainException('Email ini sudah terdaftar sebagai pengunjung pada festival tersebut.', 409);
            }

            $harga = (float) ($data['harga'] ?? 0);

            $registration = PengunjungFestival::create([
                'festival_id'    => $festival->id,
                'pengunjung_id'  => $pengunjung->id,
                'kode_tiket'     => PengunjungFestival::generateTicketCode(),
                'jenis_tiket'    => $data['jenis_tiket'] ?? 'gratis',
                'mode_hadir'     => $data['mode_hadir'] ?? 'offline',
                'harga'          => $harga,
                'status_bayar'   => $harga > 0 ? 'menunggu' : 'gratis',
                'status'         => 'terdaftar',
                'sumber_info'    => $data['sumber_info'] ?? null,
                'terdaftar_pada' => now(),
            ]);

            return $registration->load(['pengunjung', 'festival']);
        });
    }

    /**
     * Check-in pengunjung menggunakan kode_tiket (QR / manual / online).
     * Menegakkan BR-10 & BR-11: scan berulang pada sesi aktif ditolak dengan 409
     * tanpa menggandakan hitungan pengunjung unik.
     */
    public function checkIn(
        string $kodeTiket,
        ?int $zonaId = null,
        ?int $jadwalId = null,
        string $metode = 'qr'
    ): Kunjungan {
        return DB::transaction(function () use ($kodeTiket, $zonaId, $jadwalId, $metode): Kunjungan {
            $registration = PengunjungFestival::query()
                ->where('kode_tiket', trim($kodeTiket))
                ->lockForUpdate()
                ->first();

            if (! $registration) {
                throw new DomainException('Kode tiket pengunjung tidak ditemukan.', 404);
            }

            if ($registration->status === 'dibatalkan') {
                throw new DomainException('Tiket pengunjung berstatus dibatalkan dan tidak dapat check-in.', 422);
            }

            if ($zonaId !== null) {
                $zona = BoothZona::find($zonaId);
                if (! $zona || (int) $zona->festival_id !== (int) $registration->festival_id) {
                    throw new DomainException('Zona booth tidak ditemukan pada festival ini.', 422);
                }
            }

            if ($jadwalId !== null) {
                $jadwal = Jadwal::find($jadwalId);
                if (! $jadwal || (int) $jadwal->festival_id !== (int) $registration->festival_id) {
                    throw new DomainException('Jadwal sesi tidak ditemukan pada festival ini.', 422);
                }
            }

            $activeVisitQuery = Kunjungan::query()
                ->where('pengunjung_festival_id', $registration->id)
                ->whereNull('waktu_keluar');

            if ($zonaId === null) {
                $activeVisitQuery->whereNull('zona_id');
            } else {
                $activeVisitQuery->where('zona_id', $zonaId);
            }

            if ($jadwalId === null) {
                $activeVisitQuery->whereNull('jadwal_id');
            } else {
                $activeVisitQuery->where('jadwal_id', $jadwalId);
            }

            $existingActive = $activeVisitQuery->first();
            if ($existingActive) {
                throw new DomainException(
                    'Pengunjung sudah tercatat check-in aktif. Scan ulang tidak menggandakan kehadiran unik.',
                    409,
                    $existingActive->load(['pengunjungFestival.pengunjung', 'zona', 'jadwal'])
                );
            }

            $kunjungan = Kunjungan::create([
                'pengunjung_festival_id' => $registration->id,
                'zona_id'                => $zonaId,
                'jadwal_id'              => $jadwalId,
                'waktu_masuk'            => now(),
                'metode'                 => $metode,
            ]);

            if ($registration->status !== 'hadir') {
                $registration->update(['status' => 'hadir']);
            }

            return $kunjungan->load(['pengunjungFestival.pengunjung', 'zona', 'jadwal']);
        });
    }

    /**
     * Check-out pengunjung dari kunjungan aktif terakhir.
     */
    public function checkOut(string $kodeTiket, ?int $zonaId = null): Kunjungan
    {
        return DB::transaction(function () use ($kodeTiket, $zonaId): Kunjungan {
            $registration = PengunjungFestival::query()
                ->where('kode_tiket', trim($kodeTiket))
                ->lockForUpdate()
                ->first();

            if (! $registration) {
                throw new DomainException('Kode tiket pengunjung tidak ditemukan.', 404);
            }

            $kunjungan = Kunjungan::query()
                ->where('pengunjung_festival_id', $registration->id)
                ->whereNull('waktu_keluar')
                ->when($zonaId !== null, fn ($q) => $q->where('zona_id', $zonaId))
                ->orderByDesc('waktu_masuk')
                ->first();

            if (! $kunjungan) {
                throw new DomainException('Tidak ada sesi kunjungan aktif untuk di-check-out.', 422);
            }

            $kunjungan->update(['waktu_keluar' => now()]);

            return $kunjungan->fresh(['pengunjungFestival.pengunjung', 'zona', 'jadwal']);
        });
    }

    /**
     * Statistik pengunjung festival berbasis check-in valid (BR-11 & BR-12).
     *
     * @return array<string, mixed>
     */
    public function getVisitorStatistics(Festival $festival): array
    {
        $totalTerdaftar = PengunjungFestival::query()
            ->where('festival_id', $festival->id)
            ->where('status', '!=', 'dibatalkan')
            ->count();

        $kunjunganBase = Kunjungan::query()
            ->whereHas('pengunjungFestival', function ($q) use ($festival): void {
                $q->where('festival_id', $festival->id)
                    ->where('status', '!=', 'dibatalkan');
            });

        $pengunjungUnikHadir = (clone $kunjunganBase)
            ->distinct('pengunjung_festival_id')
            ->count('pengunjung_festival_id');

        $totalScanKunjungan = (clone $kunjunganBase)->count();

        $sedangDiLokasi = (clone $kunjunganBase)
            ->whereNull('waktu_keluar')
            ->distinct('pengunjung_festival_id')
            ->count('pengunjung_festival_id');

        $perJenis = DB::table('kunjungan')
            ->join('pengunjung_festival', 'pengunjung_festival.id', '=', 'kunjungan.pengunjung_festival_id')
            ->join('pengunjung', 'pengunjung.id', '=', 'pengunjung_festival.pengunjung_id')
            ->where('pengunjung_festival.festival_id', $festival->id)
            ->where('pengunjung_festival.status', '!=', 'dibatalkan')
            ->selectRaw('pengunjung.jenis, COUNT(DISTINCT pengunjung_festival.id) as jumlah')
            ->groupBy('pengunjung.jenis')
            ->pluck('jumlah', 'jenis')
            ->all();

        return [
            'festival_id'           => $festival->id,
            'total_terdaftar'       => $totalTerdaftar,
            'pengunjung_unik_hadir' => $pengunjungUnikHadir,
            'total_scan_kunjungan'  => $totalScanKunjungan,
            'sedang_di_lokasi'      => $sedangDiLokasi,
            'per_jenis_pengunjung'  => $perJenis,
        ];
    }

    /**
     * Mencatat interaksi pengunjung pada karya (suka, vote, simpan, ulasan).
     * Menegakkan BR-14 (UAT 07): setiap pengunjung hanya dapat melakukan 1 kali vote per festival.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordInteraction(Karya $karya, array $data): InteraksiKarya
    {
        return DB::transaction(function () use ($karya, $data): InteraksiKarya {
            if ($karya->status !== 'lolos') {
                throw new DomainException('Interaksi hanya dapat dilakukan pada karya yang lolos kurasi.', 422);
            }

            $registrationQuery = PengunjungFestival::query()->lockForUpdate();

            if (! empty($data['kode_tiket'])) {
                $registration = $registrationQuery->where('kode_tiket', trim((string) $data['kode_tiket']))->first();
            } else {
                $registration = $registrationQuery->whereKey((int) ($data['pengunjung_festival_id'] ?? 0))->first();
            }

            if (! $registration) {
                throw new DomainException('Pendaftaran pengunjung / kode tiket tidak ditemukan.', 404);
            }

            if ((int) $registration->festival_id !== (int) $karya->festival_id) {
                throw new DomainException('Tiket pengunjung bukan untuk festival karya ini.', 422);
            }

            if ($registration->status === 'dibatalkan') {
                throw new DomainException('Tiket pengunjung berstatus dibatalkan.', 422);
            }

            $jenis = (string) $data['jenis'];

            if ($jenis === 'vote') {
                $hasCheckedIn = $registration->status === 'hadir'
                    || Kunjungan::where('pengunjung_festival_id', $registration->id)->exists();

                if (! $hasCheckedIn) {
                    throw new DomainException(
                        'Pengunjung harus melakukan check-in terlebih dahulu sebelum memberikan vote.',
                        422
                    );
                }

                $alreadyVotedInFestival = InteraksiKarya::query()
                    ->where('pengunjung_festival_id', $registration->id)
                    ->where('jenis', 'vote')
                    ->exists();

                if ($alreadyVotedInFestival) {
                    throw new DomainException(
                        'Setiap pengunjung hanya dapat memberikan 1 kali vote pada festival ini.',
                        409
                    );
                }
            }

            $duplicate = InteraksiKarya::query()
                ->where('pengunjung_festival_id', $registration->id)
                ->where('karya_id', $karya->id)
                ->where('jenis', $jenis)
                ->exists();

            if ($duplicate) {
                throw new DomainException(
                    "Interaksi '{$jenis}' untuk karya ini sudah tercatat sebelumnya.",
                    409
                );
            }

            $interaksi = InteraksiKarya::create([
                'pengunjung_festival_id' => $registration->id,
                'karya_id'               => $karya->id,
                'jenis'                  => $jenis,
                'rating'                 => $jenis === 'ulasan' ? ($data['rating'] ?? null) : null,
                'komentar'               => $jenis === 'ulasan' ? ($data['komentar'] ?? null) : null,
                'status_moderasi'        => $jenis === 'ulasan' ? 'menunggu' : 'tampil',
            ]);

            return $interaksi->load(['karya', 'pengunjungFestival.pengunjung']);
        });
    }
}
