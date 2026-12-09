<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KaryaMitraHasil extends Model
{
    protected $table = 'karya_mitra_hasil';

    public const UPDATED_AT = null;

    protected $fillable = [
        'karya_mitra_id',
        'jenis',
        'judul',
        'deskripsi',
        'tanggal',
        'nilai',
        'bukti_file',
        'url_bukti',
        'tampil_publik',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'       => 'date',
            'nilai'         => 'decimal:2',
            'tampil_publik' => 'boolean',
            'created_at'    => 'datetime',
        ];
    }

    public function karyaMitra(): BelongsTo
    {
        return $this->belongsTo(KaryaMitra::class, 'karya_mitra_id');
    }
}
