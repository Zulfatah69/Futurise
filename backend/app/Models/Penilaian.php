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

    /**
     * Menghitung total skor berdasarkan bobot setiap kriteria.
     * Skor setiap kriteria dinormalisasi ke rentang 0-100.
     */
    public function hitungTotalSkor(): void
    {
        $this->load('detail.kriteria');

        $totalBobot = 0;
        $totalNilaiBerbobot = 0;

        foreach ($this->detail as $detail) {
            $kriteria = $detail->kriteria;

            if (! $kriteria) {
                continue;
            }

            $bobot = (float) $kriteria->bobot;
            $minimum = (float) $kriteria->skor_min;
            $maksimum = (float) $kriteria->skor_maks;
            $skor = (float) $detail->skor;

            if ($maksimum <= $minimum || $bobot <= 0) {
                continue;
            }

            $nilaiNormalisasi = (($skor - $minimum) / ($maksimum - $minimum)) * 100;

            $totalNilaiBerbobot += $nilaiNormalisasi * $bobot;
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
    }
}
