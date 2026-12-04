<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


class Juri extends Model
{
    protected $table = 'juri';

    public $timestamps = false;

    protected $fillable = [
        'nama_lengkap',
        'email',
        'institusi',
        'bidang_keahlian',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'juri_id');
    }

    public function jadwal(): BelongsToMany
    {
        return $this->belongsToMany(
            Jadwal::class,
            'jadwal_juri',
            'juri_id',
            'jadwal_id'
        );
    }
        public function jadwals(): BelongsToMany
    {
        return $this->belongsToMany(
            Jadwal::class,
            'jadwal_juri',
            'juri_id',
            'jadwal_id'
        );
    }
}
