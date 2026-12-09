<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('penilaian_detail', 'id')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::table('penilaian_detail')->get();

            Schema::drop('penilaian_detail');

            Schema::create('penilaian_detail', function (Blueprint $table) {
                $table->id();
                $table->foreignId('penilaian_id')->constrained('penilaian')->cascadeOnDelete();
                $table->foreignId('kriteria_id')->constrained('kriteria_penilaian');
                $table->decimal('skor', 5, 2);
                $table->string('komentar', 500)->nullable();
                $table->unique(['penilaian_id', 'kriteria_id'], 'uq_penilaian_detail_kriteria');
            });

            foreach ($rows as $row) {
                DB::table('penilaian_detail')->insert([
                    'penilaian_id' => $row->penilaian_id,
                    'kriteria_id'  => $row->kriteria_id,
                    'skor'         => $row->skor,
                    'komentar'     => $row->komentar,
                ]);
            }

            return;
        }

        Schema::table('penilaian_detail', function (Blueprint $table) {
            $table->unique(['penilaian_id', 'kriteria_id'], 'uq_penilaian_detail_kriteria');
        });

        DB::statement('ALTER TABLE penilaian_detail DROP PRIMARY KEY, ADD COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
    }

    public function down(): void
    {
        if (! Schema::hasColumn('penilaian_detail', 'id')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::table('penilaian_detail')->get();

            Schema::drop('penilaian_detail');

            Schema::create('penilaian_detail', function (Blueprint $table) {
                $table->foreignId('penilaian_id')->constrained('penilaian')->cascadeOnDelete();
                $table->foreignId('kriteria_id')->constrained('kriteria_penilaian');
                $table->decimal('skor', 5, 2);
                $table->string('komentar', 500)->nullable();
                $table->primary(['penilaian_id', 'kriteria_id']);
            });

            foreach ($rows as $row) {
                DB::table('penilaian_detail')->insert([
                    'penilaian_id' => $row->penilaian_id,
                    'kriteria_id'  => $row->kriteria_id,
                    'skor'         => $row->skor,
                    'komentar'     => $row->komentar,
                ]);
            }

            return;
        }

        DB::statement('ALTER TABLE penilaian_detail MODIFY COLUMN id BIGINT UNSIGNED NOT NULL, DROP PRIMARY KEY, DROP COLUMN id, ADD PRIMARY KEY (penilaian_id, kriteria_id)');

        Schema::table('penilaian_detail', function (Blueprint $table) {
            $table->dropUnique('uq_penilaian_detail_kriteria');
        });
    }
};
