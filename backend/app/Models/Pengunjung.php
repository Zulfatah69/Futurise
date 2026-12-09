<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengunjung extends Model
{
    protected $table = 'pengunjung';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'no_telepon',
        'jenis_kelamin',
        'tahun_lahir',
        'kota',
        'provinsi',
        'jenis',
        'institusi',
        'minat',
        'setuju_syarat',
        'setuju_promosi',
        'email_terverifikasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tahun_lahir'              => 'integer',
            'setuju_syarat'            => 'boolean',
            'setuju_promosi'           => 'boolean',
            'email_terverifikasi_pada' => 'datetime',
        ];
    }

    public function festival(): HasMany
    {
        return $this->hasMany(PengunjungFestival::class, 'pengunjung_id');
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(PengunjungFestival::class, 'pengunjung_id');
    }
}
