<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianDetail extends Model
{
    protected $table = 'penilaian_detail';

    public $timestamps = false;

    protected $fillable = [
        'penilaian_id',
        'kriteria_id',
        'skor',
        'komentar',
    ];

    protected $casts = [
        'skor' => 'decimal:2',
    ];

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class);
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(
            KriteriaPenilaian::class,
            'kriteria_id'
        );
    }
}
