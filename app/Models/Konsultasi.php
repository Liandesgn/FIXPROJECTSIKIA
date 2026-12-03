<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Konsultasi extends Model
{
    protected $table = 'konsultasi';

    protected $fillable = [
        'id_ibu',
        'id_bidan',
    ];

    public function ibu(): BelongsTo
    {
        return $this->belongsTo(Ibu::class, 'id_ibu');
    }

    public function bidan(): BelongsTo
    {
        return $this->belongsTo(Bidan::class, 'id_bidan');
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(SesiKonsultasi::class, 'id_konsultasi');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanKonsultasi::class, 'id_konsultasi');
    }
}
