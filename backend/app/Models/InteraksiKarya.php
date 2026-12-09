<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InteraksiKarya extends Model
{
    protected $table = 'interaksi_karya';

    public $timestamps = false;

    protected $fillable = [
        'pengunjung_festival_id',
        'karya_id',
        'jenis',
        'rating',
        'komentar',
        'status_moderasi',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function pengunjungFestival(): BelongsTo
    {
        return $this->belongsTo(
            PengunjungFestival::class,
            'pengunjung_festival_id'
        );
    }

    public function karya(): BelongsTo
    {
        return $this->belongsTo(Karya::class, 'karya_id');
    }
}
