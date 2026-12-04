<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class JadwalJuri extends Pivot
{
    protected $table = 'jadwal_juri';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'jadwal_id',
        'juri_id',
    ];
}
