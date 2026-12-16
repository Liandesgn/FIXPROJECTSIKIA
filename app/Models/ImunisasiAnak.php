<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ImunisasiAnak extends Model
{
    protected $table = 'imunisasi_anak';

    protected $primaryKey = 'id_imunisasi';

    protected $fillable = [
        'anak_id',
        'id_pemeriksaan',
        'id_jadwal_imunisasi',
        'tanggal_pemberian',
        'tempat_pemberian',
    ];

    protected $casts = [
        'tanggal_pemberian' => 'date',
    ];

    public function anak()
    {
        return $this->belongsTo(Anak::class, 'anak_id');
    }

    public function pemeriksaan()
    {
        return $this->belongsTo(
            PemeriksaanPosyandu::class,
            'id_pemeriksaan'
        );
    }

    public function jadwalImunisasi()
    {
        return $this->belongsTo(
            JadwalImunisasi::class,
            'id_jadwal_imunisasi'
        );
    }
}