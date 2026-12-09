<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KaryaMitraKontribusi extends Model
{
    protected $table = 'karya_mitra_kontribusi';

    public $timestamps = false;

    protected $fillable = [
        'karya_mitra_id',
        'jenis',
        'deskripsi',
        'nilai',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'nilai'   => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function karyaMitra(): BelongsTo
    {
        return $this->belongsTo(KaryaMitra::class, 'karya_mitra_id');
    }
}
