<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\AlokasiPembayaran;
use App\Models\DukunganInKind;
use App\Models\Festival;
use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Peserta;
use App\Models\Sponsor;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KeuanganService
{
    public const VERIFY_ROLES = ['super-admin', 'ketua-pelaksana', 'keuangan'];

    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Buat tagihan baru (BR-06: status pembayaran terpisah dari partisipasi;
     * BR-04: cegah penggandaan tagihan sponsor sekaligus exhibitor pada festival sama).
     *
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data): Tagihan
    {
        return DB::transaction(function () use ($data): Tagihan {
            $festivalId = (int) $data['festival_id'];
            $jumlah = (float) ($data['jumlah_tagihan'] ?? 0);

            if ($jumlah <= 0) {
                throw new DomainException('Jumlah tagihan harus lebih besar dari 0.', 422);
            }

            $sponsorId = ! empty($data['sponsor_id']) ? (int) $data['sponsor_id'] : null;
            $mitraId = ! empty($data['mitra_id']) ? (int) $data['mitra_id'] : null;
            $pesertaId = ! empty($data['peserta_id']) ? (int) $data['peserta_id'] : null;
            $kategori = (string) ($data['kategori'] ?? 'lainnya');

            $namaPembayar = trim((string) ($data['nama_pembayar'] ?? ''));
            if ($namaPembayar === '') {
                if ($sponsorId) {
                    $namaPembayar = trim((string) (Sponsor::find($sponsorId)?->nama ?? ''));
                } elseif ($mitraId) {
                    $namaPembayar = trim((string) (Mitra::find($mitraId)?->nama ?? ''));
                } elseif ($pesertaId) {
                    $namaPembayar = trim((string) (Peserta::find($pesertaId)?->nama_lengkap ?? ''));
                }
            }

            if ($namaPembayar === '') {
                throw new DomainException('Nama pembayar wajib diisi.', 422);
            }

            // BR-04 / UAT 04: Organisasi sponsor sekaligus exhibitor tidak boleh ditagih ganda untuk booth_industri & sponsorship
            if (in_array($kategori, ['sponsorship', 'booth_industri'], true)) {
                $normalizedName = mb_strtolower($namaPembayar);
                $duplicateOrgInvoice = Tagihan::query()
                    ->where('festival_id', $festivalId)
                    ->where('status', '!=', 'dibatalkan')
                    ->whereIn('kategori', ['sponsorship', 'booth_industri'])
                    ->where(function ($q) use ($sponsorId, $mitraId, $normalizedName): void {
                        if ($sponsorId !== null) {
                            $q->orWhere('sponsor_id', $sponsorId);
                        }
                        if ($mitraId !== null) {
                            $q->orWhere('mitra_id', $mitraId);
                        }
                        $q->orWhereRaw('LOWER(TRIM(nama_pembayar)) = ?', [$normalizedName]);
                    })
                    ->exists();

                if ($duplicateOrgInvoice) {
                    throw new DomainException(
                        'Organisasi sponsor/exhibitor ini sudah memiliki tagihan aktif pada festival ini (BR-04 mencegah penggandaan tagihan).',
                        409
                    );
                }
            }

            $tagihan = Tagihan::create([
                'festival_id'    => $festivalId,
                'nomor_tagihan'  => $data['nomor_tagihan'] ?? Tagihan::generateInvoiceNumber(),
                'peserta_id'     => $pesertaId,
                'sponsor_id'     => $sponsorId,
                'mitra_id'       => $mitraId,
                'nama_pembayar'  => $namaPembayar,
                'kategori'       => $kategori,
                'deskripsi'      => $data['deskripsi'] ?? null,
                'jumlah_tagihan' => $jumlah,
                'total_terbayar' => 0,
                'jatuh_tempo'    => $data['jatuh_tempo'] ?? null,
                'status'         => 'belum_bayar',
                'catatan'        => $data['catatan'] ?? null,
            ]);

            $this->auditLogService->record(
                'invoice.created',
                $tagihan,
                null,
                $tagihan->only(['nomor_tagihan', 'nama_pembayar', 'kategori', 'jumlah_tagihan', 'status']),
                "Tagihan {$tagihan->nomor_tagihan} dibuat untuk {$tagihan->nama_pembayar}."
            );

            return $tagihan->load(['festival', 'peserta', 'sponsor', 'mitra']);
        });
    }

    /**
     * Unggah / catat pembayaran baru.
     * BR-06 & UAT 05: Unggah bukti BUKAN verifikasi — status selalu 'menunggu_verifikasi'.
     * BR-07: Nomor referensi unik untuk mencegah pencatatan ganda penerimaan uang.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitPayment(array $data): Pembayaran
    {
        return DB::transaction(function () use ($data): Pembayaran {
            $festivalId = (int) $data['festival_id'];
            $jumlah = (float) ($data['jumlah_bayar'] ?? 0);

            if ($jumlah <= 0) {
                throw new DomainException('Jumlah pembayaran harus lebih besar dari 0.', 422);
            }

            $referensi = trim((string) ($data['nomor_referensi'] ?? ''));
            if ($referensi === '') {
                throw new DomainException('Nomor referensi pembayaran wajib diisi.', 422);
            }

            if (Pembayaran::where('nomor_referensi', $referensi)->exists()) {
                throw new DomainException(
                    'Nomor referensi pembayaran sudah pernah tercatat (BR-07 mencegah pencatatan ganda penerimaan uang).',
                    409
                );
            }

            $tagihanId = ! empty($data['tagihan_id']) ? (int) $data['tagihan_id'] : null;
            if ($tagihanId !== null) {
                $tagihan = Tagihan::find($tagihanId);
                if (! $tagihan || (int) $tagihan->festival_id !== $festivalId) {
                    throw new DomainException('Tagihan tidak ditemukan pada festival ini.', 422);
                }
                if ($tagihan->status === 'dibatalkan') {
                    throw new DomainException('Tagihan sudah dibatalkan.', 422);
                }
            }

            $pembayaran = Pembayaran::create([
                'festival_id'        => $festivalId,
                'tagihan_id'         => $tagihanId,
                'nomor_referensi'    => $referensi,
                'nama_pengirim'      => $data['nama_pengirim'],
                'metode'             => $data['metode'] ?? 'transfer_bank',
                'jumlah_bayar'       => $jumlah,
                'tanggal_bayar'      => $data['tanggal_bayar'],
                'bukti_bayar'        => $data['bukti_bayar'] ?? null,
                'status'             => 'menunggu_verifikasi',
                'diverifikasi_oleh'  => null,
                'diverifikasi_pada'  => null,
                'catatan_verifikasi' => null,
            ]);

            $this->auditLogService->record(
                'payment.submitted',
                $pembayaran,
                null,
                $pembayaran->only(['nomor_referensi', 'nama_pengirim', 'jumlah_bayar', 'status', 'tagihan_id']),
                "Bukti pembayaran {$pembayaran->nomor_referensi} diajukan dan menunggu verifikasi keuangan."
            );

            return $pembayaran->load(['festival', 'tagihan']);
        });
    }

    /**
     * Verifikasi atau tolak bukti pembayaran oleh role keuangan / admin (BR-06 & UAT 05).
     */
    public function verifyPayment(
        Pembayaran $pembayaran,
        User $verifier,
        bool $approve,
        ?string $catatan = null
    ): Pembayaran {
        if ($verifier->account_status !== 'active' || ! $verifier->hasAnyRole(self::VERIFY_ROLES)) {
            throw new DomainException('Hanya role keuangan atau admin utama yang berwenang memverifikasi pembayaran.', 403);
        }

        return DB::transaction(function () use ($pembayaran, $verifier, $approve, $catatan): Pembayaran {
            $locked = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'terverifikasi') {
                throw new DomainException('Pembayaran ini sudah terverifikasi sebelumnya.', 409);
            }

            $old = $locked->only(['status', 'diverifikasi_oleh', 'catatan_verifikasi']);

            $locked->update([
                'status'             => $approve ? 'terverifikasi' : 'ditolak',
                'diverifikasi_oleh'  => $verifier->id,
                'diverifikasi_pada'  => now(),
                'catatan_verifikasi' => $catatan,
            ]);

            $this->auditLogService->record(
                $approve ? 'payment.verified' : 'payment.rejected',
                $locked,
                $old,
                $locked->only(['status', 'diverifikasi_oleh', 'catatan_verifikasi']),
                $approve
                    ? "Pembayaran {$locked->nomor_referensi} diverifikasi oleh {$verifier->name}."
                    : "Pembayaran {$locked->nomor_referensi} ditolak oleh {$verifier->name}.",
                $verifier
            );

            if ($approve && $locked->tagihan_id && ! $locked->alokasis()->exists()) {
                $tagihan = Tagihan::whereKey($locked->tagihan_id)->lockForUpdate()->first();
                if ($tagihan && $tagihan->status !== 'dibatalkan') {
                    $sisaTagihan = max(0.0, (float) $tagihan->jumlah_tagihan - (float) $tagihan->total_terbayar);
                    $alokasiOtomatis = min((float) $locked->jumlah_bayar, $sisaTagihan);

                    if ($alokasiOtomatis > 0) {
                        $this->allocatePayment($locked, $tagihan, $alokasiOtomatis, 'Alokasi otomatis saat verifikasi', $verifier);
                    }
                }
            }

            return $locked->fresh(['festival', 'tagihan', 'verifier', 'alokasis.tagihan']);
        });
    }

    /**
     * Alokasikan dana pembayaran terverifikasi ke tagihan (BR-07: total alokasi tidak melebihi penerimaan).
     */
    public function allocatePayment(
        Pembayaran $pembayaran,
        Tagihan $tagihan,
        float $amount,
        ?string $catatan = null,
        ?User $actor = null
    ): AlokasiPembayaran {
        return DB::transaction(function () use ($pembayaran, $tagihan, $amount, $catatan, $actor): AlokasiPembayaran {
            $lockedPayment = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
            $lockedTagihan = Tagihan::whereKey($tagihan->id)->lockForUpdate()->firstOrFail();

            if ($amount <= 0) {
                throw new DomainException('Jumlah alokasi harus lebih besar dari 0.', 422);
            }

            if ($lockedPayment->status !== 'terverifikasi') {
                throw new DomainException(
                    'Hanya pembayaran yang sudah terverifikasi yang dapat dialokasikan (BR-06).',
                    422
                );
            }

            if ((int) $lockedPayment->festival_id !== (int) $lockedTagihan->festival_id) {
                throw new DomainException('Pembayaran dan tagihan harus berasal dari festival yang sama.', 422);
            }

            if ($lockedTagihan->status === 'dibatalkan') {
                throw new DomainException('Tidak dapat mengalokasikan dana ke tagihan yang dibatalkan.', 422);
            }

            $allocatedFromPayment = (float) AlokasiPembayaran::where('pembayaran_id', $lockedPayment->id)->sum('jumlah_alokasi');
            $remainingPayment = round((float) $lockedPayment->jumlah_bayar - $allocatedFromPayment, 2);

            if ($amount > $remainingPayment + 0.001) {
                throw new DomainException(
                    "Jumlah alokasi melebihi sisa penerimaan pembayaran ({$remainingPayment}) — melanggar BR-07.",
                    422
                );
            }

            $allocatedToInvoice = (float) AlokasiPembayaran::where('tagihan_id', $lockedTagihan->id)->sum('jumlah_alokasi');
            $remainingInvoice = round((float) $lockedTagihan->jumlah_tagihan - $allocatedToInvoice, 2);

            if ($amount > $remainingInvoice + 0.001) {
                throw new DomainException(
                    "Jumlah alokasi melebihi sisa tagihan ({$remainingInvoice}).",
                    422
                );
            }

            $oldTagihan = $lockedTagihan->only(['total_terbayar', 'status']);

            $alokasi = AlokasiPembayaran::create([
                'pembayaran_id'  => $lockedPayment->id,
                'tagihan_id'     => $lockedTagihan->id,
                'jumlah_alokasi' => $amount,
                'catatan'        => $catatan,
            ]);

            $newTotalPaid = round($allocatedToInvoice + $amount, 2);
            $newStatus = $newTotalPaid >= (float) $lockedTagihan->jumlah_tagihan ? 'lunas' : 'sebagian';

            $lockedTagihan->update([
                'total_terbayar' => $newTotalPaid,
                'status'         => $newStatus,
            ]);

            $this->auditLogService->record(
                'payment.allocated',
                $lockedTagihan,
                $oldTagihan,
                $lockedTagihan->only(['total_terbayar', 'status']) + [
                    'pembayaran_id'  => $lockedPayment->id,
                    'jumlah_alokasi' => $amount,
                ],
                "Alokasi Rp {$amount} dari {$lockedPayment->nomor_referensi} ke {$lockedTagihan->nomor_tagihan}.",
                $actor
            );

            return $alokasi->load(['pembayaran', 'tagihan']);
        });
    }

    /**
     * Catat pengeluaran kas festival.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordExpense(array $data, ?User $actor = null): Pengeluaran
    {
        $expense = Pengeluaran::create([
            'festival_id'       => (int) $data['festival_id'],
            'kategori'          => $data['kategori'],
            'deskripsi'         => $data['deskripsi'],
            'vendor'            => $data['vendor'] ?? null,
            'jumlah'            => (float) $data['jumlah'],
            'tanggal'           => $data['tanggal'],
            'bukti_pengeluaran' => $data['bukti_pengeluaran'] ?? null,
            'status'            => $data['status'] ?? 'diajukan',
            'dicatat_oleh'      => $actor?->id,
        ]);

        $this->auditLogService->record(
            'expense.recorded',
            $expense,
            null,
            $expense->only(['kategori', 'deskripsi', 'jumlah', 'status']),
            "Pengeluaran kas '{$expense->deskripsi}' dicatat.",
            $actor
        );

        return $expense;
    }

    /**
     * Catat dukungan barang/jasa (in-kind) — BR-08 terpisah sepenuhnya dari kas.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordInKind(array $data, ?User $actor = null): DukunganInKind
    {
        $inKind = DukunganInKind::create([
            'festival_id'        => (int) $data['festival_id'],
            'sponsor_id'         => $data['sponsor_id'] ?? null,
            'mitra_id'           => $data['mitra_id'] ?? null,
            'nama_pemberi'       => $data['nama_pemberi'],
            'jenis_dukungan'     => $data['jenis_dukungan'] ?? 'barang',
            'deskripsi'          => $data['deskripsi'],
            'estimasi_nilai'     => (float) ($data['estimasi_nilai'] ?? 0),
            'tanggal_terima'     => $data['tanggal_terima'] ?? null,
            'status'             => $data['status'] ?? 'dijanjikan',
            'bukti_serah_terima' => $data['bukti_serah_terima'] ?? null,
        ]);

        $this->auditLogService->record(
            'in_kind.recorded',
            $inKind,
            null,
            $inKind->only(['nama_pemberi', 'jenis_dukungan', 'estimasi_nilai', 'status']),
            "Dukungan in-kind dari {$inKind->nama_pemberi} dicatat (terpisah dari kas).",
            $actor
        );

        return $inKind;
    }

    /**
     * Ringkasan keuangan festival dengan pemisahan tegas kas vs in-kind (BR-08).
     *
     * @return array<string, mixed>
     */
    public function getFinancialSummary(Festival $festival): array
    {
        $totalTagihan = (float) Tagihan::where('festival_id', $festival->id)
            ->where('status', '!=', 'dibatalkan')
            ->sum('jumlah_tagihan');

        $totalPenerimaanKas = (float) Pembayaran::where('festival_id', $festival->id)
            ->where('status', 'terverifikasi')
            ->sum('jumlah_bayar');

        $totalMenungguVerifikasi = (float) Pembayaran::where('festival_id', $festival->id)
            ->where('status', 'menunggu_verifikasi')
            ->sum('jumlah_bayar');

        $totalAlokasi = (float) AlokasiPembayaran::whereHas(
            'pembayaran',
            fn ($q) => $q->where('festival_id', $festival->id)->where('status', 'terverifikasi')
        )->sum('jumlah_alokasi');

        $totalPengeluaranKas = (float) Pengeluaran::where('festival_id', $festival->id)
            ->whereIn('status', ['disetujui', 'dibayarkan'])
            ->sum('jumlah');

        $totalDukunganInKind = (float) DukunganInKind::where('festival_id', $festival->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->sum('estimasi_nilai');

        return [
            'festival_id'               => $festival->id,
            'total_tagihan'             => round($totalTagihan, 2),
            'total_penerimaan_kas'      => round($totalPenerimaanKas, 2),
            'total_menunggu_verifikasi' => round($totalMenungguVerifikasi, 2),
            'total_alokasi'             => round($totalAlokasi, 2),
            'total_pengeluaran_kas'     => round($totalPengeluaranKas, 2),
            'saldo_kas'                 => round($totalPenerimaanKas - $totalPengeluaranKas, 2),
            'total_dukungan_in_kind'    => round($totalDukunganInKind, 2),
        ];
    }
}
