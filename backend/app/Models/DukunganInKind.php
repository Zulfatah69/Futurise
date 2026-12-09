<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DukunganInKind extends Model
{
    protected $table = 'dukungan_in_kind';

    protected $fillable = [
        'festival_id',
        'sponsor_id',
        'mitra_id',
        'nama_pemberi',
        'jenis_dukungan',
        'deskripsi',
        'estimasi_nilai',
        'tanggal_terima',
        'status',
        'bukti_serah_terima',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_nilai' => 'decimal:2',
            'tanggal_terima' => 'date',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class, 'sponsor_id');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }
}
