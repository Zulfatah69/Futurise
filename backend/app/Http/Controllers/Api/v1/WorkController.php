<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\AnggotaTim;
use App\Models\Festival;
use App\Models\Karya;
use App\Models\KaryaFile;
use App\Models\Peserta;
use App\Models\User;
use App\Services\KaryaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class WorkController extends Controller
{
    public function __construct(
        protected KaryaService $karyaService
    ) {}
    private function jsonResponse(bool $success, string $message, mixed $data = null, mixed $meta = null, int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'success' => $success,
            'message' => $message,
            'data'    => $data,
            'meta'    => $meta,
        ], $statusCode);
    }

    /**
     * Helper untuk mengambil data Peserta dari User yang sedang login.
     */
    private function getCurrentPeserta(Request $request): ?Peserta
    {
        return Peserta::where('user_id', $request->user()->id)->first();
    }

    private function isAdminOrPanitia(Request $request): bool
    {
        $user = $request->user();

        return $user && ($user->hasAnyRole(User::ADMIN_ROLES) || $user->hasRole('panitia'));
    }

    private function hasSameCampusAsPic(User $user, Peserta $peserta, Karya $karya): bool
    {
        if (! $user->hasRole('pic-kampus')) {
            return false;
        }

        $karya->loadMissing('submitter:id,institusi');
        $normalizedInst = mb_strtolower(trim((string) $peserta->institusi));
        $submitterInst = mb_strtolower(trim((string) $karya->submitter?->institusi));

        return $normalizedInst !== '' && $normalizedInst === $submitterInst;
    }

    private function canViewKarya(Request $request, Karya $karya): bool
    {
        if ($this->isAdminOrPanitia($request)) {
            return true;
        }

        $peserta = $this->getCurrentPeserta($request);
        if (! $peserta) {
            return false;
        }

        return $karya->peserta_id === $peserta->id
            || $karya->pesertas()->where('peserta_id', $peserta->id)->exists()
            || $this->hasSameCampusAsPic($request->user(), $peserta, $karya);
    }

    private function canManageKarya(Request $request, Karya $karya, bool $allowAdmin = false): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        if ($allowAdmin && ($user->hasRole('super-admin') || $user->hasRole('admin') || $user->hasAnyRole(User::ADMIN_ROLES))) {
            return true;
        }

        $peserta = $this->getCurrentPeserta($request);
        if (! $peserta) {
            return false;
        }

        return $karya->peserta_id === $peserta->id
            || $this->hasSameCampusAsPic($user, $peserta, $karya);
    }

    /**
     * GET /api/v1/works
     * Menampilkan daftar karya peserta yang sedang login (atau semua karya jika admin/panitia).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Karya::query()->with(['festival:id,nama,edisi,tahun', 'submitter:id,nama_lengkap,institusi', 'anggotaTims', 'files']);

        // Jika bukan admin/panitia, hanya tampilkan karya di mana user adalah ketua/anggota (atau satu kampus untuk PIC Kampus)
        if (! $this->isAdminOrPanitia($request)) {
            $peserta = $this->getCurrentPeserta($request);
            if (! $peserta) {
                return $this->jsonResponse(true, 'Belum memiliki karya yang didaftarkan.', []);
            }

            $user = $request->user();
            $normalizedInst = mb_strtolower(trim((string) $peserta->institusi));

            $query->where(function ($q) use ($peserta, $user, $normalizedInst) {
                $q->where('peserta_id', $peserta->id)
                    ->orWhereHas('pesertas', function ($p) use ($peserta) {
                        $p->where('peserta.id', $peserta->id);
                    });

                if ($user->hasRole('pic-kampus') && $normalizedInst !== '') {
                    $q->orWhereHas('submitter', function ($sq) use ($normalizedInst) {
                        $sq->whereRaw('LOWER(TRIM(institusi)) = ?', [$normalizedInst]);
                    });
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->query('kategori'));
        }

        if ($request->filled('festival_id')) {
            $query->where('festival_id', $request->query('festival_id'));
        }

        if ($request->filled('q')) {
            $search = $request->query('q');
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('teknologi', 'like', "%{$search}%");
            });
        }

        $perPage = min((int) $request->query('per_page', 15), 50);
        $works = $query->latest()->paginate($perPage);

        return $this->jsonResponse(true, 'Daftar karya berhasil dimuat.', $works->items(), [
            'current_page' => $works->currentPage(),
            'per_page'     => $works->perPage(),
            'total'        => $works->total(),
            'last_page'    => $works->lastPage(),
        ]);
    }

    /**
     * GET /api/v1/works/{id}
     * Menampilkan detail satu karya.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with([
            'festival',
            'submitter',
            'pesertas',
            'anggotaTims',
            'files',
            'versis.updater:id,name',
        ])->find($id);

        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        // Ownership check: Hanya admin, panitia, atau pemilik/anggota tim yang berhak melihat detail karya non-publik
        if (! $this->canViewKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(true, 'Detail karya berhasil dimuat.', $karya);
    }

    /**
     * POST /api/v1/works
     * Mendaftarkan draft karya baru oleh peserta.
     */
    public function store(Request $request): JsonResponse
    {
        $peserta = $this->getCurrentPeserta($request);
        if (! $peserta) {
            return $this->jsonResponse(false, 'Anda harus melengkapi profil peserta sebelum mendaftarkan karya lomba.', null, null, 403);
        }

        $validated = $request->validate([
            'festival_id'           => ['nullable', Rule::exists('festival', 'id')->where('aktif', true)],
            'judul'                 => 'required|string|max:200',
            'deskripsi'             => 'required|string',
            'masalah'               => 'nullable|string',
            'pengguna_sasaran'      => 'nullable|string|max:255',
            'solusi'                => 'nullable|string',
            'fitur_utama'           => 'nullable|string',
            'kategori'              => 'required|string|max:50',
            'teknologi'             => 'required|string|max:255',
            'tahap_kesiapan'        => 'nullable|string|max:100',
            'hasil_uji'             => 'nullable|string',
            'keterbatasan'          => 'nullable|string',
            'kebutuhan_kolaborasi'  => 'nullable|string',
            'url_demo'              => 'nullable|url|max:255',
            'lisensi'               => 'nullable|string|max:50',
            'persetujuan_publikasi' => 'nullable|boolean',
            'anggota_tim'           => 'nullable|array',
            'anggota_tim.*.nama_lengkap' => 'required|string|max:100',
            'anggota_tim.*.peran'        => 'nullable|string|max:50',
            'anggota_tim.*.email'        => 'nullable|email|max:100',
            'anggota_tim.*.no_telepon'   => 'nullable|string|max:20',
            'anggota_tim.*.institusi'    => 'nullable|string|max:150',
        ]);

        // Default ke festival yang aktif jika tidak disertakan
        $festivalId = $validated['festival_id'] ?? Festival::aktif()->value('id');
        if (! $festivalId) {
            return $this->jsonResponse(false, 'Tidak ada festival yang sedang aktif untuk pendaftaran karya.', null, null, 422);
        }

        $karya = DB::transaction(function () use ($validated, $festivalId, $peserta, $request) {
            // Batas maksimal 2 karya aktif per kampus/institusi pada edisi festival (spek web.txt §1, §4, §6)
            $this->karyaService->assertInstitutionQuotaAvailable((int) $festivalId, $peserta);

            $karya = Karya::create([
                'festival_id'           => $festivalId,
                'peserta_id'            => $peserta->id,
                'judul'                 => $validated['judul'],
                'deskripsi'             => $validated['deskripsi'],
                'masalah'               => $validated['masalah'] ?? null,
                'pengguna_sasaran'      => $validated['pengguna_sasaran'] ?? null,
                'solusi'                => $validated['solusi'] ?? null,
                'fitur_utama'           => $validated['fitur_utama'] ?? null,
                'kategori'              => $validated['kategori'],
                'teknologi'             => $validated['teknologi'],
                'tahap_kesiapan'        => $validated['tahap_kesiapan'] ?? null,
                'hasil_uji'             => $validated['hasil_uji'] ?? null,
                'keterbatasan'          => $validated['keterbatasan'] ?? null,
                'kebutuhan_kolaborasi'  => $validated['kebutuhan_kolaborasi'] ?? null,
                'url_demo'              => $validated['url_demo'] ?? null,
                'lisensi'               => $validated['lisensi'] ?? null,
                'persetujuan_publikasi' => $validated['persetujuan_publikasi'] ?? false,
                'status'                => 'draft',
            ]);

            $this->karyaService->recordRevision($karya, $request->user()?->id, null, 'draft', 'Draft karya awal dibuat.');

            // Daftarkan ketua tim di karya_peserta
            $karya->pesertas()->attach($peserta->id, [
                'peran'      => 'Ketua Tim',
                'is_ketua'   => true,
                'urutan'     => 1,
                'created_at' => now(),
            ]);

            // Jika ada anggota tim tambahan
            if (! empty($validated['anggota_tim'])) {
                $urutan = 2;
                foreach ($validated['anggota_tim'] as $anggota) {
                    $karya->anggotaTims()->create([
                        'nama_lengkap'    => $anggota['nama_lengkap'],
                        'peran'           => $anggota['peran'] ?? 'Anggota',
                        'is_ketua'        => false,
                        'email'           => $anggota['email'] ?? null,
                        'no_telepon'      => $anggota['no_telepon'] ?? null,
                        'institusi'       => $anggota['institusi'] ?? $peserta->institusi,
                        'jenis_peserta'   => $peserta->jenis_peserta,
                        'urutan'          => $urutan++,
                    ]);
                }
            }

            return $karya;
        });

        $karya->load(['festival', 'submitter', 'pesertas', 'anggotaTims']);

        return $this->jsonResponse(true, 'Draft karya berhasil dibuat.', $karya, null, 201);
    }

    /**
     * PUT/PATCH /api/v1/works/{id}
     * Memperbarui data karya (hanya bisa jika masih draft atau perlu_revisi).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $karya = Karya::find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        $user = $request->user();

        // Cek izin (ketua tim, PIC kampus pemilik institusi, atau admin)
        if (! $this->canManageKarya($request, $karya, allowAdmin: $user->hasRole('super-admin') || $user->hasRole('admin'))) {
            return $this->jsonResponse(false, 'Anda tidak memiliki hak untuk mengubah karya ini.', null, null, 403);
        }

        if (! in_array($karya->status, ['draft', 'perlu_revisi']) && ! $user->hasRole('super-admin')) {
            return $this->jsonResponse(false, 'Karya yang sudah diajukan tidak dapat diubah.', null, null, 422);
        }

        $validated = $request->validate([
            'judul'                 => 'sometimes|required|string|max:200',
            'deskripsi'             => 'sometimes|required|string',
            'masalah'               => 'nullable|string',
            'pengguna_sasaran'      => 'nullable|string|max:255',
            'solusi'                => 'nullable|string',
            'fitur_utama'           => 'nullable|string',
            'kategori'              => 'sometimes|required|string|max:50',
            'teknologi'             => 'sometimes|required|string|max:255',
            'tahap_kesiapan'        => 'nullable|string|max:100',
            'hasil_uji'             => 'nullable|string',
            'keterbatasan'          => 'nullable|string',
            'kebutuhan_kolaborasi'  => 'nullable|string',
            'url_demo'              => 'nullable|url|max:255',
            'lisensi'               => 'nullable|string|max:50',
            'persetujuan_publikasi' => 'nullable|boolean',
        ]);

        $karya->update($validated);

        if ($karya->status === 'perlu_revisi') {
            $this->karyaService->recordRevision($karya, $user->id, 'perlu_revisi', 'perlu_revisi', 'Materi karya diperbarui setelah catatan revisi.');
        }

        return $this->jsonResponse(true, 'Data karya berhasil diperbarui.', $karya);
    }

    /**
     * POST /api/v1/works/{id}/submit
     * Finalisasi pengajuan karya dari status draft menjadi diajukan.
     */
    public function submit(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with(['files', 'submitter'])->find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        if (! $this->canManageKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Hanya ketua tim atau PIC kampus yang dapat mengajukan karya secara final.', null, null, 403);
        }

        if ($karya->status !== 'draft' && $karya->status !== 'perlu_revisi') {
            return $this->jsonResponse(false, 'Karya ini sudah diajukan sebelumnya.', null, null, 422);
        }

        $statusLama = $karya->status;

        DB::transaction(function () use ($karya, $statusLama, $request): void {
            $karya->update([
                'status' => 'diajukan',
            ]);

            $this->karyaService->recordRevision(
                $karya,
                $request->user()->id,
                $statusLama,
                'diajukan',
                $statusLama === 'perlu_revisi'
                    ? 'Karya diajukan ulang setelah perbaikan revisi.'
                    : 'Karya diajukan final untuk kurasi.'
            );
        });

        return $this->jsonResponse(true, 'Karya berhasil diajukan untuk proses kurasi.', $karya->fresh('versis'));
    }

    /**
     * POST /api/v1/works/{id}/review
     * Putusan kurasi karya oleh kurator/panitia (dalam_pemeriksaan, perlu_revisi, lolos, tidak_lolos).
     */
    public function review(Request $request, int $id): JsonResponse
    {
        if (! $this->isAdminOrPanitia($request)) {
            return $this->jsonResponse(false, 'Akses ditolak. Hanya kurator atau panitia yang dapat meninjau karya.', null, null, 403);
        }

        $karya = Karya::find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        if ($karya->status === 'draft') {
            return $this->jsonResponse(false, 'Karya masih berstatus draft dan belum diajukan peserta.', null, null, 422);
        }

        $validated = $request->validate([
            'status'  => ['required', 'string', Rule::in(['dalam_pemeriksaan', 'perlu_revisi', 'lolos', 'tidak_lolos'])],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $statusLama = $karya->status;

        DB::transaction(function () use ($karya, $validated, $statusLama, $request): void {
            $karya->update([
                'status'         => $validated['status'],
                'catatan_kurasi' => $validated['catatan'] ?? $karya->catatan_kurasi,
            ]);

            $this->karyaService->recordRevision(
                $karya,
                $request->user()->id,
                $statusLama,
                $validated['status'],
                $validated['catatan'] ?? null
            );
        });

        $this->karyaService->notifyCurationStatus(
            $karya->fresh('submitter'),
            $validated['status'],
            $validated['catatan'] ?? null
        );

        return $this->jsonResponse(true, 'Status kurasi karya berhasil diperbarui.', $karya->fresh(['festival', 'submitter', 'versis']), [
            'catatan'     => $validated['catatan'] ?? null,
            'reviewed_by' => $request->user()->id,
        ]);
    }

    /**
     * DELETE /api/v1/works/{id}
     * Menghapus draft karya oleh pemilik, PIC kampus, atau super-admin agar kuota kampus terbebas.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with(['files', 'submitter'])->find($id);
        if (! $karya || ! $this->canViewKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        $user = $request->user();
        if (! $this->canManageKarya($request, $karya, allowAdmin: $user->hasRole('super-admin') || $user->hasRole('ketua-pelaksana'))) {
            return $this->jsonResponse(false, 'Anda tidak berwenang menghapus karya ini.', null, null, 403);
        }

        if ($karya->status !== 'draft' && ! $user->hasRole('super-admin')) {
            return $this->jsonResponse(false, 'Hanya karya berstatus draft yang dapat dihapus.', null, null, 422);
        }

        $filePaths = $karya->files->pluck('path')->filter()->values()->all();

        DB::transaction(function () use ($karya): void {
            $karya->pesertas()->detach();
            $karya->delete();
        });

        foreach ($filePaths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return $this->jsonResponse(true, 'Draft karya berhasil dihapus.');
    }

    /**
     * POST /api/v1/works/{id}/files
     * Mengunggah berkas lampiran karya (proposal PDF, gambar thumbnail, demo video).
     */
    public function uploadFile(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with('submitter')->find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        $peserta = $this->getCurrentPeserta($request);
        if (! $this->canManageKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Anda tidak berwenang mengunggah berkas untuk karya ini.', null, null, 403);
        }

        if (! in_array($karya->status, ['draft', 'perlu_revisi'], true) && ! $request->user()->hasRole('super-admin')) {
            return $this->jsonResponse(false, 'Berkas karya hanya dapat diunggah saat berstatus draft atau perlu revisi.', null, null, 422);
        }

        $request->validate([
            'file'        => [
                'required',
                'file',
                'max:25600', // maks 25 MB
                'mimes:pdf,jpg,jpeg,png,gif,mp4,mov,zip,rar,doc,docx,ppt,pptx',
            ],
            'jenis'       => 'required|in:utama,thumbnail,galeri,dokumen,video,lainnya',
            'keterangan'  => 'nullable|string|max:255',
            'is_publik'   => 'nullable|boolean',
        ]);

        $uploadedFile = $request->file('file');
        $originalName = $uploadedFile->getClientOriginalName();
        $mimeType = $uploadedFile->getClientMimeType();
        $size = $uploadedFile->getSize();
        $checksum = hash_file('sha256', $uploadedFile->getRealPath());

        // Simpan file ke storage publik
        $path = $uploadedFile->store("karya_files/{$id}", 'public');

        $karyaFile = KaryaFile::create([
            'karya_id'      => $id,
            'jenis'         => $request->input('jenis'),
            'nama_asli'     => $originalName,
            'path'          => $path,
            'mime_type'     => $mimeType,
            'ukuran_byte'   => $size,
            'keterangan'    => $request->input('keterangan'),
            'is_publik'     => $request->boolean('is_publik', true),
            'checksum'      => $checksum,
            'diunggah_oleh' => $peserta->id,
        ]);

        // Jika jenisnya 'utama', perbarui juga di kolom file_utama karya
        if ($request->input('jenis') === 'utama') {
            $karya->update(['file_utama' => $path]);
        } elseif ($request->input('jenis') === 'thumbnail') {
            $karya->update(['thumbnail' => $path]);
        }

        return $this->jsonResponse(true, 'Berkas karya berhasil diunggah.', $karyaFile, null, 201);
    }

    /**
     * GET /api/v1/works/{id}/files
     * Mengambil seluruh berkas yang dilampirkan pada karya.
     */
    public function getFiles(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with('files')->find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        // Ownership check
        if (! $this->canViewKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(true, 'Daftar berkas karya berhasil dimuat.', $karya->files);
    }

    /**
     * DELETE /api/v1/works/{id}/files/{fileId}
     * Menghapus berkas lampiran karya oleh ketua tim atau admin.
     */
    public function deleteFile(Request $request, int $id, int $fileId): JsonResponse
    {
        $karya = Karya::with('submitter')->find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        $user = $request->user();
        if (! $this->canManageKarya($request, $karya, allowAdmin: true)) {
            return $this->jsonResponse(false, 'Anda tidak berwenang menghapus berkas karya ini.', null, null, 403);
        }

        if (! in_array($karya->status, ['draft', 'perlu_revisi']) && ! $user->hasRole('super-admin')) {
            return $this->jsonResponse(false, 'Berkas karya yang sedang atau sudah dikurasi tidak dapat dihapus.', null, null, 422);
        }

        $file = KaryaFile::where('karya_id', $id)->find($fileId);
        if (! $file) {
            return $this->jsonResponse(false, 'Berkas karya tidak ditemukan.', null, null, 404);
        }

        $filePath = $file->path;

        DB::transaction(function () use ($karya, $file, $filePath): void {
            if ($karya->file_utama === $filePath) {
                $karya->update(['file_utama' => null]);
            }
            if ($karya->thumbnail === $filePath) {
                $karya->update(['thumbnail' => null]);
            }

            $file->delete();
        });

        if ($filePath && Storage::disk('public')->exists($filePath)) {
            Storage::disk('public')->delete($filePath);
        }

        return $this->jsonResponse(true, 'Berkas karya berhasil dihapus.');
    }

    /**
     * GET /api/v1/works/{id}/team-members
     * Mengambil seluruh anggota tim pada karya (peserta terdaftar dan anggota offline).
     */
    public function getTeamMembers(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with([
            'pesertas:id,nama_lengkap,email,institusi,jenis_peserta',
            'anggotaTims',
        ])->find($id);

        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        if (! $this->canViewKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        return $this->jsonResponse(true, 'Daftar anggota tim berhasil dimuat.', [
            'peserta_terdaftar' => $karya->pesertas,
            'anggota_tim'       => $karya->anggotaTims,
        ]);
    }

    /**
     * POST /api/v1/works/{id}/team-members
     * Menambahkan anggota tim pada karya.
     */
    public function addTeamMember(Request $request, int $id): JsonResponse
    {
        $karya = Karya::with('submitter')->find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        if (! $this->canManageKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Hanya ketua tim atau PIC kampus yang dapat menambahkan anggota.', null, null, 403);
        }

        if (! in_array($karya->status, ['draft', 'perlu_revisi'], true) && ! $request->user()->hasRole('super-admin')) {
            return $this->jsonResponse(false, 'Anggota tim hanya dapat ditambahkan saat karya berstatus draft atau perlu revisi.', null, null, 422);
        }

        $validated = $request->validate([
            'nama_lengkap'    => 'required|string|max:100',
            'peran'           => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:100',
            'no_telepon'      => 'nullable|string|max:20',
            'institusi'       => 'nullable|string|max:150',
            'jenis_peserta'   => ['nullable', 'string', Rule::in(['mahasiswa', 'siswa', 'siswa_smk', 'umum', 'pic'])],
            'nomor_identitas' => 'nullable|string|max:30',
        ]);

        $nextUrutan = ($karya->anggotaTims()->max('urutan') ?? 1) + 1;

        $anggota = $karya->anggotaTims()->create(array_merge($validated, [
            'is_ketua' => false,
            'urutan'   => $nextUrutan,
        ]));

        return $this->jsonResponse(true, 'Anggota tim berhasil ditambahkan.', $anggota, null, 201);
    }

    /**
     * DELETE /api/v1/works/{id}/team-members/{memberId}
     * Menghapus anggota tim.
     */
    public function removeTeamMember(Request $request, int $id, int $memberId): JsonResponse
    {
        $karya = Karya::with('submitter')->find($id);
        if (! $karya) {
            return $this->jsonResponse(false, 'Karya tidak ditemukan.', null, null, 404);
        }

        if (! $this->canManageKarya($request, $karya)) {
            return $this->jsonResponse(false, 'Hanya ketua tim atau PIC kampus yang dapat menghapus anggota.', null, null, 403);
        }

        if (! in_array($karya->status, ['draft', 'perlu_revisi'], true) && ! $request->user()->hasRole('super-admin')) {
            return $this->jsonResponse(false, 'Anggota tim hanya dapat dihapus saat karya berstatus draft atau perlu revisi.', null, null, 422);
        }

        $member = AnggotaTim::where('karya_id', $id)->find($memberId);
        if (! $member) {
            return $this->jsonResponse(false, 'Anggota tim tidak ditemukan.', null, null, 404);
        }

        $member->delete();

        return $this->jsonResponse(true, 'Anggota tim berhasil dihapus.', null);
    }
}
