<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kebutuhan_teknis_booth', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booth_id')->constrained('booth')->cascadeOnDelete();
            $table->foreignId('booth_penghuni_id')->nullable()->constrained('booth_penghuni')->nullOnDelete();
            $table->string('perangkat', 150);
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedInteger('daya_watt')->default(0);
            $table->boolean('butuh_internet')->default(false);
            $table->string('area_demo', 150)->nullable();
            $table->string('kebutuhan_khusus', 255)->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'tersedia', 'ditolak'])->default('diajukan');
            $table->timestamps();

            $table->index(['booth_id', 'status'], 'idx_ktb_booth_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kebutuhan_teknis_booth');
    }
};
