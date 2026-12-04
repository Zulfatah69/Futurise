<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = [
        'festival_id',
        'karya_id',
        'lokasi_id',
        'jenis',
        'judul_sesi',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'urutan_tampil',
        'status',
        'is_tampil_publik',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'urutan_tampil' => 'integer',
            'is_tampil_publik' => 'boolean',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    public function karya(): BelongsTo
    {
        return $this->belongsTo(Karya::class, 'karya_id');
    }

    public function juri(): BelongsToMany
    {
        return $this->belongsToMany(
            Juri::class,
            'jadwal_juri',
            'jadwal_id',
            'juri_id'
        );
    }
}
