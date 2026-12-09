<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mitra extends Model
{
    protected $table = 'mitra';

    protected $fillable = [
        'nama',
        'slug',
        'jenis',
        'deskripsi',
        'logo',
        'website_url',
        'media_sosial',
        'alamat',
        'kota',
        'provinsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
             'aktif' => 'boolean',
             'media_sosial' => 'array',
        ];
    }

    public function festivals(): BelongsToMany
    {
        return $this->belongsToMany(
            Festival::class,
            'festival_mitra',
            'mitra_id',
            'festival_id'
        )->withPivot([
            'peran',
            'bentuk_kontribusi',
            'status',
            'tampil_publik',
            'urutan',
            'tanggal_mulai',
            'tanggal_selesai',
            'nomor_perjanjian',
            'dokumen_perjanjian',
            'catatan',
        ]);
    }

    public function kontaks(): HasMany
    {
        return $this->hasMany(MitraKontak::class, 'mitra_id')->orderByDesc('is_utama');
    }

    public function boothPenghunis(): HasMany
    {
        return $this->hasMany(BoothPenghuni::class, 'mitra_id');
    }

    public function karyaMitras(): HasMany
    {
        return $this->hasMany(KaryaMitra::class, 'mitra_id')->orderBy('urutan');
    }
}
