<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KaryaMitra extends Model
{
    protected $table = 'karya_mitra';

    protected $fillable = [
        'karya_id',
        'mitra_id',
        'peran',
        'ringkasan',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'persetujuan_mitra',
        'persetujuan_peserta',
        'tampil_publik',
        'kepemilikan_hki',
        'nomor_perjanjian',
        'dokumen_perjanjian',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'       => 'date',
            'tanggal_selesai'     => 'date',
            'persetujuan_mitra'   => 'boolean',
            'persetujuan_peserta' => 'boolean',
            'tampil_publik'       => 'boolean',
            'urutan'              => 'integer',
        ];
    }

    public function karya(): BelongsTo
    {
        return $this->belongsTo(Karya::class, 'karya_id');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function kontribusis(): HasMany
    {
        return $this->hasMany(KaryaMitraKontribusi::class, 'karya_mitra_id')->orderByDesc('tanggal');
    }

    public function hasils(): HasMany
    {
        return $this->hasMany(KaryaMitraHasil::class, 'karya_mitra_id')->orderByDesc('tanggal');
    }
}
