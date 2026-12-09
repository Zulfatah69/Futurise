<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengunjungFestival extends Model
{
    protected $table = 'pengunjung_festival';

    public $timestamps = false;

    protected $fillable = [
        'festival_id',
        'pengunjung_id',
        'kode_tiket',
        'jenis_tiket',
        'mode_hadir',
        'harga',
        'status_bayar',
        'status',
        'sumber_info',
        'terdaftar_pada',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'terdaftar_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PengunjungFestival $record): void {
            if (blank($record->kode_tiket)) {
                $record->kode_tiket = self::generateTicketCode();
            }

            if (blank($record->terdaftar_pada)) {
                $record->terdaftar_pada = now();
            }
        });
    }

    public static function generateTicketCode(): string
    {
        do {
            $code = 'FTR-' . strtoupper(bin2hex(random_bytes(5)));
        } while (static::where('kode_tiket', $code)->exists());

        return $code;
    }

    public function pengunjung(): BelongsTo
    {
        return $this->belongsTo(Pengunjung::class, 'pengunjung_id');
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class, 'festival_id');
    }

    public function kunjungan(): HasMany
    {
        return $this->hasMany(Kunjungan::class, 'pengunjung_festival_id');
    }

    public function interaksiKarya(): HasMany
    {
        return $this->hasMany(InteraksiKarya::class, 'pengunjung_festival_id');
    }
}
