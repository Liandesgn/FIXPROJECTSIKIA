<?php

namespace App\Models;

use App\Models\PemeriksaanIbu;
use App\Enums\StatusKehamilanEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'wilayah_kerja_id',
    'nik',
    'tempat_lahir',
    'tgl_lahir',
    'status_kehamilan',
    'usia_kehamilan',
    'rt_id',
    'alamat_lengkap',
    'tanggal_pemeriksaan_awal',
    'hpl',
])]

class Ibu extends Model
{
    protected $table = 'ibu';

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
            'tanggal_pemeriksaan_awal' => 'date',
            'hpl' => 'date',
            'status_kehamilan' => StatusKehamilanEnum::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Ibu $ibu) {
            if (
                $ibu->status_kehamilan !== StatusKehamilanEnum::Hamil ||
                $ibu->usia_kehamilan === null
            ) {
                $ibu->tanggal_pemeriksaan_awal = null;

                return;
            }

            if (
                ! $ibu->exists ||
                $ibu->isDirty('usia_kehamilan') ||
                $ibu->tanggal_pemeriksaan_awal === null
            ) {
                $ibu->tanggal_pemeriksaan_awal = now()->toDateString();
            }
        });
    }

    public function getUsiaKehamilanSekarangAttribute(): ?int
    {
        if (! $this->sedangHamil() || $this->usia_kehamilan === null) {
            return null;
        }

        if (! $this->tanggal_pemeriksaan_awal) {
            return (int) $this->usia_kehamilan;
        }

        $hari = $this->tanggal_pemeriksaan_awal->copy()->startOfDay()
            ->diffInDays(now()->startOfDay());

        return (int) $this->usia_kehamilan + max(0, (int) floor($hari / 7));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function wilayahKerja(): BelongsTo
    {
        return $this->belongsTo(WilayahKerja::class, 'wilayah_kerja_id');
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class, 'rt_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(Anak::class, 'ibu_id');
    }
        public function pemeriksaanIbu(): HasMany
    {
        return $this->hasMany(PemeriksaanIbu::class, 'ibu_id');
    }

    public function sedangHamil(): bool
    {
        return $this->status_kehamilan === StatusKehamilanEnum::Hamil;
    }

    public function ttl(): ?string
    {
        if (! $this->tempat_lahir && ! $this->tgl_lahir) {
            return null;
        }

        return trim(
            ($this->tempat_lahir ?? '') . ', ' .
            ($this->tgl_lahir?->format('d-m-Y') ?? ''),
            ', '
        );
    }

        public function riwayatStatusKehamilan(): HasMany
    {
        return $this->hasMany(
            RiwayatStatusKehamilan::class,
            'id_ibu',
            'id'
        );
    }

   
   public function scopeVisibleTo(Builder $query, User $user): Builder
{
    if ($user->isSuperAdmin()) {
        return $query;
    }

    if ($user->isAdmin()) {
        $puskesmasId = $user->admin?->puskesmas_id;

        return $puskesmasId
            ? $query->whereHas('wilayahKerja', function ($wilayahQuery) use ($puskesmasId) {
                $wilayahQuery->where('puskesmas_id', $puskesmasId);
            })
            : $query->whereRaw('1 = 0');
    }

    if ($user->isOrangTua()) {
        return $query->where('user_id', $user->id);
    }

    $user->loadMissing(['bidan', 'kader']);

    $wilayahId = $user->bidan?->wilayah_kerja_id
        ?? $user->kader?->wilayah_kerja_id
        ?? $user->wilayah_kerja_id;

    // Bidan dan Kader melihat ibu dari semua RW dalam kelurahan/desa penugasannya.
    if ($user->hasRole('kader') || $user->hasRole('bidan')) {
        $kelurahanId = $wilayahId
            ? WilayahKerja::query()
                ->whereKey($wilayahId)
                ->value('kelurahan_desa_id')
            : null;

        return $kelurahanId
            ? $query->whereHas('rt.rw', function ($rwQuery) use ($kelurahanId) {
                $rwQuery->where('kelurahan_desa_id', $kelurahanId);
            })
            : $query->whereRaw('1 = 0');
    }

    return $wilayahId
        ? $query->where('wilayah_kerja_id', $wilayahId)
        : $query->whereRaw('1 = 0');
}

}
