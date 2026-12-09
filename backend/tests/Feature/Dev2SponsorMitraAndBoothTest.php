<?php

namespace Tests\Feature;

use App\Models\Festival;
use App\Models\Karya;
use App\Models\Peserta;
use App\Models\User;
use Database\Seeders\FestivalSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Dev2SponsorMitraAndBoothTest extends TestCase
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

    private function createWork(string $institusi, string $status = 'lolos'): Karya
    {
        $owner = $this->createUserWithRole('tim-mahasiswa');
        $peserta = Peserta::create([
            'user_id'       => $owner->id,
            'nama_lengkap'  => $owner->name,
            'email'         => $owner->email,
            'institusi'     => $institusi,
            'jenis_peserta' => 'mahasiswa',
        ]);

        return Karya::create([
            'festival_id' => $this->festival->id,
            'peserta_id'  => $peserta->id,
            'judul'       => 'Karya ' . uniqid(),
            'deskripsi'   => 'Deskripsi karya untuk booth.',
            'kategori'    => 'Web & Mobile App Innovation',
            'teknologi'   => 'Laravel',
            'status'      => $status,
        ]);
    }

    public function test_sponsor_and_mitra_management_and_public_endpoints_hide_confidential_fields(): void
    {
        $sponsorAdmin = $this->createUserWithRole('industri-sponsor');
        $visitor = $this->createUserWithRole('pengunjung');

        Sanctum::actingAs($visitor);
        $this->postJson('/api/v1/sponsors', ['nama' => 'PT Ilegal'])->assertForbidden();

        Sanctum::actingAs($sponsorAdmin);

        // Sponsor CRUD + attach ke festival
        $sponsorId = $this->postJson('/api/v1/sponsors', [
            'nama'        => 'PT Telkom Inovasi',
            'website_url' => 'https://telkom.co.id',
            'tingkat'     => 'platinum',
            'aktif'       => true,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/v1/festivals/{$this->festival->id}/sponsors", [
            'sponsor_id' => $sponsorId,
            'tingkat'    => 'platinum',
            'urutan'     => 1,
        ])->assertCreated();

        // Duplikat sponsor pada festival yang sama ditolak 409
        $this->postJson("/api/v1/festivals/{$this->festival->id}/sponsors", [
            'sponsor_id' => $sponsorId,
            'tingkat'    => 'gold',
        ])->assertStatus(409);

        // Mitra CRUD + kontak + attach ke festival (termasuk dokumen internal)
        $mitraId = $this->postJson('/api/v1/partners', [
            'nama'  => 'Komunitas Developer Jabar',
            'jenis' => 'komunitas',
            'kota'  => 'Bandung',
            'aktif' => true,
        ])->assertCreated()->json('data.id');

        $contactId = $this->postJson("/api/v1/partners/{$mitraId}/contacts", [
            'nama'       => 'Rina PIC',
            'jabatan'    => 'Community Manager',
            'email'      => 'rina.private@komunitas.id',
            'no_telepon' => '081234567890',
            'is_utama'   => true,
        ])->assertCreated()->json('data.id');

        $this->assertNotNull($contactId);

        $this->postJson("/api/v1/festivals/{$this->festival->id}/partners", [
            'mitra_id'           => $mitraId,
            'peran'              => 'mitra_komunitas',
            'bentuk_kontribusi'  => 'Promosi Komunitas',
            'status'             => 'aktif',
            'tampil_publik'      => true,
            'nomor_perjanjian'   => 'PKS/CONFIDENTIAL/001',
            'dokumen_perjanjian' => 'perjanjian-mitra/secret.pdf',
            'catatan'            => 'Catatan internal negosiasi',
        ])->assertCreated();

        // Endpoint publik sponsors & partners tidak boleh membocorkan dokumen/nomor perjanjian/kontak internal
        $pubSponsors = $this->getJson("/api/v1/public/sponsors?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertEquals('PT Telkom Inovasi', $pubSponsors->json('data.0.nama'));

        $pubPartners = $this->getJson("/api/v1/public/partners?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $partnerRow = $pubPartners->json('data.0');
        $this->assertEquals('Komunitas Developer Jabar', $partnerRow['nama']);
        $this->assertArrayNotHasKey('dokumen_perjanjian', $partnerRow);
        $this->assertArrayNotHasKey('nomor_perjanjian', $partnerRow);
        $this->assertArrayNotHasKey('catatan', $partnerRow);
        $this->assertArrayNotHasKey('kontaks', $partnerRow);
    }

    public function test_booth_allocation_enforces_single_entity_same_campus_sharing_br03_and_anti_double_booking_br05(): void
    {
        $venueAdmin = $this->createUserWithRole('venue-teknis');

        $karyaItb1 = $this->createWork('Institut Teknologi Bandung', 'lolos');
        $karyaItb2 = $this->createWork('institut teknologi bandung ', 'lolos');
        $karyaItb3 = $this->createWork('Institut Teknologi Bandung', 'lolos');
        $karyaUnpad = $this->createWork('Universitas Padjadjaran', 'lolos');
        $karyaDraft = $this->createWork('Institut Teknologi Bandung', 'draft');

        Sanctum::actingAs($venueAdmin);

        $zonaId = $this->postJson('/api/v1/booth-zones', [
            'festival_id' => $this->festival->id,
            'nama'        => 'Zona Inovasi Kampus',
            'lantai'      => 'Lantai 1',
            'urutan'      => 1,
        ])->assertCreated()
            ->assertJsonPath('data.lantai', 'Lantai 1')
            ->json('data.id');

        $boothId = $this->postJson('/api/v1/booths', [
            'festival_id'  => $this->festival->id,
            'zona_id'      => $zonaId,
            'kode'         => 'A-01',
            'tipe'         => 'standar',
            'listrik_watt' => 450,
            'ada_internet' => true,
        ])->assertCreated()->json('data.id');

        // Duplikat kode booth pada festival yang sama ditolak 422
        $this->postJson('/api/v1/booths', [
            'festival_id' => $this->festival->id,
            'kode'        => 'A-01',
            'tipe'        => 'standar',
        ])->assertStatus(422);

        // Tanpa entitas penghuni ditolak 422
        $this->postJson("/api/v1/booths/{$boothId}/occupants", [
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertStatus(422);

        // Karya berstatus draft ditolak 422
        $this->postJson("/api/v1/booths/{$boothId}/occupants", [
            'karya_id'    => $karyaDraft->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertStatus(422);

        // Karya 1 ITB -> berhasil (booth status menjadi dipesan)
        $occ1Id = $this->postJson("/api/v1/booths/{$boothId}/occupants", [
            'karya_id'    => $karyaItb1->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertCreated()->json('data.id');

        // BR-05 (UAT 03): Karya dari kampus BERBEDA di slot waktu yang sama -> ditolak 409
        $this->postJson("/api/v1/booths/{$boothId}/occupants", [
            'karya_id'    => $karyaUnpad->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '10:00',
            'jam_selesai' => '15:00',
        ])->assertStatus(409);

        // BR-03 (UAT 02): Karya 2 dari kampus yang SAMA boleh berbagi 1 booth kampus -> berhasil 201
        $occ2Id = $this->postJson("/api/v1/booths/{$boothId}/occupants", [
            'karya_id'    => $karyaItb2->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertCreated()->json('data.id');

        // Karya 3 dari kampus yang sama melebihi batas 2 karya/booth -> ditolak 409
        $this->postJson("/api/v1/booths/{$boothId}/occupants", [
            'karya_id'    => $karyaItb3->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertStatus(409);

        // Check-in penghuni booth -> status booth menjadi terisi; check-in ulang ditolak 409
        $this->postJson("/api/v1/booth-occupants/{$occ1Id}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', 'check_in');

        $this->assertDatabaseHas('booth', ['id' => $boothId, 'status' => 'terisi']);

        $this->postJson("/api/v1/booth-occupants/{$occ1Id}/check-in")
            ->assertStatus(409);

        // Hapus kedua penghuni -> status booth kembali tersedia
        $this->deleteJson("/api/v1/booths/{$boothId}/occupants/{$occ1Id}")->assertOk();
        $this->deleteJson("/api/v1/booths/{$boothId}/occupants/{$occ2Id}")->assertOk();
        $this->assertDatabaseHas('booth', ['id' => $boothId, 'status' => 'tersedia']);
    }
}
