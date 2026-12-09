<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_id')->constrained('festival')->cascadeOnDelete();
            $table->foreignId('tagihan_id')->nullable()->constrained('tagihan')->nullOnDelete();
            $table->string('nomor_referensi', 80)->unique();
            $table->string('nama_pengirim', 150);
            $table->enum('metode', ['transfer_bank', 'qris', 'tunai', 'lainnya'])->default('transfer_bank');
            $table->decimal('jumlah_bayar', 14, 2);
            $table->date('tanggal_bayar');
            $table->string('bukti_bayar', 255)->nullable();
            $table->enum('status', ['menunggu_verifikasi', 'terverifikasi', 'ditolak'])->default('menunggu_verifikasi');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->string('catatan_verifikasi', 255)->nullable();
            $table->timestamps();

            $table->index(['festival_id', 'status'], 'idx_pembayaran_festival_status');
        });

        Schema::create('alokasi_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran')->cascadeOnDelete();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->decimal('jumlah_alokasi', 14, 2);
            $table->string('catatan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pembayaran_id', 'tagihan_id'], 'idx_alokasi_pembayaran_tagihan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alokasi_pembayaran');
        Schema::dropIfExists('pembayaran');
    }
};
