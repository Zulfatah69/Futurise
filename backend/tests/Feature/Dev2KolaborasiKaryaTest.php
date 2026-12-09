<?php

namespace Tests\Feature;

use App\Filament\Resources\InteraksiKaryas\InteraksiKaryaResource;
use App\Filament\Resources\KaryaMitras\KaryaMitraResource;
use App\Filament\Resources\KaryaMitras\Pages\CreateKaryaMitra;
use App\Filament\Resources\KaryaMitras\Pages\EditKaryaMitra;
use App\Models\Festival;
use App\Models\Karya;
use App\Models\KaryaMitra;
use App\Models\Mitra;
use App\Models\Peserta;
use App\Models\User;
use Database\Seeders\FestivalSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class Dev2KolaborasiKaryaTest extends TestCase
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

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create([
            'email'             => $role . '.' . uniqid() . '@futurise.test',
            'account_status'    => 'active',
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createWork(string $status = 'lolos', ?User $owner = null): Karya
    {
        $owner ??= $this->createUserWithRole('tim-mahasiswa');
        $peserta = Peserta::create([
            'user_id'       => $owner->id,
            'nama_lengkap'  => $owner->name,
            'email'         => $owner->email,
            'institusi'     => 'Institut Teknologi Bandung',
            'jenis_peserta' => 'mahasiswa',
        ]);

        return Karya::create([
            'festival_id' => $this->festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya Kolaborasi ' . uniqid(),
            'deskripsi'   => 'Deskripsi karya siap kolaborasi industri.',
            'kategori'    => 'Web & Mobile App Innovation',
            'teknologi'   => 'Laravel, Python',
            'status'      => $status,
        ]);
    }

    public function test_work_partnerships_contributions_outcomes_summary_and_public_privacy(): void
    {
        $sponsorAdmin = $this->createUserWithRole('industri-sponsor');
        $ownerUser = $this->createUserWithRole('tim-mahasiswa');
        $otherUser = $this->createUserWithRole('pengunjung');

        $karyaLolos = $this->createWork('lolos', $ownerUser);
        $karyaDraft = $this->createWork('draft');

        $mitra = Mitra::create([
            'nama'  => 'PT Teknologi Jabar',
            'slug'  => 'pt-teknologi-jabar',
            'jenis' => 'teknologi',
            'aktif' => true,
        ]);

        // Pengunjung biasa dilarang membuat kolaborasi
        Sanctum::actingAs($otherUser);
        $this->postJson('/api/v1/work-partnerships', [
            'karya_id' => $karyaLolos->id,
            'mitra_id' => $mitra->id,
            'peran'    => 'pendanaan',
        ])->assertForbidden();

        Sanctum::actingAs($sponsorAdmin);

        // Karya berstatus draft tidak boleh dikolaborasikan -> 422
        $this->postJson('/api/v1/work-partnerships', [
            'karya_id' => $karyaDraft->id,
            'mitra_id' => $mitra->id,
            'peran'    => 'pendanaan',
        ])->assertStatus(422);

        // Status aktif tanpa persetujuan kedua belah pihak ditolak -> 422
        $this->postJson('/api/v1/work-partnerships', [
            'karya_id'          => $karyaLolos->id,
            'mitra_id'          => $mitra->id,
            'peran'             => 'penyedia_teknologi',
            'status'            => 'aktif',
            'persetujuan_mitra' => true,
        ])->assertStatus(422);

        // Buat kolaborasi valid (diusulkan -> aktif dengan kedua persetujuan)
        $partnershipRes = $this->postJson('/api/v1/work-partnerships', [
            'karya_id'            => $karyaLolos->id,
            'mitra_id'            => $mitra->id,
            'peran'               => 'penyedia_teknologi',
            'ringkasan'           => 'Dukungan cloud & uji coba pilot di 3 cabang.',
            'status'              => 'aktif',
            'tanggal_mulai'       => '2026-12-15',
            'tanggal_selesai'     => '2027-03-15',
            'persetujuan_mitra'   => true,
            'persetujuan_peserta' => true,
            'tampil_publik'       => true,
            'kepemilikan_hki'     => 'bersama',
            'nomor_perjanjian'    => 'MOU/RAHASIA/2026/09',
            'dokumen_perjanjian'  => 'perjanjian-kolaborasi/mou-secret.pdf',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'aktif');

        $partnershipId = $partnershipRes->json('data.id');

        // Duplikat kombinasi (karya_id, mitra_id, peran) ditolak -> 409
        $this->postJson('/api/v1/work-partnerships', [
            'karya_id' => $karyaLolos->id,
            'mitra_id' => $mitra->id,
            'peran'    => 'penyedia_teknologi',
        ])->assertStatus(409);

        // Tambah kontribusi mitra
        $contribId = $this->postJson("/api/v1/work-partnerships/{$partnershipId}/contributions", [
            'jenis'     => 'dana',
            'deskripsi' => 'Dana pengembangan prototipe tahap 1',
            'nilai'     => 25000000,
            'tanggal'   => '2026-12-20',
        ])->assertCreated()->json('data.id');

        $this->assertNotNull($contribId);

        // Tambah 2 hasil kolaborasi H+30: 1 tampil publik, 1 internal saja
        $this->postJson("/api/v1/work-partnerships/{$partnershipId}/outcomes", [
            'jenis'         => 'uji_coba_pilot',
            'judul'         => 'Pilot Testing 3 Cabang Bandung',
            'deskripsi'     => 'Berjalan sukses dengan 120 pengguna.',
            'tanggal'       => '2027-01-15',
            'nilai'         => 50000000,
            'bukti_file'    => 'bukti-kolaborasi/laporan-internal.pdf',
            'url_bukti'     => 'https://example.com/pilot-report',
            'tampil_publik' => true,
        ])->assertCreated();

        $this->postJson("/api/v1/work-partnerships/{$partnershipId}/outcomes", [
            'jenis'         => 'investasi',
            'judul'         => 'Term Sheet Internal',
            'nilai'         => 100000000,
            'tampil_publik' => false,
        ])->assertCreated();

        // Pemilik karya boleh melihat detail kolaborasi karyanya sendiri, orang lain ditolak 403
        Sanctum::actingAs($ownerUser);
        $this->getJson("/api/v1/work-partnerships/{$partnershipId}")->assertOk();

        Sanctum::actingAs($otherUser);
        $this->getJson("/api/v1/work-partnerships/{$partnershipId}")->assertForbidden();

        // Ringkasan H+30 (Summary)
        Sanctum::actingAs($sponsorAdmin);
        $this->getJson("/api/v1/work-partnerships-summary?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertJsonPath('data.total_kolaborasi', 1)
            ->assertJsonPath('data.total_luaran_hasil', 2)
            ->assertJsonPath('data.total_nilai_kontribusi', 25000000)
            ->assertJsonPath('data.total_nilai_luaran', 150000000);

        // Endpoint publik: hanya menampilkan hasil tampil_publik=true & menyembunyikan nomor/dokumen perjanjian serta bukti_file
        $pubRes = $this->getJson("/api/v1/public/work-partnerships?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $row = $pubRes->json('data.0');
        $this->assertEquals('penyedia_teknologi', $row['peran']);
        $this->assertArrayNotHasKey('nomor_perjanjian', $row);
        $this->assertArrayNotHasKey('dokumen_perjanjian', $row);
        $this->assertCount(1, $row['hasils']);
        $this->assertEquals('Pilot Testing 3 Cabang Bandung', $row['hasils'][0]['judul']);
        $this->assertArrayNotHasKey('bukti_file', $row['hasils'][0]);
    }

    public function test_filament_karya_mitra_and_interaksi_karya_resources_enforce_rbac_and_forms(): void
    {
        $superAdmin = $this->createUserWithRole('super-admin');
        $sponsorRole = $this->createUserWithRole('industri-sponsor');
        $venueRole = $this->createUserWithRole('venue-teknis');
        $pubRole = $this->createUserWithRole('publikasi');

        $karya = $this->createWork('lolos');
        $mitra = Mitra::create([
            'nama'  => 'Mitra Inkubator Jabar',
            'slug'  => 'mitra-inkubator-jabar',
            'jenis' => 'industri',
            'aktif' => true,
        ]);

        // Super Admin: akses penuh & submit form Create/Edit KaryaMitra via Livewire
        $this->actingAs($superAdmin);
        $this->get(KaryaMitraResource::getUrl('index'))->assertOk();
        $this->get(InteraksiKaryaResource::getUrl('index'))->assertOk();

        Livewire::test(CreateKaryaMitra::class)
            ->fillForm([
                'karya_id'            => $karya->id,
                'mitra_id'            => $mitra->id,
                'peran'               => 'mentor_bisnis',
                'status'              => 'disetujui',
                'ringkasan'           => 'Pendampingan model bisnis H+30.',
                'kepemilikan_hki'     => 'peserta',
                'persetujuan_mitra'   => true,
                'persetujuan_peserta' => true,
                'tampil_publik'       => true,
                'urutan'              => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $partnership = KaryaMitra::where('karya_id', $karya->id)->firstOrFail();
        $this->get(KaryaMitraResource::getUrl('edit', ['record' => $partnership]))->assertOk();

        Livewire::test(EditKaryaMitra::class, ['record' => $partnership->getRouteKey()])
            ->fillForm(['status' => 'aktif'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals('aktif', $partnership->fresh()->status);

        // Industri & Sponsor boleh kelola KaryaMitra, tidak boleh lihat InteraksiKarya
        $this->actingAs($sponsorRole);
        $this->assertTrue(KaryaMitraResource::canCreate());
        $this->assertFalse(InteraksiKaryaResource::canViewAny());

        // Venue & Teknis tidak boleh lihat KaryaMitra maupun InteraksiKarya
        $this->actingAs($venueRole);
        $this->assertFalse(KaryaMitraResource::canViewAny());
        $this->assertFalse(InteraksiKaryaResource::canViewAny());

        // Publikasi boleh kelola InteraksiKarya (moderasi ulasan) dan read-only KaryaMitra
        $this->actingAs($pubRole);
        $this->assertTrue(InteraksiKaryaResource::canCreate());
        $this->assertTrue(KaryaMitraResource::canViewAny());
        $this->assertFalse(KaryaMitraResource::canCreate());
    }
}
