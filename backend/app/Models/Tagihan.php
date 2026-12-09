<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    protected $table = 'tagihan';

    protected $fillable = [
        'festival_id',
        'nomor_tagihan',
        'peserta_id',
        'sponsor_id',
        'mitra_id',
        'nama_pembayar',
        'kategori',
        'deskripsi',
        'jumlah_tagihan',
        'total_terbayar',
        'jatuh_tempo',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_tagihan' => 'decimal:2',
            'total_terbayar' => 'decimal:2',
            'jatuh_tempo'    => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tagihan $tagihan): void {
            if (blank($tagihan->nomor_tagihan)) {
                $tagihan->nomor_tagihan = self::generateInvoiceNumber();
            }
        });
    }

    public static function generateInvoiceNumber(): string
    {
        do {
            $number = 'INV-' . now()->format('Ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (static::where('nomor_tagihan', $number)->exists());

        return $number;
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class, 'peserta_id');
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class, 'sponsor_id');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function alokasis(): HasMany
    {
        return $this->hasMany(AlokasiPembayaran::class, 'tagihan_id')->orderByDesc('created_at');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_id');
    }
}
