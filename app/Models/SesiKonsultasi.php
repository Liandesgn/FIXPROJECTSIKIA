<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiKonsultasi extends Model
{
    protected $table = 'sesi_konsultasi';

    protected $fillable = [
        'id_konsultasi',
        'tanggal_sesi',
        'status',
        'dibalas_at',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sesi' => 'date',
            'dibalas_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function konsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'id_konsultasi');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanKonsultasi::class, 'id_sesi');
    }
}
