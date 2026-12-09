<?php

namespace Tests\Feature;

use App\Filament\Resources\Booths\BoothResource;
use App\Filament\Resources\Booths\Pages\CreateBooth;
use App\Filament\Resources\BoothZonas\BoothZonaResource;
use App\Filament\Resources\Festivals\FestivalResource;
use App\Filament\Resources\Jadwals\JadwalResource;
use App\Filament\Resources\Juris\JuriResource;
use App\Filament\Resources\KriteriaPenilaians\KriteriaPenilaianResource;
use App\Filament\Resources\Lokasis\LokasiResource;
use App\Filament\Resources\Lokasis\Pages\CreateLokasi;
use App\Filament\Resources\Mitras\MitraResource;
use App\Filament\Resources\PengunjungFestivals\PengunjungFestivalResource;
use App\Filament\Resources\Pengunjungs\PengunjungResource;
use App\Filament\Resources\Penilaians\Pages\CreatePenilaian;
use App\Filament\Resources\Penilaians\Pages\EditPenilaian;
use App\Filament\Resources\Penilaians\PenilaianResource;
use App\Filament\Resources\Sponsors\SponsorResource;
use App\Models\Booth;
use App\Models\BoothZona;
use App\Models\Festival;
use App\Models\Juri;
use App\Models\Karya;
use App\Models\KriteriaPenilaian;
use App\Models\Lokasi;
use App\Models\Penilaian;
use App\Models\Peserta;
use App\Models\User;
use Database\Seeders\FestivalSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class Dev2VisitorAndFilamentRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Festival $festival;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(FestivalSeeder::class);
        $this->festival = Festival::firstOrFail();
    }

    private function createUserWithRole(string $role, ?string $email = null): User
    {
        $user = User::factory()->create([
            'email'             => $email ?? ($role . '.' . uniqid() . '@futurise.test'),
            'account_status'    => 'active',
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createLolosWork(): Karya
    {
        $owner = $this->createUserWithRole('tim-mahasiswa');
        $peserta = Peserta::create([
            'user_id'       => $owner->id,
            'nama_lengkap'  => $owner->name,
            'email'         => $owner->email,
            'institusi'     => 'Telkom University',
            'jenis_peserta' => 'mahasiswa',
        ]);

        return Karya::create([
            'festival_id' => $this->festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya Expo ' . uniqid(),
            'deskripsi'   => 'Deskripsi karya untuk expo.',
            'kategori'    => 'Web & Mobile App Innovation',
            'teknologi'   => 'Next.js',
            'status'      => 'lolos',
        ]);
    }

    public function test_visitor_registration_qr_checkin_unique_stats_uat06_and_single_vote_uat07(): void
    {
        $regStaff = $this->createUserWithRole('registrasi-layanan');
        $moderator = $this->createUserWithRole('publikasi');

        $karya1 = $this->createLolosWork();
        $karya2 = $this->createLolosWork();

        // 1. Registrasi pengunjung 1 & 2 (publik)
        $reg1Res = $this->postJson('/api/v1/visitor-registrations', [
            'festival_id'   => $this->festival->id,
            'nama_lengkap'  => 'Dina Pengunjung',
            'email'         => 'dina.visitor@example.com',
            'jenis'         => 'mahasiswa',
            'tahun_lahir'   => 2003,
            'setuju_syarat' => true,
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $reg1Id = $reg1Res->json('data.id');
        $ticket1 = $reg1Res->json('data.kode_tiket');
        $this->assertStringStartsWith('FTR-', $ticket1);

        // Duplikat email pada festival sama ditolak 409
        $this->postJson('/api/v1/visitor-registrations', [
            'festival_id'   => $this->festival->id,
            'nama_lengkap'  => 'Dina Duplikat',
            'email'         => 'dina.visitor@example.com',
            'setuju_syarat' => true,
        ])->assertStatus(409);

        // Pengunjung 2 hanya daftar, belum check-in
        $this->postJson('/api/v1/visitor-registrations', [
            'festival_id'   => $this->festival->id,
            'nama_lengkap'  => 'Budi Belum Hadir',
            'email'         => 'budi.visitor@example.com',
            'jenis'         => 'umum',
            'setuju_syarat' => true,
        ])->assertCreated();

        // Vote sebelum check-in ditolak 422
        $this->postJson("/api/v1/works/{$karya1->id}/interactions", [
            'kode_tiket' => $ticket1,
            'jenis'      => 'vote',
        ])->assertStatus(422);

        // 2. Staff registrasi cek QR, lalu lakukan check-in (UAT 06)
        Sanctum::actingAs($regStaff);

        $this->getJson("/api/v1/visitor-registrations/{$reg1Id}/qr")
            ->assertOk()
            ->assertJsonPath('data.kode_tiket', $ticket1);

        $this->postJson('/api/v1/visits/check-in', [
            'kode_tiket' => $ticket1,
            'metode'     => 'qr',
        ])->assertCreated();

        // Scan ulang saat masih aktif -> 409, tidak menggandakan pengunjung unik
        $this->postJson('/api/v1/visits/check-in', [
            'kode_tiket' => $ticket1,
            'metode'     => 'qr',
        ])->assertStatus(409);

        // Check-out lalu check-in lagi -> total scan = 2, tapi pengunjung_unik_hadir TETAP 1!
        $this->postJson('/api/v1/visits/check-out', [
            'kode_tiket' => $ticket1,
        ])->assertOk();

        $this->postJson('/api/v1/visits/check-in', [
            'kode_tiket' => $ticket1,
            'metode'     => 'qr',
        ])->assertCreated();

        $this->getJson("/api/v1/festivals/{$this->festival->id}/visitor-statistics")
            ->assertOk()
            ->assertJsonPath('data.total_terdaftar', 2)
            ->assertJsonPath('data.pengunjung_unik_hadir', 1)
            ->assertJsonPath('data.total_scan_kunjungan', 2)
            ->assertJsonPath('data.sedang_di_lokasi', 1);

        // 3. Interaksi & Voting 1x per pengunjung per festival (BR-14 / UAT 07)
        $this->postJson("/api/v1/works/{$karya1->id}/interactions", [
            'kode_tiket' => $ticket1,
            'jenis'      => 'vote',
        ])->assertCreated();

        // Vote kedua di karya BERBEDA pada festival yang sama -> ditolak 409!
        $this->postJson("/api/v1/works/{$karya2->id}/interactions", [
            'kode_tiket' => $ticket1,
            'jenis'      => 'vote',
        ])->assertStatus(409);

        // Ulasan masuk status menunggu -> belum tampil publik sampai dimoderasi tampil
        $reviewId = $this->postJson("/api/v1/works/{$karya1->id}/interactions", [
            'kode_tiket' => $ticket1,
            'jenis'      => 'ulasan',
            'rating'     => 5,
            'komentar'   => 'Karya sangat bermanfaat!',
        ])->assertCreated()
            ->assertJsonPath('data.status_moderasi', 'menunggu')
            ->json('data.id');

        $beforeMod = $this->getJson("/api/v1/works/{$karya1->id}/interactions")->assertOk();
        $this->assertEquals(1, $beforeMod->json('data.counts.vote'));
        $this->assertCount(0, $beforeMod->json('data.ulasan'));

        Sanctum::actingAs($moderator);
        $this->patchJson("/api/v1/interactions/{$reviewId}/moderate", [
            'status_moderasi' => 'tampil',
        ])->assertOk();

        $afterMod = $this->getJson("/api/v1/works/{$karya1->id}/interactions")->assertOk();
        $this->assertCount(1, $afterMod->json('data.ulasan'));
        $this->assertEquals('Karya sangat bermanfaat!', $afterMod->json('data.ulasan.0.komentar'));
    }

    public function test_filament_dev2_resources_enforce_policies_and_render_cleanly(): void
    {
        $superAdmin = $this->createUserWithRole('super-admin');
        $kurator = $this->createUserWithRole('program-kurasi');
        $sponsorRole = $this->createUserWithRole('industri-sponsor');
        $venueRole = $this->createUserWithRole('venue-teknis');
        $regRole = $this->createUserWithRole('registrasi-layanan');

        $karya = $this->createLolosWork();
        $juri = Juri::create([
            'nama_lengkap' => 'Juri Panel',
            'email'        => 'juri.panel@futurise.test',
            'aktif'        => true,
        ]);
        $finalPenilaian = Penilaian::create([
            'karya_id'     => $karya->id,
            'juri_id'      => $juri->id,
            'tahap'        => 'seleksi',
            'total_skor'   => 88.50,
            'status'       => 'final',
            'dinilai_pada' => now(),
        ]);

        // Super Admin: dapat membuka seluruh 11 resource baru + Festival edit (dengan Sponsors & Mitras RelationManager)
        $this->actingAs($superAdmin);
        $this->get(JuriResource::getUrl('index'))->assertOk();
        $this->get(KriteriaPenilaianResource::getUrl('index'))->assertOk();
        $this->get(PenilaianResource::getUrl('index'))->assertOk();
        $this->get(LokasiResource::getUrl('index'))->assertOk();
        $this->get(JadwalResource::getUrl('index'))->assertOk();
        $this->get(SponsorResource::getUrl('index'))->assertOk();
        $this->get(MitraResource::getUrl('index'))->assertOk();
        $this->get(BoothZonaResource::getUrl('index'))->assertOk();
        $this->get(BoothResource::getUrl('index'))->assertOk();
        $this->get(PengunjungResource::getUrl('index'))->assertOk();
        $this->get(PengunjungFestivalResource::getUrl('index'))->assertOk();
        $this->get(FestivalResource::getUrl('edit', ['record' => $this->festival]))->assertOk();

        // Penilaian berstatus final terkunci bahkan bagi super-admin
        $this->assertFalse(PenilaianResource::canEdit($finalPenilaian));
        $this->assertFalse(PenilaianResource::canDelete($finalPenilaian));

        // Program & Kurasi: akses Juri/Penilaian/Jadwal/Lokasi, dilarang Sponsor/Pengunjung
        $this->actingAs($kurator);
        $this->assertTrue(JuriResource::canViewAny());
        $this->assertTrue(PenilaianResource::canViewAny());
        $this->assertTrue(JadwalResource::canCreate());
        $this->assertFalse(SponsorResource::canViewAny());
        $this->assertFalse(PengunjungResource::canViewAny());

        // Industri & Sponsor: kelola Sponsor & Mitra, dilarang Penilaian & Pengunjung
        $this->actingAs($sponsorRole);
        $this->assertTrue(SponsorResource::canCreate());
        $this->assertTrue(MitraResource::canCreate());
        $this->assertFalse(PenilaianResource::canViewAny());
        $this->assertFalse(PengunjungResource::canViewAny());

        // Venue & Teknis: kelola Lokasi/Booth/BoothZona, dilarang Penilaian & Pengunjung
        $this->actingAs($venueRole);
        $this->assertTrue(LokasiResource::canCreate());
        $this->assertTrue(BoothResource::canCreate());
        $this->assertTrue(BoothZonaResource::canCreate());
        $this->assertFalse(PenilaianResource::canViewAny());
        $this->assertFalse(PengunjungResource::canViewAny());

        // Registrasi & Layanan: kelola Pengunjung & PengunjungFestival, dilarang Sponsor & Booth
        $this->actingAs($regRole);
        $this->assertTrue(PengunjungResource::canCreate());
        $this->assertTrue(PengunjungFestivalResource::canCreate());
        $this->assertFalse(SponsorResource::canViewAny());
        $this->assertFalse(BoothResource::canViewAny());
        $this->get(PengunjungResource::getUrl('index'))->assertOk();
        $this->get(SponsorResource::getUrl('index'))->assertForbidden();
    }

    public function test_filament_forms_create_lokasi_booth_and_edit_penilaian_repeater_cleanly(): void
    {
        $superAdmin = $this->createUserWithRole('super-admin');
        $this->actingAs($superAdmin);

        // 1. CreateLokasi dengan ENUM tipe valid ('panggung')
        Livewire::test(CreateLokasi::class)
            ->fillForm([
                'festival_id' => $this->festival->id,
                'nama'        => 'Panggung Auditorium',
                'tipe'        => 'panggung',
                'gedung_area' => 'Gedung Serba Guna',
                'kapasitas'   => 250,
                'aktif'       => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lokasi = Lokasi::where('nama', 'Panggung Auditorium')->firstOrFail();

        // 2. CreateBooth dengan zona & lokasi ter-scope ke festival
        $zona = BoothZona::create([
            'festival_id' => $this->festival->id,
            'nama'        => 'Zona Utama',
            'lantai'      => 'GF',
            'urutan'      => 1,
        ]);

        Livewire::test(CreateBooth::class)
            ->fillForm([
                'festival_id' => $this->festival->id,
                'zona_id'     => $zona->id,
                'lokasi_id'   => $lokasi->id,
                'kode'        => 'B-101',
                'tipe'        => 'standar',
                'status'      => 'tersedia',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('booth', ['kode' => 'B-101', 'zona_id' => $zona->id]);

        // 3. CreatePenilaian & EditPenilaian dengan Repeater penilaian_detail (verifikasi surrogate PK id)
        $karya = $this->createLolosWork();
        $juri = Juri::create([
            'nama_lengkap' => 'Juri Filament',
            'email'        => 'juri.filament@futurise.test',
            'aktif'        => true,
        ]);
        $kriteria = KriteriaPenilaian::create([
            'festival_id' => $this->festival->id,
            'nama'        => 'Kualitas Teknis',
            'bobot'       => 100,
            'skor_min'    => 1,
            'skor_maks'   => 5,
            'urutan'      => 1,
        ]);

        Livewire::test(CreatePenilaian::class)
            ->fillForm([
                'karya_id' => $karya->id,
                'juri_id'  => $juri->id,
                'tahap'    => 'seleksi',
                'status'   => 'draft',
                'detail'   => [
                    [
                        'kriteria_id' => $kriteria->id,
                        'skor'        => 4,
                        'komentar'    => 'Baik',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $penilaian = Penilaian::with('detail')->where('karya_id', $karya->id)->firstOrFail();
        $this->assertEquals('80.00', $penilaian->total_skor);
        $this->assertNotNull($penilaian->detail->first()->id);

        // Edit penilaian draft menjadi final -> skor diperbarui jadi 100.00 dan sinkron ke karya.skor_akhir
        $detailId = $penilaian->detail->first()->id;
        Livewire::test(EditPenilaian::class, ['record' => $penilaian->getRouteKey()])
            ->fillForm([
                'status' => 'final',
                'detail' => [
                    "record-{$detailId}" => [
                        'kriteria_id' => $kriteria->id,
                        'skor'        => 5,
                        'komentar'    => 'Sangat baik',
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals('final', $penilaian->fresh()->status);
        $this->assertEquals('100.00', $penilaian->fresh()->total_skor);
        $this->assertEquals('100.00', $karya->fresh()->skor_akhir);
    }
}
