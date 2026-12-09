<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sponsor extends Model
{
    protected $table = 'sponsors';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'logo',
        'website_url',
        'tingkat',
        'urutan',
        'aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'aktif' => 'boolean',
    ];

    public function festivals(): BelongsToMany
    {
        return $this->belongsToMany(
            Festival::class,
            'festival_sponsor',
            'sponsor_id',
            'festival_id'
        )->withPivot('tingkat', 'urutan');
    }

    public function boothPenghunis(): HasMany
    {
        return $this->hasMany(BoothPenghuni::class, 'sponsor_id');
    }
}