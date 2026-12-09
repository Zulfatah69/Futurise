<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MitraKontak extends Model
{
    protected $table = 'mitra_kontak';

    public $timestamps = false;

    protected $fillable = [
        'mitra_id',
        'nama',
        'jabatan',
        'email',
        'no_telepon',
        'is_utama',
    ];

    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }
}
