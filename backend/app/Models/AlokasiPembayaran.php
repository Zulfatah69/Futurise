<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlokasiPembayaran extends Model
{
    protected $table = 'alokasi_pembayaran';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pembayaran_id',
        'tagihan_id',
        'jumlah_alokasi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_alokasi' => 'decimal:2',
            'created_at'     => 'datetime',
        ];
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }
}
