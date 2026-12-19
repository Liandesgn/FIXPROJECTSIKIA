<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanKonsultasi extends Model
{
    protected $table = 'pesan_konsultasi';

    protected $fillable = [
        'id_konsultasi',
        'id_sesi',
        'pengirim',
        'isi',
        'jenis',
        'dibaca_at',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_at' => 'datetime',
        ];
    }

    public function konsultasi(): BelongsTo
    {
        return $this->belongsTo(Konsultasi::class, 'id_konsultasi');
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiKonsultasi::class, 'id_sesi');
    }
}
