<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\KriteriaPenilaian;
use Illuminate\Http\Request;

class KriteriaPenilaianController extends Controller
{
    public function index()
    {
        return response()->json(
            KriteriaPenilaian::orderBy('urutan')->paginate(10)
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'festival_id' => 'required|exists:festival,id',
            'nama' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:255',
            'bobot' => 'required|numeric|min:0|max:100',
            'skor_min' => 'sometimes|numeric|min:0',
            'skor_maks' => 'sometimes|numeric|gt:skor_min',
            'urutan' => 'sometimes|integer|min:0',
        ]);

        $kriteria = KriteriaPenilaian::create($validated);

        return response()->json([
            'message' => 'Kriteria penilaian berhasil ditambahkan',
            'data' => $kriteria,
        ], 201);
    }

    public function show(KriteriaPenilaian $kriteriaPenilaian)
    {
        return response()->json([
            'data' => $kriteriaPenilaian,
        ]);
    }

    public function update(
        Request $request,
        KriteriaPenilaian $kriteriaPenilaian
    ) {
        $validated = $request->validate([
            'festival_id' => 'sometimes|required|exists:festival,id',
            'nama' => 'sometimes|required|string|max:100',
            'deskripsi' => 'nullable|string|max:255',
            'bobot' => 'sometimes|required|numeric|min:0|max:100',
            'skor_min' => 'sometimes|numeric|min:0',
            'skor_maks' => 'sometimes|numeric|gt:skor_min',
            'urutan' => 'sometimes|integer|min:0',
        ]);

        $kriteriaPenilaian->update($validated);

        return response()->json([
            'message' => 'Kriteria penilaian berhasil diperbarui',
            'data' => $kriteriaPenilaian->fresh(),
        ]);
    }

    public function destroy(KriteriaPenilaian $kriteriaPenilaian)
    {
        $kriteriaPenilaian->delete();

        return response()->json([
            'message' => 'Kriteria penilaian berhasil dihapus',
        ]);
    }
}
