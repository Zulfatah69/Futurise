<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Festival;
use App\Models\InteraksiKarya;
use App\Models\Karya;
use App\Models\Kunjungan;
use App\Models\PengunjungFestival;
use App\Services\VisitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisitorController extends Controller
{
    use ApiResponses;

    private const REGISTRATION_VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'registrasi-layanan', 'sekretariat'];
    private const CHECKIN_ROLES = ['super-admin', 'ketua-pelaksana', 'registrasi-layanan', 'venue-teknis'];
    private const STATS_ROLES = ['super-admin', 'ketua-pelaksana', 'registrasi-layanan', 'sekretariat', 'publikasi', 'program-kurasi', 'industri-sponsor'];
    private const MODERATION_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi', 'publikasi'];

    public function __construct(
        protected VisitorService $visitorService
    ) {}

    // ── VISITOR REGISTRATION & QR ─────────────────────────────────────────────

    /**
     * POST /api/v1/visitor-registrations (Publik, throttled)
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'festival_id'    => ['required', 'integer', 'exists:festival,id'],
            'nama_lengkap'   => ['required', 'string', 'max:100'],
            'email'          => ['required', 'email', 'max:100'],
            'no_telepon'     => ['nullable', 'string', 'max:20'],
            'jenis_kelamin'  => ['sometimes', Rule::in(['laki_laki', 'perempuan', 'tidak_menyebutkan'])],
            'tahun_lahir'    => ['nullable', 'integer', 'min:1901', 'max:' . date('Y')],
            'kota'           => ['nullable', 'string', 'max:100'],
            'provinsi'       => ['nullable', 'string', 'max:100'],
            'jenis'          => ['sometimes', Rule::in(['umum', 'pelajar', 'mahasiswa', 'profesional', 'investor', 'media', 'pemerintah', 'lainnya'])],
            'institusi'      => ['nullable', 'string', 'max:150'],
            'minat'          => ['nullable', 'string', 'max:255'],
            'setuju_syarat'  => ['required', 'accepted'],
            'setuju_promosi' => ['sometimes', 'boolean'],
            'jenis_tiket'    => ['sometimes', Rule::in(['gratis', 'reguler', 'vip', 'undangan', 'media'])],
            'mode_hadir'     => ['sometimes', Rule::in(['offline', 'online'])],
            'sumber_info'    => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $registration = $this->visitorService->registerVisitor($validated);

            return $this->jsonResponse(true, 'Pendaftaran pengunjung berhasil.', $registration, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * GET /api/v1/visitor-registrations
     */
    public function indexRegistrations(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::REGISTRATION_VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = PengunjungFestival::query()
            ->with(['pengunjung', 'festival:id,nama'])
            ->orderByDesc('terdaftar_pada');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar pendaftaran pengunjung berhasil dimuat.');
    }

    /**
     * GET /api/v1/visitor-registrations/{registration}
     */
    public function showRegistration(Request $request, PengunjungFestival $registration): JsonResponse
    {
        $registration->load(['pengunjung', 'festival:id,nama', 'kunjungan']);

        if (! $this->canViewRegistration($request, $registration)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail pendaftaran pengunjung berhasil dimuat.', $registration);
    }

    /**
     * GET /api/v1/visitor-registrations/{registration}/qr
     */
    public function showQr(Request $request, PengunjungFestival $registration): JsonResponse
    {
        $registration->load(['pengunjung:id,nama_lengkap,email,jenis', 'festival:id,nama,slug']);

        if (! $this->canViewRegistration($request, $registration)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Payload tiket QR pengunjung berhasil dimuat.', [
            'registration_id' => $registration->id,
            'kode_tiket'      => $registration->kode_tiket,
            'qr_payload'      => $registration->kode_tiket,
            'status'          => $registration->status,
            'jenis_tiket'     => $registration->jenis_tiket,
            'mode_hadir'      => $registration->mode_hadir,
            'festival'        => $registration->festival,
            'nama_pengunjung' => $registration->pengunjung?->nama_lengkap,
        ]);
    }

    // ── VISITS (CHECK-IN / CHECK-OUT / STATISTICS) ────────────────────────────

    /**
     * POST /api/v1/visits/check-in
     */
    public function checkIn(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::CHECKIN_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'kode_tiket' => ['required', 'string', 'max:30'],
            'zona_id'    => ['nullable', 'integer', 'exists:booth_zona,id'],
            'jadwal_id'  => ['nullable', 'integer', 'exists:jadwal,id'],
            'metode'     => ['sometimes', Rule::in(['qr', 'manual', 'online'])],
        ]);

        try {
            $kunjungan = $this->visitorService->checkIn(
                $validated['kode_tiket'],
                isset($validated['zona_id']) ? (int) $validated['zona_id'] : null,
                isset($validated['jadwal_id']) ? (int) $validated['jadwal_id'] : null,
                $validated['metode'] ?? 'qr'
            );

            return $this->jsonResponse(true, 'Check-in pengunjung berhasil dicatat.', $kunjungan, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * POST /api/v1/visits/check-out
     */
    public function checkOut(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::CHECKIN_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'kode_tiket' => ['required', 'string', 'max:30'],
            'zona_id'    => ['nullable', 'integer', 'exists:booth_zona,id'],
        ]);

        try {
            $kunjungan = $this->visitorService->checkOut(
                $validated['kode_tiket'],
                isset($validated['zona_id']) ? (int) $validated['zona_id'] : null
            );

            return $this->jsonResponse(true, 'Check-out pengunjung berhasil dicatat.', $kunjungan);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * GET /api/v1/visits
     */
    public function indexVisits(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::CHECKIN_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Kunjungan::query()
            ->with(['pengunjungFestival.pengunjung:id,nama_lengkap,email,jenis', 'zona:id,nama', 'jadwal:id,judul_sesi'])
            ->orderByDesc('waktu_masuk');

        if ($request->filled('festival_id')) {
            $festivalId = (int) $request->query('festival_id');
            $query->whereHas('pengunjungFestival', fn ($q) => $q->where('festival_id', $festivalId));
        }

        if ($request->filled('zona_id')) {
            $query->where('zona_id', (int) $request->query('zona_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar kunjungan berhasil dimuat.');
    }

    /**
     * GET /api/v1/festivals/{festival}/visitor-statistics
     */
    public function statistics(Request $request, Festival $festival): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::STATS_ROLES)) {
            return $this->forbiddenResponse();
        }

        $stats = $this->visitorService->getVisitorStatistics($festival);

        return $this->jsonResponse(true, 'Statistik pengunjung festival berhasil dimuat.', $stats);
    }

    // ── WORK INTERACTIONS (SUKA, VOTE, SIMPAN, ULASAN) ────────────────────────

    /**
     * GET /api/v1/works/{karya}/interactions (Publik)
     */
    public function indexWorkInteractions(Request $request, Karya $karya): JsonResponse
    {
        $counts = InteraksiKarya::query()
            ->where('karya_id', $karya->id)
            ->selectRaw('jenis, COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis')
            ->all();

        $reviews = InteraksiKarya::query()
            ->with('pengunjungFestival.pengunjung:id,nama_lengkap,jenis')
            ->where('karya_id', $karya->id)
            ->where('jenis', 'ulasan')
            ->where('status_moderasi', 'tampil')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (InteraksiKarya $i) => [
                'id'              => $i->id,
                'rating'          => $i->rating,
                'komentar'        => $i->komentar,
                'created_at'      => $i->created_at,
                'nama_pengunjung' => $i->pengunjungFestival?->pengunjung?->nama_lengkap,
                'jenis_pengunjung' => $i->pengunjungFestival?->pengunjung?->jenis,
            ]);

        return $this->jsonResponse(true, 'Ringkasan interaksi karya berhasil dimuat.', [
            'karya_id' => $karya->id,
            'counts'   => [
                'suka'   => (int) ($counts['suka'] ?? 0),
                'vote'   => (int) ($counts['vote'] ?? 0),
                'simpan' => (int) ($counts['simpan'] ?? 0),
                'ulasan' => (int) ($counts['ulasan'] ?? 0),
            ],
            'ulasan'   => $reviews,
        ]);
    }

    /**
     * POST /api/v1/works/{karya}/interactions
     */
    public function storeWorkInteraction(Request $request, Karya $karya): JsonResponse
    {
        $validated = $request->validate([
            'kode_tiket'             => ['required_without:pengunjung_festival_id', 'nullable', 'string', 'max:30'],
            'pengunjung_festival_id' => ['required_without:kode_tiket', 'nullable', 'integer', 'exists:pengunjung_festival,id'],
            'jenis'                  => ['required', Rule::in(['suka', 'vote', 'simpan', 'ulasan'])],
            'rating'                 => ['nullable', 'integer', 'min:1', 'max:5'],
            'komentar'               => ['nullable', 'string', 'max:500'],
        ]);

        // Jika menggunakan pengunjung_festival_id tanpa kode_tiket, pastikan pemanggil adalah panitia registrasi/admin
        $authUser = $request->user('sanctum') ?? $request->user();
        $isStaff = $authUser !== null
            && $authUser->account_status === 'active'
            && $authUser->hasAnyRole(self::CHECKIN_ROLES);

        if (empty($validated['kode_tiket']) && ! $isStaff) {
            return $this->forbiddenResponse('Pengunjung publik wajib menyertakan kode_tiket yang valid.');
        }

        try {
            $interaksi = $this->visitorService->recordInteraction($karya, $validated);

            return $this->jsonResponse(true, 'Interaksi karya berhasil dicatat.', $interaksi, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * PATCH /api/v1/interactions/{interaksi}/moderate
     */
    public function moderateInteraction(Request $request, InteraksiKarya $interaksi): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MODERATION_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'status_moderasi' => ['required', Rule::in(['menunggu', 'tampil', 'disembunyikan'])],
        ]);

        $interaksi->update($validated);

        return $this->jsonResponse(true, 'Status moderasi interaksi berhasil diperbarui.', $interaksi->fresh());
    }

    /**
     * DELETE /api/v1/interactions/{interaksi}
     */
    public function destroyInteraction(Request $request, InteraksiKarya $interaksi): JsonResponse
    {
        $interaksi->load('pengunjungFestival.pengunjung');

        $isModerator = $this->hasAllowedRole($request, self::MODERATION_ROLES);
        $user = $request->user();
        $isOwner = $user !== null
            && $interaksi->pengunjungFestival?->pengunjung?->email !== null
            && mb_strtolower($user->email) === mb_strtolower($interaksi->pengunjungFestival->pengunjung->email);

        if (! $isModerator && ! $isOwner) {
            return $this->forbiddenResponse();
        }

        $interaksi->delete();

        return $this->jsonResponse(true, 'Interaksi karya berhasil dihapus.');
    }

    private function canViewRegistration(Request $request, PengunjungFestival $registration): bool
    {
        if ($this->hasAllowedRole($request, self::REGISTRATION_VIEW_ROLES)) {
            return true;
        }

        $user = $request->user();
        if ($user && $registration->pengunjung?->email) {
            return mb_strtolower($user->email) === mb_strtolower($registration->pengunjung->email);
        }

        return false;
    }
}
