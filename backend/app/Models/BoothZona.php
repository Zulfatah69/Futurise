<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BoothZona extends Model
{
    protected $table = 'booth_zona';

    public $timestamps = false;

    protected $fillable = [
        'festival_id',
        'nama',
        'deskripsi',
        'lantai',
        'denah_file',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function booths(): HasMany
    {
        return $this->hasMany(Booth::class, 'zona_id');
    }

    public function kunjungans(): HasMany
    {
        return $this->hasMany(Kunjungan::class, 'zona_id');
    }
}
