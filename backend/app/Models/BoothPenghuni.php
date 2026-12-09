<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoothPenghuni extends Model
{
    protected $table = 'booth_penghuni';

    public const UPDATED_AT = null;

    protected $fillable = [
        'booth_id',
        'karya_id',
        'sponsor_id',
        'mitra_id',
        'nama_tampil',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'status',
        'check_in_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'       => 'date',
            'check_in_pada' => 'datetime',
            'created_at'    => 'datetime',
        ];
    }

    public function booth(): BelongsTo
    {
        return $this->belongsTo(Booth::class, 'booth_id');
    }

    public function karya(): BelongsTo
    {
        return $this->belongsTo(Karya::class, 'karya_id');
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
