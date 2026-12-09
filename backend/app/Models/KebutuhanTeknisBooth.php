<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KebutuhanTeknisBooth extends Model
{
    protected $table = 'kebutuhan_teknis_booth';

    protected $fillable = [
        'booth_id',
        'booth_penghuni_id',
        'perangkat',
        'jumlah',
        'daya_watt',
        'butuh_internet',
        'area_demo',
        'kebutuhan_khusus',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'         => 'integer',
            'daya_watt'      => 'integer',
            'butuh_internet' => 'boolean',
        ];
    }

    public function booth(): BelongsTo
    {
        return $this->belongsTo(Booth::class, 'booth_id');
    }

    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(BoothPenghuni::class, 'booth_penghuni_id');
    }
}
