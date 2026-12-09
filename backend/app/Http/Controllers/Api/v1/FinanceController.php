<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\DukunganInKind;
use App\Models\Festival;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Tagihan;
use App\Services\KeuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    use ApiResponses;

    private const VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'keuangan', 'sekretariat', 'industri-sponsor'];
    private const MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'keuangan'];
    private const SUBMIT_PAYMENT_ROLES = ['super-admin', 'ketua-pelaksana', 'keuangan', 'industri-sponsor', 'pic-kampus', 'pic-industri', 'pic-sponsor', 'tim-mahasiswa'];

    public function __construct(
        protected KeuanganService $keuanganService
    ) {}

    // ── INVOICES (TAGIHAN) ────────────────────────────────────────────────────

    public function indexInvoices(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Tagihan::query()
            ->with(['festival:id,nama', 'peserta:id,nama_lengkap', 'sponsor:id,nama', 'mitra:id,nama'])
            ->orderByDesc('created_at');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->query('kategori'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar tagihan berhasil dimuat.');
    }

    public function storeInvoice(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id'    => ['required', 'integer', 'exists:festival,id'],
            'nomor_tagihan'  => ['nullable', 'string', 'max:50', 'unique:tagihan,nomor_tagihan'],
            'peserta_id'     => ['nullable', 'integer', 'exists:peserta,id'],
            'sponsor_id'     => ['nullable', 'integer', 'exists:sponsors,id'],
            'mitra_id'       => ['nullable', 'integer', 'exists:mitra,id'],
            'nama_pembayar'  => ['nullable', 'string', 'max:150'],
            'kategori'       => ['required', Rule::in(['registrasi_peserta', 'booth_kampus', 'booth_industri', 'sponsorship', 'lainnya'])],
            'deskripsi'      => ['nullable', 'string', 'max:255'],
            'jumlah_tagihan' => ['required', 'numeric', 'gt:0'],
            'jatuh_tempo'    => ['nullable', 'date'],
            'catatan'        => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $tagihan = $this->keuanganService->createInvoice($validated);

            return $this->jsonResponse(true, 'Tagihan berhasil dibuat.', $tagihan, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function showInvoice(Request $request, Tagihan $tagihan): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Detail tagihan berhasil dimuat.',
            $tagihan->load(['festival:id,nama', 'peserta', 'sponsor', 'mitra', 'alokasis.pembayaran'])
        );
    }

    public function updateInvoice(Request $request, Tagihan $tagihan): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'deskripsi'   => ['nullable', 'string', 'max:255'],
            'jatuh_tempo' => ['nullable', 'date'],
            'status'      => ['sometimes', Rule::in(['belum_bayar', 'sebagian', 'lunas', 'dibatalkan'])],
            'catatan'     => ['nullable', 'string', 'max:255'],
        ]);

        $tagihan->update($validated);

        return $this->jsonResponse(true, 'Tagihan berhasil diperbarui.', $tagihan->fresh());
    }

    // ── PAYMENTS (PEMBAYARAN & VERIFIKASI — BR-06 & BR-07) ────────────────────

    public function indexPayments(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Pembayaran::query()
            ->with(['festival:id,nama', 'tagihan:id,nomor_tagihan,nama_pembayar', 'verifier:id,name', 'alokasis'])
            ->orderByDesc('created_at');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar pembayaran berhasil dimuat.');
    }

    public function storePayment(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::SUBMIT_PAYMENT_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id'     => ['required', 'integer', 'exists:festival,id'],
            'tagihan_id'      => ['nullable', 'integer', 'exists:tagihan,id'],
            'nomor_referensi' => ['required', 'string', 'max:80'],
            'nama_pengirim'   => ['required', 'string', 'max:150'],
            'metode'          => ['sometimes', Rule::in(['transfer_bank', 'qris', 'tunai', 'lainnya'])],
            'jumlah_bayar'    => ['required', 'numeric', 'gt:0'],
            'tanggal_bayar'   => ['required', 'date'],
            'bukti_bayar'     => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $pembayaran = $this->keuanganService->submitPayment($validated);

            return $this->jsonResponse(
                true,
                'Bukti pembayaran berhasil dikirim dan berstatus menunggu verifikasi keuangan.',
                $pembayaran,
                null,
                201
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function showPayment(Request $request, Pembayaran $pembayaran): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Detail pembayaran berhasil dimuat.',
            $pembayaran->load(['festival:id,nama', 'tagihan', 'verifier:id,name', 'alokasis.tagihan'])
        );
    }

    public function verifyPayment(Request $request, Pembayaran $pembayaran): JsonResponse
    {
        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $verified = $this->keuanganService->verifyPayment(
                $pembayaran,
                $request->user(),
                true,
                $validated['catatan_verifikasi'] ?? null
            );

            return $this->jsonResponse(true, 'Pembayaran berhasil diverifikasi.', $verified);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function rejectPayment(Request $request, Pembayaran $pembayaran): JsonResponse
    {
        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:255'],
        ]);

        try {
            $rejected = $this->keuanganService->verifyPayment(
                $pembayaran,
                $request->user(),
                false,
                $validated['catatan_verifikasi']
            );

            return $this->jsonResponse(true, 'Pembayaran berhasil ditolak.', $rejected);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function allocatePayment(Request $request, Pembayaran $pembayaran): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'tagihan_id'     => ['required', 'integer', 'exists:tagihan,id'],
            'jumlah_alokasi' => ['required', 'numeric', 'gt:0'],
            'catatan'        => ['nullable', 'string', 'max:255'],
        ]);

        $tagihan = Tagihan::findOrFail($validated['tagihan_id']);

        try {
            $alokasi = $this->keuanganService->allocatePayment(
                $pembayaran,
                $tagihan,
                (float) $validated['jumlah_alokasi'],
                $validated['catatan'] ?? null,
                $request->user()
            );

            return $this->jsonResponse(true, 'Alokasi pembayaran berhasil dicatat.', $alokasi, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    // ── EXPENSES (PENGELUARAN KAS) ────────────────────────────────────────────

    public function indexExpenses(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Pengeluaran::query()->with(['festival:id,nama', 'pencatat:id,name'])->orderByDesc('tanggal');
        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar pengeluaran kas berhasil dimuat.');
    }

    public function storeExpense(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id'       => ['required', 'integer', 'exists:festival,id'],
            'kategori'          => ['required', 'string', 'max:80'],
            'deskripsi'         => ['required', 'string', 'max:255'],
            'vendor'            => ['nullable', 'string', 'max:150'],
            'jumlah'            => ['required', 'numeric', 'gt:0'],
            'tanggal'           => ['required', 'date'],
            'bukti_pengeluaran' => ['nullable', 'string', 'max:255'],
            'status'            => ['sometimes', Rule::in(['diajukan', 'disetujui', 'dibayarkan', 'ditolak'])],
        ]);

        $expense = $this->keuanganService->recordExpense($validated, $request->user());

        return $this->jsonResponse(true, 'Pengeluaran kas berhasil dicatat.', $expense, null, 201);
    }

    public function updateExpense(Request $request, Pengeluaran $pengeluaran): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'kategori'          => ['sometimes', 'required', 'string', 'max:80'],
            'deskripsi'         => ['sometimes', 'required', 'string', 'max:255'],
            'vendor'            => ['nullable', 'string', 'max:150'],
            'jumlah'            => ['sometimes', 'required', 'numeric', 'gt:0'],
            'tanggal'           => ['sometimes', 'required', 'date'],
            'bukti_pengeluaran' => ['nullable', 'string', 'max:255'],
            'status'            => ['sometimes', Rule::in(['diajukan', 'disetujui', 'dibayarkan', 'ditolak'])],
        ]);

        $pengeluaran->update($validated);

        return $this->jsonResponse(true, 'Pengeluaran kas berhasil diperbarui.', $pengeluaran->fresh());
    }

    // ── IN-KIND SUPPORTS (BR-08 NON-KAS) ──────────────────────────────────────

    public function indexInKind(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = DukunganInKind::query()->with(['festival:id,nama', 'sponsor:id,nama', 'mitra:id,nama'])->orderByDesc('created_at');
        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar dukungan in-kind berhasil dimuat.');
    }

    public function storeInKind(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana', 'keuangan', 'industri-sponsor'])) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id'        => ['required', 'integer', 'exists:festival,id'],
            'sponsor_id'         => ['nullable', 'integer', 'exists:sponsors,id'],
            'mitra_id'           => ['nullable', 'integer', 'exists:mitra,id'],
            'nama_pemberi'       => ['required', 'string', 'max:150'],
            'jenis_dukungan'     => ['required', Rule::in(['barang', 'jasa', 'fasilitas', 'media', 'lainnya'])],
            'deskripsi'          => ['required', 'string', 'max:255'],
            'estimasi_nilai'     => ['sometimes', 'numeric', 'min:0'],
            'tanggal_terima'     => ['nullable', 'date'],
            'status'             => ['sometimes', Rule::in(['dijanjikan', 'diterima', 'selesai', 'dibatalkan'])],
            'bukti_serah_terima' => ['nullable', 'string', 'max:255'],
        ]);

        $inKind = $this->keuanganService->recordInKind($validated, $request->user());

        return $this->jsonResponse(true, 'Dukungan barang/jasa (non-kas) berhasil dicatat.', $inKind, null, 201);
    }

    public function updateInKind(Request $request, DukunganInKind $support): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana', 'keuangan', 'industri-sponsor'])) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'jenis_dukungan'     => ['sometimes', Rule::in(['barang', 'jasa', 'fasilitas', 'media', 'lainnya'])],
            'deskripsi'          => ['sometimes', 'required', 'string', 'max:255'],
            'estimasi_nilai'     => ['sometimes', 'numeric', 'min:0'],
            'tanggal_terima'     => ['nullable', 'date'],
            'status'             => ['sometimes', Rule::in(['dijanjikan', 'diterima', 'selesai', 'dibatalkan'])],
            'bukti_serah_terima' => ['nullable', 'string', 'max:255'],
        ]);

        $support->update($validated);

        return $this->jsonResponse(true, 'Dukungan barang/jasa berhasil diperbarui.', $support->fresh());
    }

    // ── FINANCIAL SUMMARY (BR-08) ─────────────────────────────────────────────

    public function summary(Request $request, Festival $festival): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Ringkasan keuangan festival (kas terpisah dari in-kind) berhasil dimuat.',
            $this->keuanganService->getFinancialSummary($festival)
        );
    }
}
