<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Festival;
use App\Models\Mitra;
use App\Models\MitraKontak;
use App\Models\Sponsor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SponsorPartnerController extends Controller
{
    use ApiResponses;

    private const VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'industri-sponsor', 'publikasi', 'keuangan', 'sekretariat', 'venue-teknis'];
    private const MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'industri-sponsor'];

    // ── PUBLIC ENDPOINTS (TANPA DATA INTERNAL/RAHASIA) ────────────────────────

    public function publicSponsors(Request $request): JsonResponse
    {
        if ($request->filled('festival_id')) {
            $festival = Festival::findOrFail((int) $request->query('festival_id'));
            $sponsors = $festival->sponsors()
                ->where('sponsors.aktif', true)
                ->get()
                ->map(fn (Sponsor $s) => [
                    'id'          => $s->id,
                    'nama'        => $s->nama,
                    'logo'        => $s->logo,
                    'website_url' => $s->website_url,
                    'tingkat'     => $s->pivot->tingkat,
                    'urutan'      => $s->pivot->urutan,
                ]);

            return $this->jsonResponse(true, 'Daftar sponsor publik festival berhasil dimuat.', $sponsors);
        }

        $sponsors = Sponsor::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'nama', 'logo', 'website_url', 'tingkat', 'urutan']);

        return $this->jsonResponse(true, 'Daftar sponsor publik berhasil dimuat.', $sponsors);
    }

    public function publicPartners(Request $request): JsonResponse
    {
        if ($request->filled('festival_id')) {
            $festival = Festival::findOrFail((int) $request->query('festival_id'));
            $partners = $festival->mitras()
                ->where('mitra.aktif', true)
                ->wherePivot('tampil_publik', true)
                ->wherePivotNotIn('status', ['mundur'])
                ->get()
                ->map(fn (Mitra $m) => [
                    'id'                => $m->id,
                    'nama'              => $m->nama,
                    'slug'              => $m->slug,
                    'jenis'             => $m->jenis,
                    'deskripsi'         => $m->deskripsi,
                    'logo'              => $m->logo,
                    'website_url'       => $m->website_url,
                    'media_sosial'      => $m->media_sosial,
                    'kota'              => $m->kota,
                    'provinsi'          => $m->provinsi,
                    'peran'             => $m->pivot->peran,
                    'bentuk_kontribusi' => $m->pivot->bentuk_kontribusi,
                    'urutan'            => $m->pivot->urutan,
                ]);

            return $this->jsonResponse(true, 'Daftar mitra publik festival berhasil dimuat.', $partners);
        }

        $query = Mitra::query()
            ->where('aktif', true)
            ->orderBy('nama');

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->query('jenis'));
        }

        return $this->jsonResponse(true, 'Daftar mitra publik berhasil dimuat.', $query->get([
            'id', 'nama', 'slug', 'jenis', 'deskripsi', 'logo', 'website_url', 'media_sosial', 'kota', 'provinsi',
        ]));
    }

    // ── SPONSORS CRUD ─────────────────────────────────────────────────────────

    public function indexSponsors(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Sponsor::query()->orderBy('urutan')->orderBy('nama');
        if ($request->has('aktif')) {
            $query->where('aktif', filter_var($request->query('aktif'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar sponsor berhasil dimuat.');
    }

    public function storeSponsor(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama'        => ['required', 'string', 'max:100'],
            'logo'        => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'tingkat'     => ['nullable', Rule::in(['platinum', 'gold', 'silver', 'bronze', 'mitra_media', 'pendukung'])],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
            'aktif'       => ['sometimes', 'boolean'],
        ]);

        $sponsor = Sponsor::create($validated);

        return $this->jsonResponse(true, 'Sponsor berhasil ditambahkan.', $sponsor, null, 201);
    }

    public function showSponsor(Request $request, Sponsor $sponsor): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail sponsor berhasil dimuat.', $sponsor->load('festivals'));
    }

    public function updateSponsor(Request $request, Sponsor $sponsor): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama'        => ['sometimes', 'required', 'string', 'max:100'],
            'logo'        => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'tingkat'     => ['nullable', Rule::in(['platinum', 'gold', 'silver', 'bronze', 'mitra_media', 'pendukung'])],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
            'aktif'       => ['sometimes', 'boolean'],
        ]);

        $sponsor->update($validated);

        return $this->jsonResponse(true, 'Sponsor berhasil diperbarui.', $sponsor->fresh());
    }

    public function destroySponsor(Request $request, Sponsor $sponsor): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $sponsor->delete();

        return $this->jsonResponse(true, 'Sponsor berhasil dihapus.');
    }

    // ── FESTIVAL SPONSORS PIVOT ───────────────────────────────────────────────

    public function indexFestivalSponsors(Request $request, Festival $festival): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Daftar sponsor festival berhasil dimuat.', $festival->sponsors()->get());
    }

    public function attachFestivalSponsor(Request $request, Festival $festival): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'sponsor_id' => ['required', 'integer', 'exists:sponsors,id'],
            'tingkat'    => ['required', Rule::in(['platinum', 'gold', 'silver', 'bronze', 'mitra_media', 'pendukung'])],
            'urutan'     => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($festival->sponsors()->where('sponsors.id', $validated['sponsor_id'])->exists()) {
            return $this->jsonResponse(false, 'Sponsor sudah terhubung dengan festival ini.', null, null, 409);
        }

        $festival->sponsors()->attach($validated['sponsor_id'], [
            'tingkat' => $validated['tingkat'],
            'urutan'  => $validated['urutan'] ?? 0,
        ]);

        return $this->jsonResponse(
            true,
            'Sponsor berhasil ditambahkan ke festival.',
            $festival->sponsors()->where('sponsors.id', $validated['sponsor_id'])->first(),
            null,
            201
        );
    }

    public function updateFestivalSponsor(Request $request, Festival $festival, Sponsor $sponsor): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if (! $festival->sponsors()->where('sponsors.id', $sponsor->id)->exists()) {
            return $this->jsonResponse(false, 'Relasi sponsor pada festival tidak ditemukan.', null, null, 404);
        }

        $validated = $request->validate([
            'tingkat' => ['sometimes', 'required', Rule::in(['platinum', 'gold', 'silver', 'bronze', 'mitra_media', 'pendukung'])],
            'urutan'  => ['sometimes', 'integer', 'min:0'],
        ]);

        $festival->sponsors()->updateExistingPivot($sponsor->id, $validated);

        return $this->jsonResponse(
            true,
            'Data sponsor festival berhasil diperbarui.',
            $festival->sponsors()->where('sponsors.id', $sponsor->id)->first()
        );
    }

    public function detachFestivalSponsor(Request $request, Festival $festival, Sponsor $sponsor): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $detached = $festival->sponsors()->detach($sponsor->id);
        if ($detached === 0) {
            return $this->jsonResponse(false, 'Relasi sponsor pada festival tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(true, 'Sponsor berhasil dilepaskan dari festival.');
    }

    // ── PARTNERS (MITRA) CRUD ─────────────────────────────────────────────────

    public function indexPartners(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Mitra::query()->with('kontaks')->orderBy('nama');
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->query('jenis'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar mitra berhasil dimuat.');
    }

    public function storePartner(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama'         => ['required', 'string', 'max:150'],
            'slug'         => ['nullable', 'string', 'max:150', 'unique:mitra,slug'],
            'jenis'        => ['required', Rule::in(['media', 'komunitas', 'kampus', 'pemerintah', 'teknologi', 'industri', 'lembaga_nirlaba', 'lainnya'])],
            'deskripsi'    => ['nullable', 'string', 'max:500'],
            'logo'         => ['nullable', 'string', 'max:255'],
            'website_url'  => ['nullable', 'url', 'max:255'],
            'media_sosial' => ['nullable', 'array'],
            'alamat'       => ['nullable', 'string', 'max:255'],
            'kota'         => ['nullable', 'string', 'max:100'],
            'provinsi'     => ['nullable', 'string', 'max:100'],
            'aktif'        => ['sometimes', 'boolean'],
        ]);

        if (empty($validated['slug'])) {
            $base = Str::slug($validated['nama']);
            $slug = $base;
            $i = 1;
            while (Mitra::where('slug', $slug)->exists()) {
                $slug = "{$base}-{$i}";
                $i++;
            }
            $validated['slug'] = $slug;
        }

        $mitra = Mitra::create($validated);

        return $this->jsonResponse(true, 'Mitra berhasil ditambahkan.', $mitra, null, 201);
    }

    public function showPartner(Request $request, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail mitra berhasil dimuat.', $mitra->load(['kontaks', 'festivals']));
    }

    public function updatePartner(Request $request, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama'         => ['sometimes', 'required', 'string', 'max:150'],
            'slug'         => ['sometimes', 'required', 'string', 'max:150', Rule::unique('mitra', 'slug')->ignore($mitra->id)],
            'jenis'        => ['sometimes', 'required', Rule::in(['media', 'komunitas', 'kampus', 'pemerintah', 'teknologi', 'industri', 'lembaga_nirlaba', 'lainnya'])],
            'deskripsi'    => ['nullable', 'string', 'max:500'],
            'logo'         => ['nullable', 'string', 'max:255'],
            'website_url'  => ['nullable', 'url', 'max:255'],
            'media_sosial' => ['nullable', 'array'],
            'alamat'       => ['nullable', 'string', 'max:255'],
            'kota'         => ['nullable', 'string', 'max:100'],
            'provinsi'     => ['nullable', 'string', 'max:100'],
            'aktif'        => ['sometimes', 'boolean'],
        ]);

        $mitra->update($validated);

        return $this->jsonResponse(true, 'Data mitra berhasil diperbarui.', $mitra->fresh('kontaks'));
    }

    public function destroyPartner(Request $request, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $mitra->delete();

        return $this->jsonResponse(true, 'Data mitra berhasil dihapus.');
    }

    // ── FESTIVAL PARTNERS PIVOT ───────────────────────────────────────────────

    public function indexFestivalPartners(Request $request, Festival $festival): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Daftar mitra festival berhasil dimuat.', $festival->mitras()->get());
    }

    public function attachFestivalPartner(Request $request, Festival $festival): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'mitra_id'           => ['required', 'integer', 'exists:mitra,id'],
            'peran'              => ['required', Rule::in(['mitra_media', 'mitra_komunitas', 'mitra_akademik', 'mitra_teknologi', 'mitra_pemerintah', 'mitra_lokasi', 'mitra_lainnya'])],
            'bentuk_kontribusi'  => ['nullable', 'string', 'max:255'],
            'status'             => ['sometimes', Rule::in(['diundang', 'dikonfirmasi', 'aktif', 'selesai', 'mundur'])],
            'tampil_publik'      => ['sometimes', 'boolean'],
            'urutan'             => ['sometimes', 'integer', 'min:0'],
            'tanggal_mulai'      => ['nullable', 'date'],
            'tanggal_selesai'    => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'nomor_perjanjian'   => ['nullable', 'string', 'max:100'],
            'dokumen_perjanjian' => ['nullable', 'string', 'max:255'],
            'catatan'            => ['nullable', 'string', 'max:255'],
        ]);

        $exists = DB::table('festival_mitra')
            ->where('festival_id', $festival->id)
            ->where('mitra_id', $validated['mitra_id'])
            ->where('peran', $validated['peran'])
            ->exists();

        if ($exists) {
            return $this->jsonResponse(false, 'Mitra dengan peran yang sama sudah terdaftar pada festival ini.', null, null, 409);
        }

        $mitraId = $validated['mitra_id'];
        unset($validated['mitra_id']);

        $festival->mitras()->attach($mitraId, array_merge([
            'status'        => 'diundang',
            'tampil_publik' => true,
            'urutan'        => 0,
        ], $validated));

        return $this->jsonResponse(
            true,
            'Mitra berhasil ditambahkan ke festival.',
            $festival->mitras()->where('mitra.id', $mitraId)->wherePivot('peran', $validated['peran'])->first(),
            null,
            201
        );
    }

    public function updateFestivalPartner(Request $request, Festival $festival, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'peran'              => ['required', Rule::in(['mitra_media', 'mitra_komunitas', 'mitra_akademik', 'mitra_teknologi', 'mitra_pemerintah', 'mitra_lokasi', 'mitra_lainnya'])],
            'bentuk_kontribusi'  => ['nullable', 'string', 'max:255'],
            'status'             => ['sometimes', Rule::in(['diundang', 'dikonfirmasi', 'aktif', 'selesai', 'mundur'])],
            'tampil_publik'      => ['sometimes', 'boolean'],
            'urutan'             => ['sometimes', 'integer', 'min:0'],
            'tanggal_mulai'      => ['nullable', 'date'],
            'tanggal_selesai'    => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'nomor_perjanjian'   => ['nullable', 'string', 'max:100'],
            'dokumen_perjanjian' => ['nullable', 'string', 'max:255'],
            'catatan'            => ['nullable', 'string', 'max:255'],
        ]);

        $peran = $validated['peran'];
        unset($validated['peran']);

        $updated = DB::table('festival_mitra')
            ->where('festival_id', $festival->id)
            ->where('mitra_id', $mitra->id)
            ->where('peran', $peran)
            ->update($validated);

        if ($updated === 0) {
            return $this->jsonResponse(false, 'Relasi mitra dengan peran tersebut tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(
            true,
            'Kerja sama mitra berhasil diperbarui.',
            $festival->mitras()->where('mitra.id', $mitra->id)->wherePivot('peran', $peran)->first()
        );
    }

    public function detachFestivalPartner(Request $request, Festival $festival, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = DB::table('festival_mitra')
            ->where('festival_id', $festival->id)
            ->where('mitra_id', $mitra->id);

        if ($request->filled('peran')) {
            $query->where('peran', $request->input('peran'));
        }

        $deleted = $query->delete();
        if ($deleted === 0) {
            return $this->jsonResponse(false, 'Relasi mitra pada festival tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(true, 'Mitra berhasil dilepaskan dari festival.');
    }

    // ── PARTNER CONTACTS (MITRA_KONTAK) ───────────────────────────────────────

    public function indexPartnerContacts(Request $request, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Daftar kontak mitra berhasil dimuat.', $mitra->kontaks()->get());
    }

    public function storePartnerContact(Request $request, Mitra $mitra): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'nama'       => ['required', 'string', 'max:100'],
            'jabatan'    => ['nullable', 'string', 'max:100'],
            'email'      => ['nullable', 'email', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'is_utama'   => ['sometimes', 'boolean'],
        ]);

        $kontak = $mitra->kontaks()->create($validated);

        return $this->jsonResponse(true, 'Kontak mitra berhasil ditambahkan.', $kontak, null, 201);
    }

    public function updatePartnerContact(Request $request, Mitra $mitra, MitraKontak $kontak): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $kontak->mitra_id !== (int) $mitra->id) {
            return $this->jsonResponse(false, 'Kontak bukan milik mitra tersebut.', null, null, 404);
        }

        $validated = $request->validate([
            'nama'       => ['sometimes', 'required', 'string', 'max:100'],
            'jabatan'    => ['nullable', 'string', 'max:100'],
            'email'      => ['nullable', 'email', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'is_utama'   => ['sometimes', 'boolean'],
        ]);

        $kontak->update($validated);

        return $this->jsonResponse(true, 'Kontak mitra berhasil diperbarui.', $kontak->fresh());
    }

    public function destroyPartnerContact(Request $request, Mitra $mitra, MitraKontak $kontak): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $kontak->mitra_id !== (int) $mitra->id) {
            return $this->jsonResponse(false, 'Kontak bukan milik mitra tersebut.', null, null, 404);
        }

        $kontak->delete();

        return $this->jsonResponse(true, 'Kontak mitra berhasil dihapus.');
    }
}
