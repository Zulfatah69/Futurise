<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kunjungan extends Model
{
    protected $table = 'kunjungan';

    public $timestamps = false;

    protected $fillable = [
        'pengunjung_festival_id',
        'zona_id',
        'jadwal_id',
        'waktu_masuk',
        'waktu_keluar',
        'metode',
    ];

    protected function casts(): array
    {
        return [
            'waktu_masuk'  => 'datetime',
            'waktu_keluar' => 'datetime',
        ];
    }

    public function pengunjungFestival(): BelongsTo
    {
        return $this->belongsTo(PengunjungFestival::class, 'pengunjung_festival_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(BoothZona::class, 'zona_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }
}
