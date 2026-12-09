<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\KaryaMitra;
use App\Models\KaryaMitraHasil;
use App\Models\KaryaMitraKontribusi;
use App\Services\KaryaMitraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkPartnershipController extends Controller
{
    use ApiResponses;

    private const VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'industri-sponsor', 'program-kurasi', 'publikasi', 'sekretariat'];
    private const MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'industri-sponsor', 'program-kurasi'];

    private const PERAN_VALUES = [
        'pembimbing', 'penyedia_teknologi', 'penyedia_data', 'pendanaan',
        'produksi', 'uji_coba', 'distribusi', 'mentor_bisnis', 'lainnya',
    ];

    private const STATUS_VALUES = [
        'diusulkan', 'disetujui', 'aktif', 'selesai', 'ditolak', 'dibatalkan',
    ];

    private const HKI_VALUES = [
        'peserta', 'mitra', 'bersama', 'belum_ditentukan',
    ];

    private const KONTRIBUSI_VALUES = [
        'dana', 'perangkat', 'akses_data', 'tenaga_ahli', 'tempat',
        'publikasi', 'lisensi_software', 'lainnya',
    ];

    private const HASIL_VALUES = [
        'prototipe', 'uji_coba_pilot', 'implementasi', 'lisensi', 'investasi',
        'publikasi_ilmiah', 'paten_hki', 'penghargaan', 'lainnya',
    ];

    public function __construct(
        protected KaryaMitraService $karyaMitraService
    ) {}

    // ── PUBLIC ENDPOINT (TANPA NOMOR/DOKUMEN PERJANJIAN ATAU BUKTI PRIVAT) ────

    public function publicIndex(Request $request): JsonResponse
    {
        $query = KaryaMitra::query()
            ->with([
                'karya:id,festival_id,judul,kategori',
                'mitra:id,nama,slug,jenis,logo,website_url',
                'hasils' => fn ($q) => $q->where('tampil_publik', true)
                    ->select(['id', 'karya_mitra_id', 'jenis', 'judul', 'deskripsi', 'tanggal', 'url_bukti']),
            ])
            ->where('tampil_publik', true)
            ->whereIn('status', ['disetujui', 'aktif', 'selesai'])
            ->orderBy('urutan')
            ->orderByDesc('id');

        if ($request->filled('festival_id')) {
            $festivalId = (int) $request->query('festival_id');
            $query->whereHas('karya', fn ($q) => $q->where('festival_id', $festivalId));
        }

        if ($request->filled('karya_id')) {
            $query->where('karya_id', (int) $request->query('karya_id'));
        }

        $items = $query->get()->map(fn (KaryaMitra $km) => [
            'id'              => $km->id,
            'karya'           => $km->karya,
            'mitra'           => $km->mitra,
            'peran'           => $km->peran,
            'ringkasan'       => $km->ringkasan,
            'status'          => $km->status,
            'tanggal_mulai'   => $km->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $km->tanggal_selesai?->format('Y-m-d'),
            'kepemilikan_hki' => $km->kepemilikan_hki,
            'hasils'          => $km->hasils,
        ]);

        return $this->jsonResponse(true, 'Daftar kolaborasi karya publik berhasil dimuat.', $items);
    }

    // ── WORK PARTNERSHIPS CRUD ────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = KaryaMitra::query()
            ->with(['karya:id,festival_id,judul,status', 'mitra:id,nama,jenis', 'kontribusis', 'hasils'])
            ->orderBy('urutan')
            ->orderByDesc('id');

        if ($request->filled('festival_id')) {
            $festivalId = (int) $request->query('festival_id');
            $query->whereHas('karya', fn ($q) => $q->where('festival_id', $festivalId));
        }

        if ($request->filled('karya_id')) {
            $query->where('karya_id', (int) $request->query('karya_id'));
        }

        if ($request->filled('mitra_id')) {
            $query->where('mitra_id', (int) $request->query('mitra_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar kolaborasi karya berhasil dimuat.');
    }

    public function summary(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $festivalId = $request->filled('festival_id') ? (int) $request->query('festival_id') : null;

        return $this->jsonResponse(
            true,
            'Ringkasan tindak lanjut kolaborasi karya (H+30) berhasil dimuat.',
            $this->karyaMitraService->getFollowUpSummary($festivalId)
        );
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'karya_id'            => ['required', 'integer', 'exists:karya,id'],
            'mitra_id'            => ['required', 'integer', 'exists:mitra,id'],
            'peran'               => ['required', Rule::in(self::PERAN_VALUES)],
            'ringkasan'           => ['nullable', 'string', 'max:500'],
            'status'              => ['sometimes', Rule::in(self::STATUS_VALUES)],
            'tanggal_mulai'       => ['nullable', 'date'],
            'tanggal_selesai'     => ['nullable', 'date'],
            'persetujuan_mitra'   => ['sometimes', 'boolean'],
            'persetujuan_peserta' => ['sometimes', 'boolean'],
            'tampil_publik'       => ['sometimes', 'boolean'],
            'kepemilikan_hki'     => ['sometimes', Rule::in(self::HKI_VALUES)],
            'nomor_perjanjian'    => ['nullable', 'string', 'max:100'],
            'dokumen_perjanjian'  => ['nullable', 'string', 'max:255'],
            'urutan'              => ['sometimes', 'integer', 'min:0'],
        ]);

        try {
            $partnership = $this->karyaMitraService->createPartnership($validated);

            return $this->jsonResponse(true, 'Kolaborasi karya berhasil dibuat.', $partnership, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function show(Request $request, KaryaMitra $partnership): JsonResponse
    {
        $partnership->load(['karya.submitter', 'mitra', 'kontribusis', 'hasils']);

        if (! $this->canViewPartnership($request, $partnership)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail kolaborasi karya berhasil dimuat.', $partnership);
    }

    public function update(Request $request, KaryaMitra $partnership): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'peran'               => ['sometimes', 'required', Rule::in(self::PERAN_VALUES)],
            'ringkasan'           => ['nullable', 'string', 'max:500'],
            'status'              => ['sometimes', Rule::in(self::STATUS_VALUES)],
            'tanggal_mulai'       => ['nullable', 'date'],
            'tanggal_selesai'     => ['nullable', 'date'],
            'persetujuan_mitra'   => ['sometimes', 'boolean'],
            'persetujuan_peserta' => ['sometimes', 'boolean'],
            'tampil_publik'       => ['sometimes', 'boolean'],
            'kepemilikan_hki'     => ['sometimes', Rule::in(self::HKI_VALUES)],
            'nomor_perjanjian'    => ['nullable', 'string', 'max:100'],
            'dokumen_perjanjian'  => ['nullable', 'string', 'max:255'],
            'urutan'              => ['sometimes', 'integer', 'min:0'],
        ]);

        try {
            $updated = $this->karyaMitraService->updatePartnership($partnership, $validated);

            return $this->jsonResponse(true, 'Kolaborasi karya berhasil diperbarui.', $updated);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function destroy(Request $request, KaryaMitra $partnership): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $partnership->delete();

        return $this->jsonResponse(true, 'Kolaborasi karya berhasil dihapus.');
    }

    // ── CONTRIBUTIONS (KARYA_MITRA_KONTRIBUSI) ────────────────────────────────

    public function indexContributions(Request $request, KaryaMitra $partnership): JsonResponse
    {
        if (! $this->canViewPartnership($request, $partnership)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Daftar kontribusi mitra berhasil dimuat.', $partnership->kontribusis()->get());
    }

    public function storeContribution(Request $request, KaryaMitra $partnership): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'jenis'     => ['required', Rule::in(self::KONTRIBUSI_VALUES)],
            'deskripsi' => ['required', 'string', 'max:255'],
            'nilai'     => ['nullable', 'numeric', 'min:0'],
            'tanggal'   => ['nullable', 'date'],
        ]);

        $contribution = $partnership->kontribusis()->create($validated);

        return $this->jsonResponse(true, 'Kontribusi mitra berhasil ditambahkan.', $contribution, null, 201);
    }

    public function updateContribution(
        Request $request,
        KaryaMitra $partnership,
        KaryaMitraKontribusi $contribution
    ): JsonResponse {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $contribution->karya_mitra_id !== (int) $partnership->id) {
            return $this->jsonResponse(false, 'Kontribusi bukan milik kolaborasi tersebut.', null, null, 404);
        }

        $validated = $request->validate([
            'jenis'     => ['sometimes', 'required', Rule::in(self::KONTRIBUSI_VALUES)],
            'deskripsi' => ['sometimes', 'required', 'string', 'max:255'],
            'nilai'     => ['nullable', 'numeric', 'min:0'],
            'tanggal'   => ['nullable', 'date'],
        ]);

        $contribution->update($validated);

        return $this->jsonResponse(true, 'Kontribusi mitra berhasil diperbarui.', $contribution->fresh());
    }

    public function destroyContribution(
        Request $request,
        KaryaMitra $partnership,
        KaryaMitraKontribusi $contribution
    ): JsonResponse {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $contribution->karya_mitra_id !== (int) $partnership->id) {
            return $this->jsonResponse(false, 'Kontribusi bukan milik kolaborasi tersebut.', null, null, 404);
        }

        $contribution->delete();

        return $this->jsonResponse(true, 'Kontribusi mitra berhasil dihapus.');
    }

    // ── OUTCOMES (KARYA_MITRA_HASIL — H+30) ───────────────────────────────────

    public function indexOutcomes(Request $request, KaryaMitra $partnership): JsonResponse
    {
        if (! $this->canViewPartnership($request, $partnership)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Daftar hasil kolaborasi berhasil dimuat.', $partnership->hasils()->get());
    }

    public function storeOutcome(Request $request, KaryaMitra $partnership): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'jenis'         => ['required', Rule::in(self::HASIL_VALUES)],
            'judul'         => ['required', 'string', 'max:200'],
            'deskripsi'     => ['nullable', 'string'],
            'tanggal'       => ['nullable', 'date'],
            'nilai'         => ['nullable', 'numeric', 'min:0'],
            'bukti_file'    => ['nullable', 'string', 'max:255'],
            'url_bukti'     => ['nullable', 'url', 'max:255'],
            'tampil_publik' => ['sometimes', 'boolean'],
        ]);

        $outcome = $partnership->hasils()->create($validated);

        return $this->jsonResponse(true, 'Hasil kolaborasi berhasil dicatat.', $outcome, null, 201);
    }

    public function updateOutcome(
        Request $request,
        KaryaMitra $partnership,
        KaryaMitraHasil $outcome
    ): JsonResponse {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $outcome->karya_mitra_id !== (int) $partnership->id) {
            return $this->jsonResponse(false, 'Hasil bukan milik kolaborasi tersebut.', null, null, 404);
        }

        $validated = $request->validate([
            'jenis'         => ['sometimes', 'required', Rule::in(self::HASIL_VALUES)],
            'judul'         => ['sometimes', 'required', 'string', 'max:200'],
            'deskripsi'     => ['nullable', 'string'],
            'tanggal'       => ['nullable', 'date'],
            'nilai'         => ['nullable', 'numeric', 'min:0'],
            'bukti_file'    => ['nullable', 'string', 'max:255'],
            'url_bukti'     => ['nullable', 'url', 'max:255'],
            'tampil_publik' => ['sometimes', 'boolean'],
        ]);

        $outcome->update($validated);

        return $this->jsonResponse(true, 'Hasil kolaborasi berhasil diperbarui.', $outcome->fresh());
    }

    public function destroyOutcome(
        Request $request,
        KaryaMitra $partnership,
        KaryaMitraHasil $outcome
    ): JsonResponse {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $outcome->karya_mitra_id !== (int) $partnership->id) {
            return $this->jsonResponse(false, 'Hasil bukan milik kolaborasi tersebut.', null, null, 404);
        }

        $outcome->delete();

        return $this->jsonResponse(true, 'Hasil kolaborasi berhasil dihapus.');
    }

    private function canViewPartnership(Request $request, KaryaMitra $partnership): bool
    {
        if ($this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return true;
        }

        $user = $request->user();
        if ($user && $partnership->karya?->submitter?->user_id === $user->id) {
            return true;
        }

        return false;
    }
}
