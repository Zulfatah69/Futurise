<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lokasi extends Model
{
    protected $table = 'lokasi';

    public $timestamps = false;

    protected $fillable = [
        'festival_id',
        'nama',
        'tipe',
        'gedung_area',
        'kapasitas',
        'url_virtual',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'lokasi_id');
    }

    public function booths(): HasMany
    {
        return $this->hasMany(Booth::class, 'lokasi_id');
    }
}
