<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Juri;
use App\Services\JadwalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JuriController extends Controller
{
    use ApiResponses;

    private const VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi', 'sekretariat'];
    private const MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi'];

    public function __construct(
        protected JadwalService $jadwalService
    ) {}

    public function index(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Juri::query()->orderByDesc('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('institusi', 'like', "%{$search}%");
            });
        }

        if ($request->has('aktif')) {
            $query->where('aktif', filter_var($request->query('aktif'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar juri berhasil dimuat.');
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama_lengkap'    => ['required', 'string', 'max:100'],
            'email'           => ['required', 'email', 'max:100', 'unique:juri,email'],
            'institusi'       => ['nullable', 'string', 'max:150'],
            'bidang_keahlian' => ['nullable', 'string', 'max:100'],
            'aktif'           => ['sometimes', 'boolean'],
        ]);

        $juri = Juri::create($validated);

        return $this->jsonResponse(true, 'Data juri berhasil ditambahkan.', $juri, null, 201);
    }

    public function show(Request $request, Juri $juri): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $juri->load(['jadwal.lokasi', 'jadwal.karya']);

        return $this->jsonResponse(true, 'Detail juri berhasil dimuat.', $juri);
    }

    public function update(Request $request, Juri $juri): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama_lengkap'    => ['sometimes', 'required', 'string', 'max:100'],
            'email'           => ['sometimes', 'required', 'email', 'max:100', Rule::unique('juri', 'email')->ignore($juri->id)],
            'institusi'       => ['nullable', 'string', 'max:150'],
            'bidang_keahlian' => ['nullable', 'string', 'max:100'],
            'aktif'           => ['sometimes', 'boolean'],
        ]);

        $juri->update($validated);

        return $this->jsonResponse(true, 'Data juri berhasil diperbarui.', $juri->fresh());
    }

    public function destroy(Request $request, Juri $juri): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $juri->delete();

        return $this->jsonResponse(true, 'Data juri berhasil dihapus.');
    }

    /**
     * GET /api/v1/judge-schedules
     */
    public function listSchedules(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $this->hasAllowedRole($request, self::VIEW_ROLES);
        $isJudge = $user && $user->account_status === 'active' && $user->hasRole('juri');

        if (! $isAdmin && ! $isJudge) {
            return $this->forbiddenResponse();
        }

        $query = Jadwal::query()
            ->with(['festival', 'lokasi', 'karya', 'juri'])
            ->whereHas('juri')
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai');

        if (! $isAdmin && $isJudge) {
            $juri = Juri::findByUser($user);
            if (! $juri) {
                return $this->jsonResponse(true, 'Daftar jadwal penjurian berhasil dimuat.', []);
            }
            $query->whereHas('juri', fn ($q) => $q->where('juri.id', $juri->id));
        } elseif ($request->filled('juri_id')) {
            $query->whereHas('juri', fn ($q) => $q->where('juri.id', (int) $request->query('juri_id')));
        }

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        return $this->jsonResponse(true, 'Daftar jadwal penjurian berhasil dimuat.', $query->get());
    }

    /**
     * POST /api/v1/judge-schedules
     */
    public function assignSchedule(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:jadwal,id'],
            'juri_id'   => ['required', 'integer', 'exists:juri,id'],
        ]);

        $jadwal = Jadwal::findOrFail($validated['jadwal_id']);
        $juri = Juri::findOrFail($validated['juri_id']);

        try {
            $updated = $this->jadwalService->assignJudge($jadwal, $juri);

            return $this->jsonResponse(true, 'Juri berhasil ditugaskan ke jadwal.', $updated, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    /**
     * DELETE /api/v1/judge-schedules
     */
    public function unassignSchedule(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:jadwal,id'],
            'juri_id'   => ['required', 'integer', 'exists:juri,id'],
        ]);

        $jadwal = Jadwal::findOrFail($validated['jadwal_id']);
        $detached = $jadwal->juri()->detach($validated['juri_id']);

        if ($detached === 0) {
            return $this->jsonResponse(false, 'Penugasan juri pada jadwal tersebut tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(true, 'Penugasan juri berhasil dibatalkan.');
    }
}
