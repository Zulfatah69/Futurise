<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'festival_id',
        'tagihan_id',
        'nomor_referensi',
        'nama_pengirim',
        'metode',
        'jumlah_bayar',
        'tanggal_bayar',
        'bukti_bayar',
        'status',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar'      => 'decimal:2',
            'tanggal_bayar'     => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function alokasis(): HasMany
    {
        return $this->hasMany(AlokasiPembayaran::class, 'pembayaran_id');
    }
}
