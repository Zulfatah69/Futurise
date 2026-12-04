<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Juri;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JuriController extends Controller
{
    public function index()
    {
        return response()->json(
            Juri::orderBy('id', 'desc')->paginate(10)
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:juri,email',
            'institusi' => 'nullable|string|max:150',
            'bidang_keahlian' => 'nullable|string|max:100',
            'aktif' => 'sometimes|boolean',
        ]);

        $juri = Juri::create($validated);

        return response()->json([
            'message' => 'Data juri berhasil ditambahkan',
            'data' => $juri,
        ], 201);
    }

    public function show(Juri $juri)
    {
        return response()->json(['data' => $juri]);
    }

    public function update(Request $request, Juri $juri)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'sometimes|required|string|max:100',
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:100',
                Rule::unique('juri', 'email')->ignore($juri->id),
            ],
            'institusi' => 'nullable|string|max:150',
            'bidang_keahlian' => 'nullable|string|max:100',
            'aktif' => 'sometimes|boolean',
        ]);

        $juri->update($validated);

        return response()->json([
            'message' => 'Data juri berhasil diperbarui',
            'data' => $juri->fresh(),
        ]);
    }

    public function destroy(Juri $juri)
    {
        $juri->delete();

        return response()->json([
            'message' => 'Data juri berhasil dihapus',
        ]);
    }
}
