<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Booth;
use App\Models\BoothPenghuni;
use App\Models\BoothZona;
use App\Models\KebutuhanTeknisBooth;
use App\Models\Lokasi;
use App\Services\BoothService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BoothController extends Controller
{
    use ApiResponses;

    private const VIEW_ROLES = ['super-admin', 'ketua-pelaksana', 'venue-teknis', 'industri-sponsor', 'sekretariat', 'program-kurasi', 'registrasi-layanan'];
    private const MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'venue-teknis'];
    private const CHECKIN_ROLES = ['super-admin', 'ketua-pelaksana', 'venue-teknis', 'registrasi-layanan'];

    public function __construct(
        protected BoothService $boothService
    ) {}

    // ── BOOTH ZONES ───────────────────────────────────────────────────────────

    public function indexZones(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = BoothZona::query()->with('festival:id,nama')->withCount('booths')->orderBy('urutan');
        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar zona booth berhasil dimuat.');
    }

    public function storeZone(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id' => ['required', 'integer', 'exists:festival,id'],
            'nama'        => [
                'required', 'string', 'max:100',
                Rule::unique('booth_zona', 'nama')->where('festival_id', $request->input('festival_id')),
            ],
            'deskripsi'   => ['nullable', 'string', 'max:255'],
            'lantai'      => ['nullable', 'string', 'max:20'],
            'denah_file'  => ['nullable', 'string', 'max:255'],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
        ]);

        $zona = BoothZona::create($validated);

        return $this->jsonResponse(true, 'Zona booth berhasil ditambahkan.', $zona, null, 201);
    }

    public function showZone(Request $request, BoothZona $zona): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail zona booth berhasil dimuat.', $zona->load(['festival:id,nama', 'booths']));
    }

    public function updateZone(Request $request, BoothZona $zona): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $festivalId = (int) $request->input('festival_id', $zona->festival_id);

        $validated = $request->validate([
            'festival_id' => ['sometimes', 'required', 'integer', 'exists:festival,id'],
            'nama'        => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('booth_zona', 'nama')->where('festival_id', $festivalId)->ignore($zona->id),
            ],
            'deskripsi'   => ['nullable', 'string', 'max:255'],
            'lantai'      => ['nullable', 'string', 'max:20'],
            'denah_file'  => ['nullable', 'string', 'max:255'],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
        ]);

        $zona->update($validated);

        return $this->jsonResponse(true, 'Zona booth berhasil diperbarui.', $zona->fresh());
    }

    public function destroyZone(Request $request, BoothZona $zona): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $zona->delete();

        return $this->jsonResponse(true, 'Zona booth berhasil dihapus.');
    }

    // ── BOOTHS ────────────────────────────────────────────────────────────────

    public function indexBooths(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Booth::query()
            ->with(['festival:id,nama', 'zona:id,nama,lantai', 'lokasi:id,nama', 'penghunis'])
            ->orderBy('kode');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('zona_id')) {
            $query->where('zona_id', (int) $request->query('zona_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar booth berhasil dimuat.');
    }

    public function storeBooth(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $festivalId = (int) $request->input('festival_id');

        $validated = $request->validate([
            'festival_id'  => ['required', 'integer', 'exists:festival,id'],
            'zona_id'      => ['nullable', 'integer', 'exists:booth_zona,id'],
            'lokasi_id'    => ['nullable', 'integer', 'exists:lokasi,id'],
            'kode'         => [
                'required', 'string', 'max:20',
                Rule::unique('booth', 'kode')->where('festival_id', $festivalId),
            ],
            'tipe'         => ['required', Rule::in(['standar', 'premium', 'meja', 'virtual', 'outdoor'])],
            'panjang_m'    => ['nullable', 'numeric', 'min:0'],
            'lebar_m'      => ['nullable', 'numeric', 'min:0'],
            'pos_x'        => ['nullable', 'numeric'],
            'pos_y'        => ['nullable', 'numeric'],
            'listrik_watt' => ['nullable', 'integer', 'min:0'],
            'ada_internet' => ['sometimes', 'boolean'],
            'fasilitas'    => ['nullable', 'string', 'max:255'],
            'url_virtual'  => ['nullable', 'url', 'max:255'],
            'status'       => ['sometimes', Rule::in(['tersedia', 'dipesan', 'terisi', 'tidak_tersedia'])],
            'catatan'      => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['zona_id'])) {
            $zona = BoothZona::find($validated['zona_id']);
            if (! $zona || (int) $zona->festival_id !== $festivalId) {
                return $this->jsonResponse(false, 'Zona booth bukan milik festival tersebut.', null, null, 422);
            }
        }

        if (! empty($validated['lokasi_id'])) {
            $lokasi = Lokasi::find($validated['lokasi_id']);
            if (! $lokasi || (int) $lokasi->festival_id !== $festivalId) {
                return $this->jsonResponse(false, 'Lokasi bukan milik festival tersebut.', null, null, 422);
            }
        }

        $booth = Booth::create($validated);

        return $this->jsonResponse(true, 'Booth berhasil ditambahkan.', $booth->load(['zona', 'lokasi']), null, 201);
    }

    public function showBooth(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Detail booth berhasil dimuat.',
            $booth->load(['festival:id,nama', 'zona', 'lokasi', 'penghunis.karya', 'penghunis.sponsor', 'penghunis.mitra'])
        );
    }

    public function updateBooth(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $festivalId = (int) $request->input('festival_id', $booth->festival_id);

        $validated = $request->validate([
            'festival_id'  => ['sometimes', 'required', 'integer', 'exists:festival,id'],
            'zona_id'      => ['nullable', 'integer', 'exists:booth_zona,id'],
            'lokasi_id'    => ['nullable', 'integer', 'exists:lokasi,id'],
            'kode'         => [
                'sometimes', 'required', 'string', 'max:20',
                Rule::unique('booth', 'kode')->where('festival_id', $festivalId)->ignore($booth->id),
            ],
            'tipe'         => ['sometimes', 'required', Rule::in(['standar', 'premium', 'meja', 'virtual', 'outdoor'])],
            'panjang_m'    => ['nullable', 'numeric', 'min:0'],
            'lebar_m'      => ['nullable', 'numeric', 'min:0'],
            'pos_x'        => ['nullable', 'numeric'],
            'pos_y'        => ['nullable', 'numeric'],
            'listrik_watt' => ['nullable', 'integer', 'min:0'],
            'ada_internet' => ['sometimes', 'boolean'],
            'fasilitas'    => ['nullable', 'string', 'max:255'],
            'url_virtual'  => ['nullable', 'url', 'max:255'],
            'status'       => ['sometimes', Rule::in(['tersedia', 'dipesan', 'terisi', 'tidak_tersedia'])],
            'catatan'      => ['nullable', 'string', 'max:255'],
        ]);

        $booth->update($validated);

        return $this->jsonResponse(true, 'Booth berhasil diperbarui.', $booth->fresh(['zona', 'lokasi']));
    }

    public function destroyBooth(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $booth->delete();

        return $this->jsonResponse(true, 'Booth berhasil dihapus.');
    }

    // ── BOOTH OCCUPANTS (PENGHUNI) ────────────────────────────────────────────

    public function indexOccupants(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Daftar penghuni booth berhasil dimuat.',
            $booth->penghunis()->with(['karya', 'sponsor', 'mitra'])->orderBy('tanggal')->orderBy('jam_mulai')->get()
        );
    }

    public function allocateOccupant(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'karya_id'    => ['nullable', 'integer', 'exists:karya,id'],
            'sponsor_id'  => ['nullable', 'integer', 'exists:sponsors,id'],
            'mitra_id'    => ['nullable', 'integer', 'exists:mitra,id'],
            'nama_tampil' => ['nullable', 'string', 'max:150'],
            'tanggal'     => ['required', 'date'],
            'jam_mulai'   => ['required', 'date_format:H:i,H:i:s'],
            'jam_selesai' => ['required', 'date_format:H:i,H:i:s'],
            'status'      => ['sometimes', Rule::in(['dipesan', 'dikonfirmasi', 'check_in', 'selesai', 'batal'])],
            'catatan'     => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $occupant = $this->boothService->allocateOccupant($booth, $validated);

            return $this->jsonResponse(true, 'Penghuni booth berhasil dialokasikan.', $occupant, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function removeOccupant(Request $request, Booth $booth, BoothPenghuni $occupant): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $occupant->booth_id !== (int) $booth->id) {
            return $this->jsonResponse(false, 'Penghuni tidak terdaftar pada booth ini.', null, null, 404);
        }

        $this->boothService->removeOccupant($occupant);

        return $this->jsonResponse(true, 'Alokasi penghuni booth berhasil dihapus.');
    }

    public function checkInOccupant(Request $request, BoothPenghuni $occupant): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::CHECKIN_ROLES)) {
            return $this->forbiddenResponse();
        }

        try {
            $updated = $this->boothService->checkInOccupant($occupant);

            return $this->jsonResponse(true, 'Check-in penghuni booth berhasil dicatat.', $updated);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    // ── TECHNICAL REQUIREMENTS (KEBUTUHAN TEKNIS BOOTH — UAT 04) ──────────────

    public function indexTechnicalRequirements(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::VIEW_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Daftar kebutuhan teknis booth berhasil dimuat.',
            $booth->kebutuhanTeknis()->orderByDesc('created_at')->get()
        );
    }

    public function storeTechnicalRequirement(Request $request, Booth $booth): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana', 'venue-teknis', 'industri-sponsor', 'pic-kampus', 'pic-industri', 'pic-sponsor'])) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'booth_penghuni_id' => ['nullable', 'integer', 'exists:booth_penghuni,id'],
            'perangkat'         => ['required', 'string', 'max:150'],
            'jumlah'            => ['sometimes', 'integer', 'min:1'],
            'daya_watt'         => ['sometimes', 'integer', 'min:0'],
            'butuh_internet'    => ['sometimes', 'boolean'],
            'area_demo'         => ['nullable', 'string', 'max:150'],
            'kebutuhan_khusus'  => ['nullable', 'string', 'max:255'],
            'status'            => ['sometimes', Rule::in(['diajukan', 'disetujui', 'tersedia', 'ditolak'])],
        ]);

        // Non-venue roles selalu membuat dengan status 'diajukan'
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            $validated['status'] = 'diajukan';
        }

        $req = $booth->kebutuhanTeknis()->create($validated);

        return $this->jsonResponse(true, 'Kebutuhan teknis booth berhasil ditambahkan.', $req, null, 201);
    }

    public function updateTechnicalRequirement(
        Request $request,
        Booth $booth,
        KebutuhanTeknisBooth $requirement
    ): JsonResponse {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $requirement->booth_id !== (int) $booth->id) {
            return $this->jsonResponse(false, 'Kebutuhan teknis bukan milik booth ini.', null, null, 404);
        }

        $validated = $request->validate([
            'perangkat'        => ['sometimes', 'required', 'string', 'max:150'],
            'jumlah'           => ['sometimes', 'integer', 'min:1'],
            'daya_watt'        => ['sometimes', 'integer', 'min:0'],
            'butuh_internet'   => ['sometimes', 'boolean'],
            'area_demo'        => ['nullable', 'string', 'max:150'],
            'kebutuhan_khusus' => ['nullable', 'string', 'max:255'],
            'status'           => ['sometimes', Rule::in(['diajukan', 'disetujui', 'tersedia', 'ditolak'])],
        ]);

        $requirement->update($validated);

        return $this->jsonResponse(true, 'Kebutuhan teknis booth berhasil diperbarui.', $requirement->fresh());
    }

    public function destroyTechnicalRequirement(
        Request $request,
        Booth $booth,
        KebutuhanTeknisBooth $requirement
    ): JsonResponse {
        if (! $this->hasAllowedRole($request, self::MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        if ((int) $requirement->booth_id !== (int) $booth->id) {
            return $this->jsonResponse(false, 'Kebutuhan teknis bukan milik booth ini.', null, null, 404);
        }

        $requirement->delete();

        return $this->jsonResponse(true, 'Kebutuhan teknis booth berhasil dihapus.');
    }
}
