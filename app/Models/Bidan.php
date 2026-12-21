<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'wilayah_kerja_id',
    'kelurahan_desa_id',
])]
class Bidan extends Model
{
    protected $table = 'bidan';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function wilayahKerja(): BelongsTo
    {
        return $this->belongsTo(WilayahKerja::class, 'wilayah_kerja_id');
    }

    public function kelurahanDesa(): BelongsTo
    {
        return $this->belongsTo(KelurahanDesa::class, 'kelurahan_desa_id');
    }
}
