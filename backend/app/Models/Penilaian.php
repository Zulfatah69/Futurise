<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Penilaian extends Model
{
    protected $table = 'penilaian';

    protected $fillable = [
        'karya_id',
        'juri_id',
        'tahap',
        'total_skor',
        'catatan',
        'status',
        'dinilai_pada',
    ];

    protected $casts = [
        'total_skor' => 'decimal:2',
        'dinilai_pada' => 'datetime',
    ];

    public function karya(): BelongsTo
    {
        return $this->belongsTo(Karya::class);
    }

    public function juri(): BelongsTo
    {
        return $this->belongsTo(Juri::class);
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PenilaianDetail::class, 'penilaian_id');
    }

    protected static function booted(): void
    {
        static::deleted(function (Penilaian $penilaian): void {
            $penilaian->syncKaryaSkorAkhir();
        });
    }

    /**
     * Menghitung total skor berdasarkan bobot setiap kriteria.
     * Sesuai spek web §13: nilai tiap kriteria = (skor / skor_maks) * bobot,
     * dinormalisasi ke skala 0-100 berdasarkan total bobot kriteria yang dinilai.
     */
    public function hitungTotalSkor(): void
    {
        $this->load('detail.kriteria');

        $totalBobot = 0.0;
        $totalNilaiBerbobot = 0.0;

        foreach ($this->detail as $detail) {
            $kriteria = $detail->kriteria;

            if (! $kriteria) {
                continue;
            }

            $bobot = (float) $kriteria->bobot;
            $maksimum = (float) $kriteria->skor_maks;
            $skor = (float) $detail->skor;

            if ($maksimum <= 0 || $bobot <= 0) {
                continue;
            }

            $persentase = ($skor / $maksimum) * 100;

            $totalNilaiBerbobot += $persentase * $bobot;
            $totalBobot += $bobot;
        }

        $this->total_skor = $totalBobot > 0
            ? round($totalNilaiBerbobot / $totalBobot, 2)
            : null;

        if ($this->status === 'final' && ! $this->dinilai_pada) {
            $this->dinilai_pada = Carbon::now();
        }

        if ($this->status === 'draft') {
            $this->dinilai_pada = null;
        }

        $this->saveQuietly();
        $this->syncKaryaSkorAkhir();
    }

    /**
     * Sinkronisasi nilai rata-rata penilaian final ke kolom karya.skor_akhir.
     */
    public function syncKaryaSkorAkhir(): void
    {
        if (! $this->karya_id) {
            return;
        }

        $rataRata = static::query()
            ->where('karya_id', $this->karya_id)
            ->where('status', 'final')
            ->whereNotNull('total_skor')
            ->avg('total_skor');

        Karya::query()
            ->whereKey($this->karya_id)
            ->update([
                'skor_akhir' => $rataRata !== null ? round((float) $rataRata, 2) : null,
            ]);
    }
}
