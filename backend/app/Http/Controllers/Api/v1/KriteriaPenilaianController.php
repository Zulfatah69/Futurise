<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Festival;
use App\Models\KriteriaPenilaian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KriteriaPenilaianController extends Controller
{
    use ApiResponses;

    private const VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi', 'juri'];
    private const MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi'];

    public function index(Request $request, ?Festival $festival = null): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = KriteriaPenilaian::query()->orderBy('urutan')->orderBy('id');

        if ($festival !== null) {
            $query->where('festival_id', $festival->id);
        } elseif ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar kriteria penilaian berhasil dimuat.');
    }

    public function store(Request $request, ?Festival $festival = null): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $rules = [
            'nama'      => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'bobot'     => ['required', 'numeric', 'gt:0', 'max:100'],
            'skor_min'  => ['sometimes', 'numeric', 'min:0'],
            'skor_maks' => ['sometimes', 'numeric'],
            'urutan'    => ['sometimes', 'integer', 'min:0'],
        ];

        if ($festival === null) {
            $rules['festival_id'] = ['required', 'integer', 'exists:festival,id'];
        }

        $validated = $request->validate($rules);

        if ($festival !== null) {
            $validated['festival_id'] = $festival->id;
        }

        $skorMin = (float) ($validated['skor_min'] ?? 1);
        $skorMaks = (float) ($validated['skor_maks'] ?? 5);

        if ($skorMaks <= $skorMin) {
            return $this->jsonResponse(false, 'Skor maksimum harus lebih besar dari skor minimum.', null, null, 422);
        }

        $validated['skor_min'] = $skorMin;
        $validated['skor_maks'] = $skorMaks;

        $kriteria = KriteriaPenilaian::create($validated);

        return $this->jsonResponse(true, 'Kriteria penilaian berhasil ditambahkan.', $kriteria, null, 201);
    }

    public function show(Request $request, KriteriaPenilaian $kriteriaPenilaian): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail kriteria penilaian berhasil dimuat.', $kriteriaPenilaian);
    }

    public function update(Request $request, KriteriaPenilaian $kriteriaPenilaian): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id' => ['sometimes', 'required', 'integer', 'exists:festival,id'],
            'nama'        => ['sometimes', 'required', 'string', 'max:100'],
            'deskripsi'   => ['nullable', 'string', 'max:255'],
            'bobot'       => ['sometimes', 'required', 'numeric', 'gt:0', 'max:100'],
            'skor_min'    => ['sometimes', 'numeric', 'min:0'],
            'skor_maks'   => ['sometimes', 'numeric'],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
        ]);

        $effectiveMin = (float) ($validated['skor_min'] ?? $kriteriaPenilaian->skor_min);
        $effectiveMax = (float) ($validated['skor_maks'] ?? $kriteriaPenilaian->skor_maks);

        if ($effectiveMax <= $effectiveMin) {
            return $this->jsonResponse(false, 'Skor maksimum harus lebih besar dari skor minimum.', null, null, 422);
        }

        $kriteriaPenilaian->update($validated);

        return $this->jsonResponse(true, 'Kriteria penilaian berhasil diperbarui.', $kriteriaPenilaian->fresh());
    }

    public function destroy(Request $request, KriteriaPenilaian $kriteriaPenilaian): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana', 'program-kurasi'])) {
            return $this->forbiddenResponse();
        }

        if ($kriteriaPenilaian->detailPenilaian()->exists()) {
            return $this->jsonResponse(
                false,
                'Kriteria penilaian sudah digunakan dalam data penilaian dan tidak dapat dihapus.',
                null,
                null,
                409
            );
        }

        $kriteriaPenilaian->delete();

        return $this->jsonResponse(true, 'Kriteria penilaian berhasil dihapus.');
    }
}
