<?php

namespace Tests\Feature;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Booths\BoothResource;
use App\Filament\Resources\DukunganInKinds\DukunganInKindResource;
use App\Filament\Resources\Pembayarans\PembayaranResource;
use App\Filament\Resources\Pengeluarans\PengeluaranResource;
use App\Filament\Resources\Tagihans\TagihanResource;
use App\Models\AuditLog;
use App\Models\Booth;
use App\Models\Festival;
use App\Models\Mitra;
use App\Models\Sponsor;
use App\Models\User;
use Database\Seeders\FestivalSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaketAFinanceAuditExportTest extends TestCase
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

    public function test_uat04_sponsor_exhibitor_deduplication_and_booth_technical_requirements(): void
    {
        $venueAdmin = $this->createUserWithRole('venue-teknis');
        $financeAdmin = $this->createUserWithRole('keuangan');

        $sponsor = Sponsor::create([
            'nama'    => 'PT Inovasi Nusantara',
            'tingkat' => 'platinum',
            'aktif'   => true,
        ]);

        // Organisasi yang sama terdaftar pula sebagai Mitra/Exhibitor
        $mitra = Mitra::create([
            'nama'  => 'pt inovasi nusantara ',
            'slug'  => 'pt-inovasi-nusantara',
            'jenis' => 'industri',
            'aktif' => true,
        ]);

        $booth1 = Booth::create([
            'festival_id' => $this->festival->id,
            'kode'        => 'SP-01',
            'tipe'        => 'premium',
            'status'      => 'tersedia',
        ]);
        $booth2 = Booth::create([
            'festival_id' => $this->festival->id,
            'kode'        => 'EX-02',
            'tipe'        => 'standar',
            'status'      => 'tersedia',
        ]);

        Sanctum::actingAs($venueAdmin);

        // Alokasi pertama (sebagai Sponsor) di SP-01 berhasil
        $this->postJson("/api/v1/booths/{$booth1->id}/occupants", [
            'sponsor_id'  => $sponsor->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertCreated();

        // UAT 04 / BR-04: Organisasi yang sama (via Mitra/Exhibitor) ditolak mendapatkan booth ke-2 di festival yang sama -> 409
        $this->postJson("/api/v1/booths/{$booth2->id}/occupants", [
            'mitra_id'    => $mitra->id,
            'tanggal'     => '2026-12-12',
            'jam_mulai'   => '09:00',
            'jam_selesai' => '17:00',
        ])->assertStatus(409);

        // Kebutuhan teknis booth (perangkat, jumlah, watt, internet, area demo)
        $reqId = $this->postJson("/api/v1/booths/{$booth1->id}/technical-requirements", [
            'perangkat'        => 'TV LED 55 inch + Router Dedicated',
            'jumlah'           => 2,
            'daya_watt'        => 900,
            'butuh_internet'   => true,
            'area_demo'        => 'Depan Booth SP-01',
            'kebutuhan_khusus' => 'Kabel LAN RJ45 10 meter',
        ])->assertCreated()
            ->assertJsonPath('data.daya_watt', 900)
            ->json('data.id');

        $this->patchJson("/api/v1/booths/{$booth1->id}/technical-requirements/{$reqId}", [
            'status' => 'disetujui',
        ])->assertOk()
            ->assertJsonPath('data.status', 'disetujui');

        // UAT 04 / BR-04 pada tagihan: organisasi sama tidak boleh ditagih ganda untuk sponsorship & booth_industri
        Sanctum::actingAs($financeAdmin);
        $this->postJson('/api/v1/invoices', [
            'festival_id'    => $this->festival->id,
            'sponsor_id'     => $sponsor->id,
            'kategori'       => 'sponsorship',
            'jumlah_tagihan' => 15000000,
        ])->assertCreated();

        $this->postJson('/api/v1/invoices', [
            'festival_id'    => $this->festival->id,
            'mitra_id'       => $mitra->id,
            'kategori'       => 'booth_industri',
            'jumlah_tagihan' => 5000000,
        ])->assertStatus(409);

        // UAT 13: Alokasi booth & pembuatan tagihan otomatis masuk audit_logs
        $this->assertDatabaseHas('audit_logs', ['action' => 'booth_occupant.allocated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'invoice.created']);
    }

    public function test_uat05_finance_workflow_br06_br07_br08_and_audit_trail_uat13(): void
    {
        $keuangan = $this->createUserWithRole('keuangan');
        $picSponsor = $this->createUserWithRole('pic-sponsor');
        $publikasi = $this->createUserWithRole('publikasi');
        $superAdmin = $this->createUserWithRole('super-admin');

        // 1. Keuangan membuat tagihan Rp 10.000.000
        Sanctum::actingAs($keuangan);
        $invoiceId = $this->postJson('/api/v1/invoices', [
            'festival_id'    => $this->festival->id,
            'nama_pembayar'  => 'PT Maju Bersama',
            'kategori'       => 'sponsorship',
            'jumlah_tagihan' => 10000000,
            'jatuh_tempo'    => '2026-12-20',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'belum_bayar')
            ->json('data.id');

        // 2. PIC Sponsor mengunggah bukti pembayaran Rp 6.000.000 -> wajib status 'menunggu_verifikasi' (BR-06 / UAT 05)
        Sanctum::actingAs($picSponsor);
        $paymentId = $this->postJson('/api/v1/payments', [
            'festival_id'     => $this->festival->id,
            'tagihan_id'      => $invoiceId,
            'nomor_referensi' => 'TRF-BCA-20261209-001',
            'nama_pengirim'   => 'PT Maju Bersama',
            'metode'          => 'transfer_bank',
            'jumlah_bayar'    => 6000000,
            'tanggal_bayar'   => '2026-12-09',
            'bukti_bayar'     => 'bukti-pembayaran/trf001.pdf',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'menunggu_verifikasi')
            ->json('data.id');

        // Tagihan BELUM terbayar sebelum diverifikasi keuangan
        $this->assertDatabaseHas('tagihan', [
            'id'             => $invoiceId,
            'status'         => 'belum_bayar',
            'total_terbayar' => 0,
        ]);

        // Duplikat nomor referensi ditolak 409 (BR-07)
        $this->postJson('/api/v1/payments', [
            'festival_id'     => $this->festival->id,
            'nomor_referensi' => 'TRF-BCA-20261209-001',
            'nama_pengirim'   => 'PT Maju Bersama',
            'jumlah_bayar'    => 6000000,
            'tanggal_bayar'   => '2026-12-09',
        ])->assertStatus(409);

        // Role selain keuangan dilarang memverifikasi -> 403
        Sanctum::actingAs($publikasi);
        $this->postJson("/api/v1/payments/{$paymentId}/verify")->assertForbidden();

        // Alokasi sebelum verifikasi ditolak 422 (BR-06)
        Sanctum::actingAs($keuangan);
        $this->postJson("/api/v1/payments/{$paymentId}/allocate", [
            'tagihan_id'     => $invoiceId,
            'jumlah_alokasi' => 1000000,
        ])->assertStatus(422);

        // 3. Role keuangan memverifikasi pembayaran -> status terverifikasi & otomatis mengalokasikan Rp 6.000.000
        $this->postJson("/api/v1/payments/{$paymentId}/verify", [
            'catatan_verifikasi' => 'Mutasi BCA cocok.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'terverifikasi');

        $this->assertDatabaseHas('tagihan', [
            'id'             => $invoiceId,
            'status'         => 'sebagian',
            'total_terbayar' => 6000000,
        ]);

        // BR-07: Alokasi tambahan dari pembayaran yang sama melebihi penerimaan -> ditolak 422
        $this->postJson("/api/v1/payments/{$paymentId}/allocate", [
            'tagihan_id'     => $invoiceId,
            'jumlah_alokasi' => 1000000,
        ])->assertStatus(422);

        // 4. Catat pengeluaran kas Rp 1.500.000 & dukungan in-kind Rp 20.000.000 (BR-08)
        $this->postJson('/api/v1/expenses', [
            'festival_id' => $this->festival->id,
            'kategori'    => 'Konsumsi',
            'deskripsi'   => 'Konsumsi Panitia Hari-H',
            'jumlah'      => 1500000,
            'tanggal'     => '2026-12-09',
            'status'      => 'dibayarkan',
        ])->assertCreated();

        $this->postJson('/api/v1/in-kind-supports', [
            'festival_id'    => $this->festival->id,
            'nama_pemberi'   => 'Vendor Audio Bandung',
            'jenis_dukungan' => 'fasilitas',
            'deskripsi'      => 'Sound System Panggung Utama',
            'estimasi_nilai' => 20000000,
            'status'         => 'diterima',
        ])->assertCreated();

        // BR-08: Saldo kas = 6.000.000 - 1.500.000 = 4.500.000 (TIDAK tercampur in-kind 20.000.000!)
        $this->getJson("/api/v1/festivals/{$this->festival->id}/finance-summary")
            ->assertOk()
            ->assertJsonPath('data.total_penerimaan_kas', 6000000)
            ->assertJsonPath('data.total_pengeluaran_kas', 1500000)
            ->assertJsonPath('data.saldo_kas', 4500000)
            ->assertJsonPath('data.total_dukungan_in_kind', 20000000);

        // UAT 13: Audit log mencatat seluruh alur pembayaran & keuangan
        Sanctum::actingAs($superAdmin);
        $auditActions = collect($this->getJson('/api/v1/audit-logs?per_page=50')->assertOk()->json('data'))
            ->pluck('action')
            ->all();

        $this->assertContains('invoice.created', $auditActions);
        $this->assertContains('payment.submitted', $auditActions);
        $this->assertContains('payment.verified', $auditActions);
        $this->assertContains('payment.allocated', $auditActions);
        $this->assertContains('expense.recorded', $auditActions);
        $this->assertContains('in_kind.recorded', $auditActions);
    }

    public function test_uat12_authorized_csv_exports_enforce_role_permissions(): void
    {
        $keuangan = $this->createUserWithRole('keuangan');
        $venue = $this->createUserWithRole('venue-teknis');

        Booth::create([
            'festival_id' => $this->festival->id,
            'kode'        => 'EX-99',
            'tipe'        => 'standar',
            'status'      => 'tersedia',
        ]);

        // Ekspor CSV Keuangan: diizinkan untuk role keuangan, ditolak 403 untuk venue-teknis
        Sanctum::actingAs($venue);
        $this->get("/api/v1/exports/finance?festival_id={$this->festival->id}")->assertForbidden();
        $this->get("/api/v1/exports/booths?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        Sanctum::actingAs($keuangan);
        $this->get("/api/v1/exports/booths?festival_id={$this->festival->id}")->assertForbidden();
        $this->get('/api/v1/exports/audit-logs')->assertForbidden();

        $csvRes = $this->get("/api/v1/exports/finance?festival_id={$this->festival->id}")
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $csvRes->streamedContent();
        $this->assertStringContainsString('Nomor Tagihan', $content);
        $this->assertStringContainsString('RINGKASAN KAS', $content);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);
    }

    public function test_filament_paket_a_resources_enforce_rbac_and_immutable_audit_log(): void
    {
        $superAdmin = $this->createUserWithRole('super-admin');
        $keuangan = $this->createUserWithRole('keuangan');
        $venue = $this->createUserWithRole('venue-teknis');

        $booth = Booth::create([
            'festival_id' => $this->festival->id,
            'kode'        => 'EX-98',
            'tipe'        => 'standar',
            'status'      => 'tersedia',
        ]);

        $auditLog = AuditLog::create([
            'actor_name'     => 'System',
            'action'         => 'test.recorded',
            'auditable_type' => 'Tagihan',
            'auditable_id'   => 1,
            'description'    => 'Uji immutable audit log',
        ]);

        $this->actingAs($superAdmin);
        $this->get(AuditLogResource::getUrl('index'))->assertOk();
        $this->get(TagihanResource::getUrl('index'))->assertOk();
        $this->get(PembayaranResource::getUrl('index'))->assertOk();
        $this->get(PengeluaranResource::getUrl('index'))->assertOk();
        $this->get(DukunganInKindResource::getUrl('index'))->assertOk();
        $this->get(BoothResource::getUrl('edit', ['record' => $booth]))->assertOk();

        // AuditLog bersifat immutable (tidak dapat dibuat/diubah/dihapus)
        $this->assertFalse(AuditLogResource::canCreate());
        $this->assertFalse(AuditLogResource::canEdit($auditLog));
        $this->assertFalse(AuditLogResource::canDelete($auditLog));

        // Role keuangan memiliki akses kelola keuangan penuh, tetapi tidak boleh membuka AuditLog atau Booth
        $this->actingAs($keuangan);
        $this->assertTrue(TagihanResource::canCreate());
        $this->assertTrue(PembayaranResource::canCreate());
        $this->assertTrue(PengeluaranResource::canCreate());
        $this->assertTrue(DukunganInKindResource::canCreate());
        $this->assertFalse(AuditLogResource::canViewAny());
        $this->assertFalse(BoothResource::canViewAny());
        $this->get(TagihanResource::getUrl('index'))->assertOk();
        $this->get(AuditLogResource::getUrl('index'))->assertForbidden();

        // Role venue-teknis tidak boleh membuka Tagihan / Pembayaran
        $this->actingAs($venue);
        $this->assertFalse(TagihanResource::canViewAny());
        $this->assertFalse(PembayaranResource::canViewAny());
        $this->get(TagihanResource::getUrl('index'))->assertForbidden();
    }
}
