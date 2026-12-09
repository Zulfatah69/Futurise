<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Api\v1\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Lokasi;
use App\Models\User;
use App\Services\JadwalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationScheduleController extends Controller
{
    use ApiResponses;

    private const LOCATION_MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'venue-teknis', 'program-kurasi'];
    private const SCHEDULE_MANAGE_ROLES = ['super-admin', 'ketua-pelaksana', 'program-kurasi'];

    public function __construct(
        protected JadwalService $jadwalService
    ) {}

    // ── PUBLIC ENDPOINTS ──────────────────────────────────────────────────────

    public function publicLocations(Request $request): JsonResponse
    {
        $query = Lokasi::query()
            ->where('aktif', true)
            ->orderBy('nama');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->query('tipe'));
        }

        return $this->jsonResponse(true, 'Daftar lokasi publik berhasil dimuat.', $query->get([
            'id', 'festival_id', 'nama', 'tipe', 'gedung_area', 'kapasitas', 'url_virtual', 'keterangan',
        ]));
    }

    public function publicSchedules(Request $request): JsonResponse
    {
        $query = Jadwal::query()
            ->with([
                'lokasi:id,nama,tipe,gedung_area,url_virtual',
                'karya:id,judul,kategori',
            ])
            ->where('is_tampil_publik', true)
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->orderBy('urutan_tampil');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->query('tanggal'));
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->query('jenis'));
        }

        if ($request->filled('lokasi_id')) {
            $query->where('lokasi_id', (int) $request->query('lokasi_id'));
        }

        return $this->jsonResponse(true, 'Jadwal acara publik berhasil dimuat.', $query->get([
            'id', 'festival_id', 'karya_id', 'lokasi_id', 'jenis', 'judul_sesi',
            'tanggal', 'waktu_mulai', 'waktu_selesai', 'urutan_tampil', 'status',
        ]));
    }

    // ── LOKASI CRUD ───────────────────────────────────────────────────────────

    public function indexLocations(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, User::ADMIN_ROLES)) {
            return $this->forbiddenResponse();
        }

        $query = Lokasi::query()->with('festival:id,nama')->orderBy('nama');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->query('tipe'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar lokasi berhasil dimuat.');
    }

    public function storeLocation(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::LOCATION_MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id' => ['required', 'integer', 'exists:festival,id'],
            'nama'        => ['required', 'string', 'max:100'],
            'tipe'        => ['required', Rule::in(['panggung', 'booth', 'ruang', 'virtual'])],
            'gedung_area' => ['nullable', 'string', 'max:100'],
            'kapasitas'   => ['nullable', 'integer', 'min:0'],
            'url_virtual' => ['nullable', 'url', 'max:255'],
            'keterangan'  => ['nullable', 'string', 'max:255'],
            'aktif'       => ['sometimes', 'boolean'],
        ]);

        $lokasi = Lokasi::create($validated);

        return $this->jsonResponse(true, 'Data lokasi berhasil ditambahkan.', $lokasi, null, 201);
    }

    public function showLocation(Request $request, Lokasi $lokasi): JsonResponse
    {
        if (! $this->hasAllowedRole($request, User::ADMIN_ROLES)) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(true, 'Detail lokasi berhasil dimuat.', $lokasi->load('festival:id,nama'));
    }

    public function updateLocation(Request $request, Lokasi $lokasi): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::LOCATION_MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id' => ['sometimes', 'required', 'integer', 'exists:festival,id'],
            'nama'        => ['sometimes', 'required', 'string', 'max:100'],
            'tipe'        => ['sometimes', 'required', Rule::in(['panggung', 'booth', 'ruang', 'virtual'])],
            'gedung_area' => ['nullable', 'string', 'max:100'],
            'kapasitas'   => ['nullable', 'integer', 'min:0'],
            'url_virtual' => ['nullable', 'url', 'max:255'],
            'keterangan'  => ['nullable', 'string', 'max:255'],
            'aktif'       => ['sometimes', 'boolean'],
        ]);

        $lokasi->update($validated);

        return $this->jsonResponse(true, 'Data lokasi berhasil diperbarui.', $lokasi->fresh());
    }

    public function destroyLocation(Request $request, Lokasi $lokasi): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $lokasi->delete();

        return $this->jsonResponse(true, 'Data lokasi berhasil dihapus.');
    }

    // ── JADWAL CRUD ───────────────────────────────────────────────────────────

    public function indexSchedules(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, array_merge(User::ADMIN_ROLES, ['juri']))) {
            return $this->forbiddenResponse();
        }

        $query = Jadwal::query()
            ->with(['festival:id,nama', 'lokasi:id,nama,tipe', 'karya:id,judul', 'juri:id,nama_lengkap,email'])
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai');

        if ($request->filled('festival_id')) {
            $query->where('festival_id', (int) $request->query('festival_id'));
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->query('tanggal'));
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->query('jenis'));
        }

        if ($request->filled('lokasi_id')) {
            $query->where('lokasi_id', (int) $request->query('lokasi_id'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return $this->paginatedResponse($query->paginate($perPage), 'Daftar jadwal berhasil dimuat.');
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::SCHEDULE_MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id'      => ['required', 'integer', 'exists:festival,id'],
            'karya_id'         => ['nullable', 'integer', 'exists:karya,id'],
            'lokasi_id'        => ['required', 'integer', 'exists:lokasi,id'],
            'jenis'            => ['required', Rule::in(['presentasi', 'pameran', 'demo', 'penjurian', 'workshop', 'acara_umum'])],
            'judul_sesi'       => ['nullable', 'string', 'max:200'],
            'tanggal'          => ['required', 'date'],
            'waktu_mulai'      => ['required', 'date_format:H:i,H:i:s'],
            'waktu_selesai'    => ['required', 'date_format:H:i,H:i:s'],
            'urutan_tampil'    => ['sometimes', 'integer', 'min:0'],
            'status'           => ['sometimes', Rule::in(['terjadwal', 'berlangsung', 'selesai', 'ditunda', 'dibatalkan'])],
            'is_tampil_publik' => ['sometimes', 'boolean'],
            'catatan'          => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $jadwal = $this->jadwalService->saveSchedule($validated);

            return $this->jsonResponse(true, 'Jadwal berhasil ditambahkan.', $jadwal, null, 201);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function showSchedule(Request $request, Jadwal $jadwal): JsonResponse
    {
        if (! $this->hasAllowedRole($request, array_merge(User::ADMIN_ROLES, ['juri']))) {
            return $this->forbiddenResponse();
        }

        return $this->jsonResponse(
            true,
            'Detail jadwal berhasil dimuat.',
            $jadwal->load(['festival:id,nama', 'lokasi', 'karya:id,judul', 'juri'])
        );
    }

    public function updateSchedule(Request $request, Jadwal $jadwal): JsonResponse
    {
        if (! $this->hasAllowedRole($request, self::SCHEDULE_MANAGE_ROLES)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'festival_id'      => ['sometimes', 'required', 'integer', 'exists:festival,id'],
            'karya_id'         => ['nullable', 'integer', 'exists:karya,id'],
            'lokasi_id'        => ['sometimes', 'required', 'integer', 'exists:lokasi,id'],
            'jenis'            => ['sometimes', 'required', Rule::in(['presentasi', 'pameran', 'demo', 'penjurian', 'workshop', 'acara_umum'])],
            'judul_sesi'       => ['nullable', 'string', 'max:200'],
            'tanggal'          => ['sometimes', 'required', 'date'],
            'waktu_mulai'      => ['sometimes', 'required', 'date_format:H:i,H:i:s'],
            'waktu_selesai'    => ['sometimes', 'required', 'date_format:H:i,H:i:s'],
            'urutan_tampil'    => ['sometimes', 'integer', 'min:0'],
            'status'           => ['sometimes', Rule::in(['terjadwal', 'berlangsung', 'selesai', 'ditunda', 'dibatalkan'])],
            'is_tampil_publik' => ['sometimes', 'boolean'],
            'catatan'          => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $updated = $this->jadwalService->saveSchedule($validated, $jadwal);

            return $this->jsonResponse(true, 'Jadwal berhasil diperbarui.', $updated);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($e);
        }
    }

    public function destroySchedule(Request $request, Jadwal $jadwal): JsonResponse
    {
        if (! $this->hasAllowedRole($request, ['super-admin', 'ketua-pelaksana'])) {
            return $this->forbiddenResponse();
        }

        $jadwal->delete();

        return $this->jsonResponse(true, 'Jadwal berhasil dihapus.');
    }
}
