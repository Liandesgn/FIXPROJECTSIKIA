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
class Kader extends Model
{
    protected $table = 'kader';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function wilayahKerja(): BelongsTo
    {
        return $this->belongsTo(WilayahKerja::class, 'wilayah_kerja_id');
    }
<<<<<<< Updated upstream
}
=======

    public function kelurahanDesa(): BelongsTo
    {
        return $this->belongsTo(KelurahanDesa::class, 'kelurahan_desa_id');
    }

    // Satu Kader dapat ditugaskan ke banyak jadwal Posyandu.
    public function jadwalPosyandus(): BelongsToMany
    {
        return $this->belongsToMany(
            JadwalPosyandu::class,
            'jadwal_posyandu_kader',
            'id_kader',
            'id_jadwal_posyandu'
        )->withTimestamps();
    }
}
>>>>>>> Stashed changes
