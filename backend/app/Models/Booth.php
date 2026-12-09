<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booth extends Model
{
    protected $table = 'booth';

    protected $fillable = [
        'festival_id',
        'zona_id',
        'lokasi_id',
        'kode',
        'tipe',
        'panjang_m',
        'lebar_m',
        'pos_x',
        'pos_y',
        'listrik_watt',
        'ada_internet',
        'fasilitas',
        'url_virtual',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'panjang_m' => 'decimal:2',
            'lebar_m' => 'decimal:2',
            'pos_x' => 'decimal:2',
            'pos_y' => 'decimal:2',
            'listrik_watt' => 'integer',
            'ada_internet' => 'boolean',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(BoothZona::class, 'zona_id');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    public function penghunis(): HasMany
    {
        return $this->hasMany(BoothPenghuni::class, 'booth_id');
    }

    public function kebutuhanTeknis(): HasMany
    {
        return $this->hasMany(KebutuhanTeknisBooth::class, 'booth_id');
    }
}
