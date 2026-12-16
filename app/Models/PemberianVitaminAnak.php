<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemberianVitaminAnak extends Model
{
    protected $table = 'pemberian_vitamin_anak';

    protected $primaryKey = 'id';

    protected $fillable = [
        'anak_id',
        'id_jadwal_vitamin',
        'id_pemeriksaan',
        'periode',
        'tanggal_pemberian',
        'tempat_pemberian',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pemberian' => 'date',
        ];
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(Anak::class, 'anak_id');
    }

    public function jadwalVitamin(): BelongsTo
    {
        return $this->belongsTo(
            JadwalVitamin::class,
            'id_jadwal_vitamin',
            'id_jadwal_vitamin'
        );
    }

    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(
            PemeriksaanPosyandu::class,
            'id_pemeriksaan'
        );
    }
}
