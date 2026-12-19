<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anak extends Model
{
    protected $table = 'anak';

    protected $fillable = [
        'ibu_id',
        'nik_anak',
        'nama_anak',
        'tempat_lahir',
        'tgl_lahir',
        'jenis_kelamin',
        'nama_ayah',
        'vaksin',
        'vitamin'
    ];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
        ];
    }

    /**
     * Setiap anak terhubung dengan satu data ibu.
     */
    public function ibu(): BelongsTo
    {
        return $this->belongsTo(Ibu::class);
    }

    /**
     * Anak mengikuti cakupan akses data ibunya.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->whereHas(
            'ibu',
            fn (Builder $ibuQuery) => $ibuQuery->visibleTo($user)
        );
    }
        /**
     * Setiap anak memiliki banyak riwayat pemeriksaan Posyandu.
     */
    public function pemeriksaanPosyandu(): HasMany
    {
        return $this->hasMany(
            PemeriksaanPosyandu::class,
            'anak_id',
            'id'
        );
    }

    public function imunisasiAnak(): HasMany
    {
        return $this->hasMany(ImunisasiAnak::class, 'anak_id', 'id');
    }

    public function pemberianVitaminAnak(): HasMany
    {
        return $this->hasMany(PemberianVitaminAnak::class, 'anak_id', 'id');
    }
}