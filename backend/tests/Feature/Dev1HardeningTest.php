<?php

namespace Tests\Feature;

use App\Filament\Resources\Karyas\Pages\EditKarya;
use App\Filament\Resources\Karyas\Pages\ListKaryas;
use App\Filament\Resources\PublikasiKaryas\Pages\EditPublikasiKarya;
use App\Filament\Resources\PublikasiKaryas\Pages\ListPublikasiKaryas;
use App\Mail\CurationStatusMail;
use App\Mail\OtpMail;
use App\Models\DivisiPanitia;
use App\Models\Festival;
use App\Models\Karya;
use App\Models\KaryaFile;
use App\Models\OtpCode;
use App\Models\Panitia;
use App\Models\PanitiaFestival;
use App\Models\PanitiaTugas;
use App\Models\Peserta;
use App\Models\PublikasiKarya;
use App\Models\User;
use App\Services\PublikasiService;
use Database\Seeders\FestivalSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class Dev1HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(FestivalSeeder::class);
        Storage::fake('public');
    }

    public function test_br09_locks_file_uploads_and_team_mutations_after_submission_and_reopens_on_revision(): void
    {
        $festival = Festival::aktif()->firstOrFail();

        $user = User::factory()->create(['account_status' => 'active']);
        $peserta = Peserta::create([
            'user_id'       => $user->id,
            'nama_lengkap'  => $user->name,
            'email'         => $user->email,
            'institusi'     => 'Institut Teknologi Bandung',
            'jenis_peserta' => 'mahasiswa',
        ]);

        $karya = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Sistem Sensor Pintar',
            'deskripsi'   => 'Deskripsi karya.',
            'kategori'    => 'IoT, Robotics & Embedded Systems',
            'teknologi'   => 'ESP32, Laravel',
            'status'      => 'draft',
        ]);

        $member = $karya->anggotaTims()->create([
            'nama_lengkap' => 'Anggota Satu',
            'peran'        => 'Backend',
            'is_ketua'     => false,
            'urutan'       => 2,
        ]);

        // Submit karya -> terkunci (BR-09)
        Sanctum::actingAs($user);
        $this->postJson("/api/v1/works/{$karya->id}/submit")->assertOk();

        $pdf = UploadedFile::fake()->create('revisi-illegal.pdf', 100, 'application/pdf');
        $this->postJson("/api/v1/works/{$karya->id}/files", [
            'file'  => $pdf,
            'jenis' => 'utama',
        ])->assertStatus(422);

        $this->postJson("/api/v1/works/{$karya->id}/team-members", [
            'nama_lengkap'  => 'Anggota Illegal',
            'jenis_peserta' => 'siswa_smk',
        ])->assertStatus(422);

        $this->deleteJson("/api/v1/works/{$karya->id}/team-members/{$member->id}")
            ->assertStatus(422);

        // Portal web upload juga menolak saat terkunci
        $this->actingAs($user)->post("/karya/{$karya->id}/upload", [
            'file'  => UploadedFile::fake()->create('web-locked.pdf', 100, 'application/pdf'),
            'jenis' => 'dokumen',
        ])->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->assertEquals(0, KaryaFile::where('karya_id', $karya->id)->count());

        // Kurator membuka revisi -> upload & tambah anggota (termasuk siswa_smk) diizinkan kembali
        $karya->update(['status' => 'perlu_revisi']);

        Sanctum::actingAs($user);
        $this->postJson("/api/v1/works/{$karya->id}/files", [
            'file'  => UploadedFile::fake()->create('revisi-sah.pdf', 120, 'application/pdf'),
            'jenis' => 'utama',
        ])->assertCreated();

        $this->postJson("/api/v1/works/{$karya->id}/team-members", [
            'nama_lengkap'  => 'Anggota SMK Sah',
            'peran'         => 'UI Designer',
            'jenis_peserta' => 'siswa_smk',
        ])->assertCreated()
            ->assertJsonPath('data.jenis_peserta', 'siswa_smk');
    }

    public function test_api_participant_profile_update_enforces_institution_two_works_quota(): void
    {
        $festival = Festival::aktif()->firstOrFail();

        // Kampus A sudah memiliki 2 karya aktif
        $userA = User::factory()->create(['account_status' => 'active']);
        $pesertaA = Peserta::create([
            'user_id'       => $userA->id,
            'nama_lengkap'  => $userA->name,
            'email'         => $userA->email,
            'institusi'     => 'Institut Teknologi Nasional Bandung',
            'jenis_peserta' => 'mahasiswa',
        ]);
        Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $pesertaA->id,
            'judul'       => 'Karya Kampus A 1',
            'deskripsi'   => 'Deskripsi 1',
            'kategori'    => 'Web',
            'teknologi'   => 'Laravel',
            'status'      => 'draft',
        ]);
        Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $pesertaA->id,
            'judul'       => 'Karya Kampus A 2',
            'deskripsi'   => 'Deskripsi 2',
            'kategori'    => 'Web',
            'teknologi'   => 'Next.js',
            'status'      => 'diajukan',
        ]);

        // Peserta Kampus B memiliki 1 karya aktif lalu mencoba pindah institusi ke Kampus A via API
        $userB = User::factory()->create(['account_status' => 'active']);
        $pesertaB = Peserta::create([
            'user_id'       => $userB->id,
            'nama_lengkap'  => $userB->name,
            'email'         => $userB->email,
            'institusi'     => 'Universitas Padjadjaran',
            'jenis_peserta' => 'mahasiswa',
        ]);
        Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $pesertaB->id,
            'judul'       => 'Karya Kampus B 1',
            'deskripsi'   => 'Deskripsi B',
            'kategori'    => 'AI',
            'teknologi'   => 'Python',
            'status'      => 'draft',
        ]);

        Sanctum::actingAs($userB);
        $this->putJson("/api/v1/participants/{$pesertaB->id}", [
            'institusi' => 'Institut Teknologi Nasional Bandung',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['institusi']);

        $this->assertEquals('Universitas Padjadjaran', $pesertaB->fresh()->institusi);
    }

    public function test_publication_api_hardening_prevents_self_promotion_cross_file_non_passing_and_allows_pic_kampus(): void
    {
        $festival = Festival::aktif()->firstOrFail();

        $student = User::factory()->create(['account_status' => 'active']);
        $student->assignRole('tim-mahasiswa');
        $studentPeserta = Peserta::create([
            'user_id'       => $student->id,
            'nama_lengkap'  => $student->name,
            'email'         => $student->email,
            'institusi'     => 'Politeknik Negeri Bandung',
            'jenis_peserta' => 'mahasiswa',
        ]);

        $picKampus = User::factory()->create([
            'account_type'   => 'pic',
            'account_status' => 'active',
            'pic_category'   => 'pic-kampus',
        ]);
        $picKampus->assignRole('pic-kampus');
        Peserta::create([
            'user_id'       => $picKampus->id,
            'nama_lengkap'  => $picKampus->name,
            'email'         => $picKampus->email,
            'institusi'     => 'Politeknik Negeri Bandung',
            'jenis_peserta' => 'pic',
        ]);

        $otherUser = User::factory()->create(['account_status' => 'active']);
        $otherPeserta = Peserta::create([
            'user_id'       => $otherUser->id,
            'nama_lengkap'  => $otherUser->name,
            'email'         => $otherUser->email,
            'institusi'     => 'Universitas Lain',
            'jenis_peserta' => 'mahasiswa',
        ]);

        $draftKarya = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $studentPeserta->id,
            'judul'       => 'Karya Belum Lolos',
            'deskripsi'   => 'Masih draft.',
            'kategori'    => 'Web',
            'teknologi'   => 'Laravel',
            'status'      => 'draft',
        ]);

        $passedKarya = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $studentPeserta->id,
            'judul'       => 'Karya Lolos Polban',
            'deskripsi'   => 'Lolos kurasi.',
            'kategori'    => 'IoT',
            'teknologi'   => 'ESP32',
            'status'      => 'lolos',
        ]);

        $otherKarya = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $otherPeserta->id,
            'judul'       => 'Karya Orang Lain',
            'deskripsi'   => 'Milik kampus lain.',
            'kategori'    => 'AI',
            'teknologi'   => 'Python',
            'status'      => 'lolos',
        ]);
        $otherFile = KaryaFile::create([
            'karya_id'      => $otherKarya->id,
            'jenis'         => 'thumbnail',
            'nama_asli'     => 'milik-orang.png',
            'path'          => 'karya_files/milik-orang.png',
            'diunggah_oleh' => $otherPeserta->id,
        ]);

        // 1. Karya belum lolos ditolak masuk publikasi
        Sanctum::actingAs($student);
        $this->postJson('/api/v1/work-publications', [
            'karya_id' => $draftKarya->id,
        ])->assertStatus(422);

        // 2. thumbnail_file_id milik karya lain ditolak
        $this->postJson('/api/v1/work-publications', [
            'karya_id'          => $passedKarya->id,
            'thumbnail_file_id' => $otherFile->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail_file_id']);

        // 3. Peserta tidak bisa mengangkat karyanya sendiri menjadi is_unggulan/urutan_tampil
        $createRes = $this->postJson('/api/v1/work-publications', [
            'karya_id'      => $passedKarya->id,
            'kanal'         => 'galeri_online',
            'judul_publik'  => 'Judul Awal Galeri',
            'is_unggulan'   => true,
            'urutan_tampil' => 1,
        ])->assertCreated()
            ->assertJsonPath('data.is_unggulan', false)
            ->assertJsonPath('data.urutan_tampil', 0);

        $pubId = $createRes->json('data.id');

        // 4. Update publikasi non-website tetap memperbarui record kanal yang sama (tidak menggandakan)
        $this->putJson("/api/v1/work-publications/{$pubId}", [
            'judul_publik' => 'Judul Galeri Diperbarui',
            'is_unggulan'  => true,
        ])->assertOk()
            ->assertJsonPath('data.id', $pubId)
            ->assertJsonPath('data.kanal', 'galeri_online')
            ->assertJsonPath('data.is_unggulan', false);

        $this->assertEquals(1, PublikasiKarya::where('karya_id', $passedKarya->id)->count());

        // 5. Anti-IDOR 404 bagi non-pemilik
        Sanctum::actingAs($otherUser);
        $this->getJson("/api/v1/work-publications/{$pubId}")->assertNotFound();
        $this->getJson("/api/v1/work-publications/{$pubId}/logs")->assertNotFound();

        // 6. PIC Kampus dari kampus yang sama dapat melihat dan mengajukan publikasi mahasiswa kampusnya
        Sanctum::actingAs($picKampus);
        $this->getJson('/api/v1/work-publications')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/work-publications/{$pubId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'menunggu_persetujuan');
    }

    public function test_committee_assignment_and_task_updates_enforce_cross_festival_and_quota_validation(): void
    {
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->assignRole('super-admin');

        $festival1 = Festival::aktif()->firstOrFail();
        $festival2 = Festival::create([
            'nama'            => 'FUTURiSE 2027',
            'slug'            => 'futurise-2027',
            'edisi'           => 'Edisi 2',
            'tahun'           => 2027,
            'tanggal_mulai'   => '2027-11-01',
            'tanggal_selesai' => '2027-11-03',
            'aktif'           => false,
        ]);

        $divF1Full = DivisiPanitia::create([
            'festival_id'   => $festival1->id,
            'nama'          => 'Divisi Penuh',
            'kuota_anggota' => 1,
        ]);
        $divF2 = DivisiPanitia::create([
            'festival_id'   => $festival2->id,
            'nama'          => 'Divisi Festival Lain',
            'kuota_anggota' => 5,
        ]);

        $panitia1 = Panitia::create([
            'nama_lengkap' => 'Panitia Satu',
            'email'        => 'panitia1@futurise.id',
            'jenis'        => 'internal',
            'aktif'        => true,
        ]);
        $panitia2 = Panitia::create([
            'nama_lengkap' => 'Panitia Dua',
            'email'        => 'panitia2@futurise.id',
            'jenis'        => 'internal',
            'aktif'        => true,
        ]);

        PanitiaFestival::create([
            'festival_id' => $festival1->id,
            'panitia_id'  => $panitia1->id,
            'divisi_id'   => $divF1Full->id,
            'jabatan'     => 'koordinator',
            'status'      => 'aktif',
        ]);
        $assignment2 = PanitiaFestival::create([
            'festival_id' => $festival1->id,
            'panitia_id'  => $panitia2->id,
            'jabatan'     => 'anggota',
            'status'      => 'aktif',
        ]);

        Sanctum::actingAs($admin);

        // Divisi dari festival berbeda ditolak
        $this->putJson("/api/v1/committee-assignments/{$assignment2->id}", [
            'divisi_id' => $divF2->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['divisi_id']);

        // Self-reference atasan_id ditolak
        $this->putJson("/api/v1/committee-assignments/{$assignment2->id}", [
            'atasan_id' => $assignment2->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['atasan_id']);

        // Divisi yang kuotanya penuh (1/1) ditolak saat updateAssignment
        $this->putJson("/api/v1/committee-assignments/{$assignment2->id}", [
            'divisi_id' => $divF1Full->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['divisi_id']);

        // Update tugas panitia menolak jam_selesai <= jam_mulai dan lokasi dari festival lain
        $lokasiF2Id = DB::table('lokasi')->insertGetId([
            'festival_id' => $festival2->id,
            'nama'        => 'Aula Festival 2',
            'tipe'        => 'ruang',
            'aktif'       => true,
        ]);

        $task = PanitiaTugas::create([
            'panitia_festival_id' => $assignment2->id,
            'judul'               => 'Shift Pagi',
            'tanggal'             => '2026-11-20',
            'jam_mulai'           => '08:00',
            'jam_selesai'         => '11:00',
            'status'              => 'terjadwal',
        ]);

        $this->putJson("/api/v1/committee-tasks/{$task->id}", [
            'jam_mulai'   => '14:00',
            'jam_selesai' => '12:00',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['jam_selesai']);

        $this->putJson("/api/v1/committee-tasks/{$task->id}", [
            'lokasi_id' => $lokasiF2Id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['lokasi_id']);
    }

    public function test_self_service_pic_registration_via_web_and_api_with_otp_verification(): void
    {
        Mail::fake();

        // 1. Halaman /register menampilkan opsi PIC
        $this->get('/register')
            ->assertOk()
            ->assertSee('PIC Institusi / Mitra')
            ->assertSee('PIC Kampus / Perguruan Tinggi');

        // 2. Registrasi PIC via Web Fortify -> status pending_approval, role pic-kampus, kirim OTP
        $webReg = $this->post('/register', [
            'name'                  => 'Koordinator Unpad',
            'email'                 => 'pic.unpad@futurise.test',
            'phone'                 => '081234567899',
            'account_type'          => 'pic',
            'pic_category'          => 'pic-kampus',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $webReg->assertRedirect(route('otp.show'));

        $webPic = User::where('email', 'pic.unpad@futurise.test')->firstOrFail();
        $this->assertEquals('pic', $webPic->account_type);
        $this->assertEquals('pending_approval', $webPic->account_status);
        $this->assertEquals('pic-kampus', $webPic->pic_category);
        $this->assertTrue($webPic->hasRole('pic-kampus'));

        $webOtpCode = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$webOtpCode): bool {
            if ($mail->hasTo('pic.unpad@futurise.test')) {
                $webOtpCode = $mail->otp;

                return true;
            }

            return false;
        });
        $this->assertNotNull($webOtpCode);

        // Verifikasi OTP Web -> diarahkan ke /account/pending dengan status tetap pending_approval
        $this->actingAs($webPic)->post('/verify-otp', [
            'otp' => $webOtpCode,
        ])->assertRedirect(route('account.pending'));

        $webPic->refresh();
        $this->assertNotNull($webPic->email_verified_at);
        $this->assertEquals('pending_approval', $webPic->account_status);

        $this->actingAs($webPic)->get('/account/pending')
            ->assertOk()
            ->assertSee('PIC Kampus / Perguruan Tinggi');

        // 3. Registrasi PIC via REST API -> pending_approval, tanpa token, blokir login 403, verifikasi OTP via API
        $apiReg = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Mitra Industri Jabar',
            'email'                 => 'mitra.jabar@futurise.test',
            'phone'                 => '081299988877',
            'account_type'          => 'pic',
            'pic_category'          => 'pic-industri',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $apiReg->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.account_type', 'pic')
            ->assertJsonPath('data.user.account_status', 'pending_approval')
            ->assertJsonPath('data.user.pic_category', 'pic-industri')
            ->assertJsonPath('data.token', null);

        $apiPic = User::where('email', 'mitra.jabar@futurise.test')->firstOrFail();
        $this->assertTrue($apiPic->hasRole('pic-industri'));

        $apiOtpCode = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$apiOtpCode): bool {
            if ($mail->hasTo('mitra.jabar@futurise.test')) {
                $apiOtpCode = $mail->otp;

                return true;
            }

            return false;
        });
        $this->assertNotNull($apiOtpCode);

        // Login API ditolak 403 selama belum disetujui admin
        $this->postJson('/api/v1/auth/login', [
            'email'    => 'mitra.jabar@futurise.test',
            'password' => 'password123',
        ])->assertForbidden()
            ->assertJsonPath('data.account_status', 'pending_approval');

        // Verifikasi OTP melalui REST API berhasil namun tetap menunggu persetujuan admin
        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'mitra.jabar@futurise.test',
            'otp'   => $apiOtpCode,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.account_status', 'pending_approval');

        $this->assertNotNull($apiPic->fresh()->email_verified_at);

        // Setelah admin menyetujui (active), login API berhasil dan mengeluarkan token
        $apiPic->update(['account_status' => 'active']);
        $this->postJson('/api/v1/auth/login', [
            'email'    => 'mitra.jabar@futurise.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_division_read_endpoints_block_non_admin_users_to_protect_committee_privacy(): void
    {
        $festival = Festival::aktif()->firstOrFail();
        $divisi = DivisiPanitia::create([
            'festival_id' => $festival->id,
            'nama'        => 'Divisi Kesekretariatan',
        ]);
        $panitia = Panitia::create([
            'nama_lengkap'           => 'Panitia Rahasia',
            'email'                  => 'rahasia.panitia@futurise.id',
            'jenis'                  => 'internal',
            'kontak_darurat_nama'    => 'Keluarga Darurat',
            'kontak_darurat_telepon' => '081999000111',
            'aktif'                  => true,
        ]);
        PanitiaFestival::create([
            'festival_id' => $festival->id,
            'panitia_id'  => $panitia->id,
            'divisi_id'   => $divisi->id,
            'jabatan'     => 'koordinator',
            'status'      => 'aktif',
        ]);

        $regularUser = User::factory()->create(['account_status' => 'active']);
        $regularUser->assignRole('tim-mahasiswa');
        Sanctum::actingAs($regularUser);

        $this->getJson("/api/v1/festivals/{$festival->id}/divisions")->assertForbidden();
        $this->getJson("/api/v1/festivals/{$festival->id}/divisions/{$divisi->id}")
            ->assertForbidden()
            ->assertJsonMissing(['kontak_darurat_telepon' => '081999000111']);

        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->assignRole('super-admin');
        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/festivals/{$festival->id}/divisions")->assertOk();
        $this->getJson("/api/v1/festivals/{$festival->id}/divisions/{$divisi->id}")
            ->assertOk()
            ->assertJsonPath('data.nama', 'Divisi Kesekretariatan');
    }

    public function test_filament_edit_karya_and_table_actions_record_revision_history_and_send_curation_mail(): void
    {
        Mail::fake();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $festival = Festival::aktif()->firstOrFail();
        $curator = User::factory()->create(['account_status' => 'active']);
        $curator->assignRole('program-kurasi');

        $owner = User::factory()->create(['account_status' => 'active']);
        $peserta = Peserta::create([
            'user_id'       => $owner->id,
            'nama_lengkap'  => 'Ketua Karya Filament',
            'email'         => 'ketua.filament@futurise.test',
            'institusi'     => 'Institut Teknologi Bandung',
            'jenis_peserta' => 'mahasiswa',
        ]);

        $karyaTable = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya Uji Aksi Tabel',
            'deskripsi'   => 'Deskripsi karya aksi tabel.',
            'kategori'    => 'IoT',
            'teknologi'   => 'ESP32',
            'status'      => 'diajukan',
        ]);

        $karyaEdit = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya Uji Edit Form',
            'deskripsi'   => 'Deskripsi karya edit form.',
            'kategori'    => 'Web & Mobile App Innovation',
            'teknologi'   => 'Laravel',
            'status'      => 'diajukan',
        ]);

        $this->actingAs($curator);

        // 1. Aksi tabel Mulai Periksa -> dalam_pemeriksaan + Tidak Lolos -> tidak_lolos
        Livewire::test(ListKaryas::class)
            ->callTableAction('startReview', $karyaTable)
            ->assertHasNoTableActionErrors();

        $this->assertEquals('dalam_pemeriksaan', $karyaTable->fresh()->status);
        $this->assertDatabaseHas('karya_versi', [
            'karya_id'    => $karyaTable->id,
            'status_lama' => 'diajukan',
            'status_baru' => 'dalam_pemeriksaan',
        ]);

        Livewire::test(ListKaryas::class)
            ->callTableAction('rejectKurasi', $karyaTable, data: [
                'catatan' => 'Dokumen prototipe belum memenuhi kriteria minimal.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertEquals('tidak_lolos', $karyaTable->fresh()->status);
        $this->assertDatabaseHas('karya_versi', [
            'karya_id'    => $karyaTable->id,
            'status_lama' => 'dalam_pemeriksaan',
            'status_baru' => 'tidak_lolos',
            'catatan'     => 'Dokumen prototipe belum memenuhi kriteria minimal.',
        ]);

        // 2. Edit form Karya di Filament mencatat karya_versi & mengirim email kurasi
        Livewire::test(EditKarya::class, ['record' => $karyaEdit->getRouteKey()])
            ->fillForm([
                'status'         => 'perlu_revisi',
                'catatan_kurasi' => 'Tambahkan video demo fungsi utama.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('karya_versi', [
            'karya_id'    => $karyaEdit->id,
            'status_lama' => 'diajukan',
            'status_baru' => 'perlu_revisi',
            'catatan'     => 'Tambahkan video demo fungsi utama.',
        ]);

        Mail::assertSent(CurationStatusMail::class, function (CurationStatusMail $mail) use ($karyaTable): bool {
            return $mail->hasTo('ketua.filament@futurise.test')
                && $mail->karya->id === $karyaTable->id
                && $mail->statusBaru === 'tidak_lolos';
        });

        Mail::assertSent(CurationStatusMail::class, function (CurationStatusMail $mail) use ($karyaEdit): bool {
            return $mail->hasTo('ketua.filament@futurise.test')
                && $mail->karya->id === $karyaEdit->id
                && $mail->statusBaru === 'perlu_revisi';
        });
    }

    public function test_publikasi_service_and_filament_block_publishing_non_passing_karya_and_log_edit_status_changes(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $festival = Festival::aktif()->firstOrFail();
        $pubAdmin = User::factory()->create(['account_status' => 'active']);
        $pubAdmin->assignRole('publikasi');

        $owner = User::factory()->create(['account_status' => 'active']);
        $peserta = Peserta::create([
            'user_id'       => $owner->id,
            'nama_lengkap'  => $owner->name,
            'email'         => $owner->email,
            'institusi'     => 'Universitas Padjadjaran',
            'jenis_peserta' => 'mahasiswa',
        ]);

        $nonPassingKarya = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya Masih Draft',
            'deskripsi'   => 'Belum lolos kurasi.',
            'kategori'    => 'AI',
            'teknologi'   => 'Python',
            'status'      => 'draft',
        ]);

        $passingKarya = Karya::create([
            'festival_id' => $festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya Sudah Lolos',
            'deskripsi'   => 'Lolos kurasi.',
            'kategori'    => 'AI',
            'teknologi'   => 'Python',
            'status'      => 'lolos',
        ]);

        $draftPub = PublikasiKarya::create([
            'karya_id'     => $nonPassingKarya->id,
            'kanal'        => 'website',
            'slug'         => 'karya-masih-draft',
            'judul_publik' => 'Karya Masih Draft',
            'status'       => 'menunggu_persetujuan',
            'izin_peserta' => true,
        ]);

        $passedPub = PublikasiKarya::create([
            'karya_id'     => $passingKarya->id,
            'kanal'        => 'website',
            'slug'         => 'karya-sudah-lolos',
            'judul_publik' => 'Karya Sudah Lolos',
            'status'       => 'menunggu_persetujuan',
            'izin_peserta' => true,
        ]);

        // 1. PublikasiService menolak publish/approve untuk karya yang belum lolos
        $service = app(PublikasiService::class);
        try {
            $service->publish($draftPub, $pubAdmin);
            $this->fail('Seharusnya menolak publikasi karya non-lolos.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('karya_id', $e->errors());
        }

        // 2. Tabel Filament menyembunyikan aksi Setujui & Terbitkan untuk karya non-lolos dan menampilkannya untuk karya lolos
        $this->actingAs($pubAdmin);
        Livewire::test(ListPublikasiKaryas::class)
            ->assertTableActionHidden('approvePublish', $draftPub)
            ->assertTableActionVisible('approvePublish', $passedPub);

        // 3. Edit form PublikasiKarya mencatat publikasi_log saat status berubah
        Livewire::test(EditPublikasiKarya::class, ['record' => $passedPub->getRouteKey()])
            ->fillForm([
                'status' => 'terbit',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('publikasi_log', [
            'publikasi_id' => $passedPub->id,
            'status_lama'  => 'menunggu_persetujuan',
            'status_baru'  => 'terbit',
            'diubah_oleh'  => $pubAdmin->id,
        ]);
    }
}
