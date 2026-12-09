<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Festival extends Model
{
    use HasFactory;

    protected $table = 'festival';

    protected $fillable = [
        'nama',
        'slug',
        'edisi',
        'tahun',
        'tema',
        'tagline',
        'deskripsi',
        'penyelenggara',
        'format',
        'lokasi_utama',
        'tanggal_mulai',
        'tanggal_selesai',
        'zona_waktu',
        'logo',
        'banner',
        'website_url',
        'email_kontak',
        'aktif',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'aktif'           => 'boolean',
        'tahun'           => 'integer',
    ];

    /**
     * Scope query untuk festival yang sedang aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Relasi ke periode/tahapan festival.
     */
    public function periodes(): HasMany
    {
        return $this->hasMany(FestivalPeriode::class, 'festival_id')->orderBy('mulai');
    }

    /**
     * Relasi ke kategori lomba/karya festival.
     */
    public function kategoris(): HasMany
    {
        return $this->hasMany(FestivalKategori::class, 'festival_id')->orderBy('urutan');
    }

    /**
     * Relasi ke seluruh karya yang diajukan pada festival ini.
     */
    public function karyas(): HasMany
    {
        return $this->hasMany(Karya::class, 'festival_id');
    }

    /**
     * Relasi ke divisi kepanitiaan festival.
     */
    public function divisions(): HasMany
    {
        return $this->hasMany(DivisiPanitia::class, 'festival_id')->orderBy('urutan');
    }

    /**
     * Relasi ke penugasan panitia pada edisi festival ini.
     */
    public function committeeAssignments(): HasMany
    {
        return $this->hasMany(PanitiaFestival::class, 'festival_id');
    }

    /**
     * Relasi ke sponsor yang terdaftar pada festival ini.
     */
    public function sponsors(): BelongsToMany
    {
        return $this->belongsToMany(Sponsor::class, 'festival_sponsor', 'festival_id', 'sponsor_id')
            ->withPivot(['tingkat', 'urutan'])
            ->orderByPivot('urutan');
    }

    /**
     * Relasi ke mitra yang terdaftar pada festival ini.
     */
    public function mitras(): BelongsToMany
    {
        return $this->belongsToMany(Mitra::class, 'festival_mitra', 'festival_id', 'mitra_id')
            ->withPivot([
                'peran',
                'bentuk_kontribusi',
                'status',
                'tampil_publik',
                'urutan',
                'tanggal_mulai',
                'tanggal_selesai',
                'nomor_perjanjian',
                'dokumen_perjanjian',
                'catatan',
            ])
            ->orderByPivot('urutan');
    }

    public function lokasis(): HasMany
    {
        return $this->hasMany(Lokasi::class, 'festival_id');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'festival_id');
    }

    public function kriteriaPenilaians(): HasMany
    {
        return $this->hasMany(KriteriaPenilaian::class, 'festival_id')->orderBy('urutan');
    }

    public function boothZonas(): HasMany
    {
        return $this->hasMany(BoothZona::class, 'festival_id')->orderBy('urutan');
    }

    public function booths(): HasMany
    {
        return $this->hasMany(Booth::class, 'festival_id');
    }

    public function pengunjungFestivals(): HasMany
    {
        return $this->hasMany(PengunjungFestival::class, 'festival_id');
    }

    public function tagihans(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'festival_id');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'festival_id');
    }

    public function pengeluarans(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'festival_id');
    }

    public function dukunganInKinds(): HasMany
    {
        return $this->hasMany(DukunganInKind::class, 'festival_id');
    }
}
