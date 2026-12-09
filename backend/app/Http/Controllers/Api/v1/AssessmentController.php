<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Juri;
use App\Models\Karya;
use App\Models\Penilaian;
use App\Services\PenilaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    use ApiResponses;

    private const ADMIN_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi'];

    public function __construct(
        protected PenilaianService $penilaianService
    ) {}

    /**
     * GET /api/v1/judge/works
     * Daftar karya yang ditugaskan kepada juri untuk dinilai.
     */
    public function judgeWorks(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $this->hasAllowedRole($request, self::ADMIN_ROLES);
        $isJudge = $this->hasAllowedRole($request, ['juri']);

        if (! $isAdmin && ! $isJudge) {
            return $this->forbiddenResponse();
        }

        $juri = null;
        if ($isAdmin && $request->filled('juri_id')) {
            $juri = Juri::find((int) $request->query('juri_id'));
        } elseif ($user) {
            $juri = Juri::findByUser($user);
        }

        if (! $juri) {
            return $this->jsonResponse(false, 'Profil juri aktif untuk akun ini tidak ditemukan.', null, null, 404);
        }

        $festivalId = $request->filled('festival_id') ? (int) $request->query('festival_id') : null;
        $works = $this->penilaianService->assignedWorksForJudge($juri, $festivalId);

        return $this->jsonResponse(true, 'Daftar karya penugasan juri berhasil dimuat.', $works);
    }

    /**
     * GET /api/v1/assessments
     */
    public function index(Request $request): JsonResponse
    {
        $isAdmin = $this->hasAllowedRole($request, self::ADMIN_ROLES);
        $isJudge = $this->hasAllowedRole($request, ['juri']);

        if (! $isAdmin && ! $isJudge) {
            return $this->forbiddenResponse();
        }

        $query = Penilaian::query()
            ->with(['karya', 'juri', 'detail.kriteria'])
            ->orderByDesc('id');

        if (! $isAdmin) {
            $juri = Juri::findByUser($request->user());
            if (! $juri) {
                return $this->jsonResponse(true, 'Daftar penilaian berhasil dimuat.', []);
            }
            $query->where('juri_id', $juri->id);
        } elseif ($request->filled('juri_id')) {
            $query->where('juri_id', (int) $request->query('juri_id'));
        }

        if ($request->filled('karya_id')) {
            $query->where('karya_id', (int) $request->query('karya_id'));
        }

        if ($request->filled('tahap')) {
            $query->where('tahap', $request->query('tahap'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar penilaian berhasil dimuat.');
    }

    /**
     * GET /api/v1/assessments/{penilaian}
     */
    public function show(Request $request, Penilaian $penilaian): JsonResponse
    {
        if (! $this->canAccessAssessment($request, $penilaian)) {
            return $this->forbiddenResponse();
        }

        $penilaian->load(['karya', 'juri', 'detail.kriteria']);

        return $this->jsonResponse(true, 'Detail penilaian berhasil dimuat.', $penilaian);
    }

    /**
     * POST /api/v1/assessments
     */
    public function store(Request $request): JsonResponse
    {
        $isAdmin = $this->hasAllowedRole($request, self::ADMIN_ROLES);
        $isJudge = $this->hasAllowedRole($request, ['juri']);

        if (! $isAdmin && ! $isJudge) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'karya_id'             => ['required', 'integer', 'exists:karya,id'],
            'juri_id'              => [$isAdmin ? 'required' : 'nullable', 'integer', 'exists:juri,id'],
            'tahap'                => ['sometimes', Rule::in(['seleksi', 'final'])],
            'catatan'              => ['nullable', 'string', 'max:2000'],
            'status'               => ['sometimes', Rule::in(['draft', 'final'])],
            'details'              => ['required', 'array', 'min:1'],
            'details.*.kriteria_id' => ['required', 'integer', 'exists:kriteria_penilaian,id'],
            'details.*.skor'       => ['required', 'numeric'],
            'details.*.komentar'   => ['nullable', 'string', 'max:500'],
        ]);

        if (! $isAdmin) {
            $juri = Juri::findByUser($request->user());
            if (! $juri) {
                return $this->forbiddenResponse('Profil juri aktif tidak ditemukan.');
            }

            if (isset($validated['juri_id']) && (int) $validated['juri_id'] !== (int) $juri->id) {
                return $this->forbiddenResponse('Juri hanya dapat mengisi penilaian atas namanya sendiri.');
            }

            $karya = Karya::findOrFail($validated['karya_id']);
            if (! $this->penilaianService->isJudgeAssignedToWork($juri, $karya)) {
                return $this->forbiddenResponse('Anda tidak ditugaskan untuk menilai karya ini.');
            }

            $validated['juri_id'] = $juri->id;
        }

        try {
            $penilaian = $this->penilaianService->upsertAssessment($validated);

            return $this->jsonResponse(true, 'Penilaian berhasil disimpan.', $penilaian, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * PUT/PATCH /api/v1/assessments/{penilaian}
     */
    public function update(Request $request, Penilaian $penilaian): JsonResponse
    {
        if (! $this->canAccessAssessment($request, $penilaian)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'catatan'              => ['nullable', 'string', 'max:2000'],
            'status'               => ['sometimes', Rule::in(['draft', 'final'])],
            'details'              => ['sometimes', 'array', 'min:1'],
            'details.*.kriteria_id' => ['required_with:details', 'integer', 'exists:kriteria_penilaian,id'],
            'details.*.skor'       => ['required_with:details', 'numeric'],
            'details.*.komentar'   => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->penilaianService->upsertAssessment($validated, $penilaian);

            return $this->jsonResponse(true, 'Penilaian berhasil diperbarui.', $updated);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * POST /api/v1/assessments/{penilaian}/finalize
     * POST /api/v1/assessments/{penilaian}/lock
     */
    public function finalize(Request $request, Penilaian $penilaian): JsonResponse
    {
        if (! $this->canAccessAssessment($request, $penilaian)) {
            return $this->forbiddenResponse();
        }

        try {
            $finalized = $this->penilaianService->finalize($penilaian);

            return $this->jsonResponse(true, 'Penilaian berhasil difinalisasi dan dikunci.', $finalized);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    private function canAccessAssessment(Request $request, Penilaian $penilaian): bool
    {
        if ($this->hasAllowedRole($request, self::ADMIN_ROLES)) {
            return true;
        }

        if ($this->hasAllowedRole($request, ['juri'])) {
            $juri = Juri::findByUser($request->user());

            return $juri !== null && (int) $penilaian->juri_id === (int) $juri->id;
        }

        return false;
    }
}
