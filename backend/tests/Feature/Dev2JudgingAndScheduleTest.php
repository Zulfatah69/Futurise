<?php

namespace Tests\Feature;

use App\Models\Festival;
use App\Models\Jadwal;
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
use Tests\TestCase;

class Dev2JudgingAndScheduleTest extends TestCase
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

    private function createWork(string $status = 'lolos', string $institusi = 'Institut Teknologi Bandung'): Karya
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
            'judul'       => 'Inovasi ' . uniqid(),
            'deskripsi'   => 'Deskripsi karya inovasi.',
            'kategori'    => 'Web & Mobile App Innovation',
            'teknologi'   => 'Laravel',
            'status'      => $status,
        ]);
    }

    public function test_judges_and_criteria_endpoints_enforce_rbac_and_partial_patch_validation(): void
    {
        $kurator = $this->createUserWithRole('program-kurasi');
        $visitor = $this->createUserWithRole('pengunjung');

        // Unauthorized visitor ditolak
        Sanctum::actingAs($visitor);
        $this->getJson('/api/v1/judges')->assertForbidden();
        $this->postJson('/api/v1/judges', [
            'nama_lengkap' => 'Dr. Juri',
            'email'        => 'juri1@futurise.test',
        ])->assertForbidden();

        // Program & Kurasi dapat membuat juri & kriteria
        Sanctum::actingAs($kurator);
        $judgeRes = $this->postJson('/api/v1/judges', [
            'nama_lengkap'    => 'Prof. Andi',
            'email'           => 'prof.andi@futurise.test',
            'institusi'       => 'ITB',
            'bidang_keahlian' => 'AI & Data',
            'aktif'           => true,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'prof.andi@futurise.test');

        $this->assertNotNull($judgeRes->json('data.id'));

        $critRes = $this->postJson("/api/v1/festivals/{$this->festival->id}/judging-criteria", [
            'nama'      => 'Inovasi & Orisinalitas',
            'bobot'     => 60,
            'skor_min'  => 1,
            'skor_maks' => 5,
            'urutan'    => 1,
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $critId = $critRes->json('data.id');

        // Partial PATCH dengan skor_maks <= skor_min eksisting ditolak 422
        $this->patchJson("/api/v1/judging-criteria/{$critId}", [
            'skor_maks' => 1,
        ])->assertStatus(422);

        // Partial PATCH yang valid berhasil
        $this->patchJson("/api/v1/judging-criteria/{$critId}", [
            'bobot' => 50,
        ])->assertOk()
            ->assertJsonPath('data.bobot', '50.00');
    }

    public function test_locations_and_schedules_prevent_venue_and_judge_conflicts_and_expose_public_schedules(): void
    {
        $kurator = $this->createUserWithRole('program-kurasi');
        $juri = Juri::create([
            'nama_lengkap' => 'Dr. Bima',
            'email'        => 'bima.juri@futurise.test',
            'aktif'        => true,
        ]);

        Sanctum::actingAs($kurator);

        $loc1 = $this->postJson('/api/v1/locations', [
            'festival_id' => $this->festival->id,
            'nama'        => 'Panggung Utama',
            'tipe'        => 'panggung',
            'gedung_area' => 'Hall A',
            'kapasitas'   => 300,
        ])->assertCreated()->json('data.id');

        $loc2 = $this->postJson('/api/v1/locations', [
            'festival_id' => $this->festival->id,
            'nama'        => 'Ruang Penjurian 1',
            'tipe'        => 'ruang',
            'gedung_area' => 'Lantai 2',
            'kapasitas'   => 30,
        ])->assertCreated()->json('data.id');

        // Waktu selesai <= waktu mulai ditolak 422
        $this->postJson('/api/v1/schedules', [
            'festival_id'   => $this->festival->id,
            'lokasi_id'     => $loc1,
            'jenis'         => 'presentasi',
            'judul_sesi'    => 'Sesi Tidak Valid',
            'tanggal'       => '2026-12-10',
            'waktu_mulai'   => '10:00',
            'waktu_selesai' => '09:00',
        ])->assertStatus(422);

        // Sesi publik 1 berhasil
        $sched1 = $this->postJson('/api/v1/schedules', [
            'festival_id'      => $this->festival->id,
            'lokasi_id'        => $loc1,
            'jenis'            => 'presentasi',
            'judul_sesi'       => 'Keynote Pembukaan',
            'tanggal'          => '2026-12-10',
            'waktu_mulai'      => '09:00',
            'waktu_selesai'    => '10:30',
            'is_tampil_publik' => true,
        ])->assertCreated()->json('data.id');

        // Bentrok lokasi + waktu yang sama ditolak 409
        $this->postJson('/api/v1/schedules', [
            'festival_id'   => $this->festival->id,
            'lokasi_id'     => $loc1,
            'jenis'         => 'demo',
            'judul_sesi'    => 'Sesi Bentrok',
            'tanggal'       => '2026-12-10',
            'waktu_mulai'   => '10:00',
            'waktu_selesai' => '11:00',
        ])->assertStatus(409);

        // Sesi internal di lokasi lain pada jam overlapping (privat, tidak tampil publik)
        $sched2 = $this->postJson('/api/v1/schedules', [
            'festival_id'      => $this->festival->id,
            'lokasi_id'        => $loc2,
            'jenis'            => 'penjurian',
            'judul_sesi'       => 'Penjurian Internal',
            'tanggal'          => '2026-12-10',
            'waktu_mulai'      => '09:30',
            'waktu_selesai'    => '11:00',
            'is_tampil_publik' => false,
        ])->assertCreated()->json('data.id');

        // Tugaskan juri ke jadwal 1 -> sukses
        $this->postJson('/api/v1/judge-schedules', [
            'jadwal_id' => $sched1,
            'juri_id'   => $juri->id,
        ])->assertCreated();

        // Tugaskan juri yang sama ke jadwal 2 yang bentrok waktu -> ditolak 409
        $this->postJson('/api/v1/judge-schedules', [
            'jadwal_id' => $sched2,
            'juri_id'   => $juri->id,
        ])->assertStatus(409);

        // Endpoint publik hanya menampilkan sesi dengan is_tampil_publik = true
        $publicRes = $this->getJson("/api/v1/public/schedules?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $titles = collect($publicRes->json('data'))->pluck('judul_sesi')->all();
        $this->assertContains('Keynote Pembukaan', $titles);
        $this->assertNotContains('Penjurian Internal', $titles);
    }

    public function test_judge_scoring_workflow_computes_weighted_score_updates_karya_and_locks_after_finalize_uat08(): void
    {
        $judgeUser = $this->createUserWithRole('juri', 'dewan.juri@futurise.test');
        $otherJudgeUser = $this->createUserWithRole('juri', 'juri.lain@futurise.test');

        $juri = Juri::create([
            'nama_lengkap' => 'Dewan Juri 1',
            'email'        => $judgeUser->email,
            'aktif'        => true,
        ]);
        $otherJuri = Juri::create([
            'nama_lengkap' => 'Dewan Juri 2',
            'email'        => $otherJudgeUser->email,
            'aktif'        => true,
        ]);

        $karyaLolos = $this->createWork('lolos');
        $karyaDraft = $this->createWork('draft');
        $karyaUnassigned = $this->createWork('lolos');

        $lokasi = Lokasi::create([
            'festival_id' => $this->festival->id,
            'nama'        => 'Ruang Juri A',
            'tipe'        => 'ruang',
            'aktif'       => true,
        ]);

        $jadwal = Jadwal::create([
            'festival_id'   => $this->festival->id,
            'karya_id'      => $karyaLolos->id,
            'lokasi_id'     => $lokasi->id,
            'jenis'         => 'penjurian',
            'judul_sesi'    => 'Sesi Penjurian Karya 1',
            'tanggal'       => '2026-12-11',
            'waktu_mulai'   => '10:00:00',
            'waktu_selesai' => '11:00:00',
            'status'        => 'terjadwal',
        ]);
        $jadwal->juri()->attach($juri->id);

        $krit1 = KriteriaPenilaian::create([
            'festival_id' => $this->festival->id,
            'nama'        => 'Inovasi',
            'bobot'       => 60,
            'skor_min'    => 1,
            'skor_maks'   => 5,
            'urutan'      => 1,
        ]);
        $krit2 = KriteriaPenilaian::create([
            'festival_id' => $this->festival->id,
            'nama'        => 'Dampak',
            'bobot'       => 40,
            'skor_min'    => 1,
            'skor_maks'   => 5,
            'urutan'      => 2,
        ]);

        Sanctum::actingAs($judgeUser);

        // Juri hanya melihat karya yang ditugaskan kepadanya
        $worksRes = $this->getJson('/api/v1/judge/works')->assertOk();
        $workIds = collect($worksRes->json('data'))->pluck('id')->all();
        $this->assertContains($karyaLolos->id, $workIds);
        $this->assertNotContains($karyaDraft->id, $workIds);
        $this->assertNotContains($karyaUnassigned->id, $workIds);

        // Tidak bisa menilai karya yang tidak ditugaskan -> 403
        $this->postJson('/api/v1/assessments', [
            'karya_id' => $karyaUnassigned->id,
            'details'  => [
                ['kriteria_id' => $krit1->id, 'skor' => 4],
            ],
        ])->assertForbidden();

        // Simpan draft penilaian hanya 1 kriteria dulu
        $assessmentRes = $this->postJson('/api/v1/assessments', [
            'karya_id' => $karyaLolos->id,
            'tahap'    => 'seleksi',
            'catatan'  => 'Draft awal',
            'details'  => [
                ['kriteria_id' => $krit1->id, 'skor' => 5, 'komentar' => 'Sangat inovatif'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $assessmentId = $assessmentRes->json('data.id');

        // Finalisasi sebelum semua kriteria terisi -> ditolak 422
        $this->postJson("/api/v1/assessments/{$assessmentId}/finalize")
            ->assertStatus(422);

        // Lengkapi semua kriteria: (5/5)*60 + (4/5)*40 = 60 + 32 = 92.00
        $this->putJson("/api/v1/assessments/{$assessmentId}", [
            'catatan' => 'Siap final',
            'details' => [
                ['kriteria_id' => $krit1->id, 'skor' => 5, 'komentar' => 'Sangat inovatif'],
                ['kriteria_id' => $krit2->id, 'skor' => 4, 'komentar' => 'Dampak tinggi'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.total_skor', '92.00');

        // Juri lain tidak boleh mengakses/mengubah penilaian juri ini -> 403
        Sanctum::actingAs($otherJudgeUser);
        $this->getJson("/api/v1/assessments/{$assessmentId}")->assertForbidden();
        $this->putJson("/api/v1/assessments/{$assessmentId}", ['catatan' => 'Hack'])->assertForbidden();

        // Finalisasi & kunci penilaian (UAT 08)
        Sanctum::actingAs($judgeUser);
        $this->postJson("/api/v1/assessments/{$assessmentId}/lock")
            ->assertOk()
            ->assertJsonPath('data.status', 'final')
            ->assertJsonPath('data.total_skor', '92.00');

        // Kolom karya.skor_akhir otomatis terupdate menjadi 92.00
        $this->assertEquals('92.00', $karyaLolos->fresh()->skor_akhir);

        // Setelah dikunci, penilaian tidak dapat diubah lagi -> 409 (UAT 08)
        $this->putJson("/api/v1/assessments/{$assessmentId}", [
            'catatan' => 'Coba ubah setelah final',
        ])->assertStatus(409);

        // PenilaianDetail memiliki kolom id (mendukung Filament Repeater)
        $penilaian = Penilaian::with('detail')->findOrFail($assessmentId);
        $this->assertNotNull($penilaian->detail->first()->id);
    }
}
