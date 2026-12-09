<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    protected $fillable = [
        'festival_id',
        'kategori',
        'deskripsi',
        'vendor',
        'jumlah',
        'tanggal',
        'bukti_pengeluaran',
        'status',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'  => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
