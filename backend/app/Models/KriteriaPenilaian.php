<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KriteriaPenilaian extends Model
{
    protected $table = 'kriteria_penilaian';

    public $timestamps = false;

    protected $fillable = [
        'festival_id',
        'nama',
        'deskripsi',
        'bobot',
        'skor_min',
        'skor_maks',
        'urutan',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'skor_min' => 'decimal:2',
        'skor_maks' => 'decimal:2',
    ];

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class);
    }

    public function detailPenilaian(): HasMany
    {
        return $this->hasMany(
            PenilaianDetail::class,
            'kriteria_id'
        );
    }
}
