<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_id')->constrained('festival')->cascadeOnDelete();
            $table->string('kategori', 80);
            $table->string('deskripsi', 255);
            $table->string('vendor', 150)->nullable();
            $table->decimal('jumlah', 14, 2);
            $table->date('tanggal');
            $table->string('bukti_pengeluaran', 255)->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'dibayarkan', 'ditolak'])->default('diajukan');
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['festival_id', 'status'], 'idx_pengeluaran_festival_status');
        });

        Schema::create('dukungan_in_kind', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_id')->constrained('festival')->cascadeOnDelete();
            $table->foreignId('sponsor_id')->nullable()->constrained('sponsors')->nullOnDelete();
            $table->foreignId('mitra_id')->nullable()->constrained('mitra')->nullOnDelete();
            $table->string('nama_pemberi', 150);
            $table->enum('jenis_dukungan', ['barang', 'jasa', 'fasilitas', 'media', 'lainnya'])->default('barang');
            $table->string('deskripsi', 255);
            $table->decimal('estimasi_nilai', 14, 2)->default(0);
            $table->date('tanggal_terima')->nullable();
            $table->enum('status', ['dijanjikan', 'diterima', 'selesai', 'dibatalkan'])->default('dijanjikan');
            $table->string('bukti_serah_terima', 255)->nullable();
            $table->timestamps();

            $table->index(['festival_id', 'status'], 'idx_inkind_festival_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dukungan_in_kind');
        Schema::dropIfExists('pengeluaran');
    }
};
