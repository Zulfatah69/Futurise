<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_id')->constrained('festival')->cascadeOnDelete();
            $table->string('nomor_tagihan', 50)->unique();
            $table->foreignId('peserta_id')->nullable()->constrained('peserta')->nullOnDelete();
            $table->foreignId('sponsor_id')->nullable()->constrained('sponsors')->nullOnDelete();
            $table->foreignId('mitra_id')->nullable()->constrained('mitra')->nullOnDelete();
            $table->string('nama_pembayar', 150);
            $table->enum('kategori', ['registrasi_peserta', 'booth_kampus', 'booth_industri', 'sponsorship', 'lainnya'])
                ->default('lainnya');
            $table->string('deskripsi', 255)->nullable();
            $table->decimal('jumlah_tagihan', 14, 2);
            $table->decimal('total_terbayar', 14, 2)->default(0);
            $table->date('jatuh_tempo')->nullable();
            $table->enum('status', ['belum_bayar', 'sebagian', 'lunas', 'dibatalkan'])->default('belum_bayar');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['festival_id', 'status'], 'idx_tagihan_festival_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};
