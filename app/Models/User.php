<?php

namespace App\Models;

use App\Enums\StatusKehamilanEnum;
use App\Enums\RoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Notifikasi;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'status',
    'wilayah_kerja_id',
])]

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatusEnum::class,
             'last_login_at' => 'datetime', 
        ];
    }

    public function wilayahKerja(): BelongsTo
    {
        return $this->belongsTo(WilayahKerja::class, 'wilayah_kerja_id');
    }


        public function superAdmin(): HasOne
    {
        return $this->hasOne(SuperAdmin::class, 'user_id');
    }



    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'user_id');
    }


    public function ibu(): HasOne
    {
        return $this->hasOne(Ibu::class, 'user_id');
    }

    public function bidan(): HasOne
    {
        return $this->hasOne(Bidan::class, 'user_id');
    }

    public function kader(): HasOne
    {
        return $this->hasOne(Kader::class, 'user_id');
    }

        /**
     * Tetapkan wilayah untuk bidan/kader.
     * Tabel bidan/kader adalah sumber utama; kolom users.wilayah_kerja_id
     * ikut diisi sebagai JEMBATAN dan dihapus di tahap C.
     */
    public function assignWilayah(int $wilayahId): void
    {
        if ($this->hasRole(RoleEnum::Bidan->value)) {
            $this->bidan()->updateOrCreate(
                [],
                ['wilayah_kerja_id' => $wilayahId]
            );
        } elseif ($this->hasRole(RoleEnum::Kader->value)) {
            $this->kader()->updateOrCreate(
                [],
                ['wilayah_kerja_id' => $wilayahId]
            );
        } else {
            throw new \LogicException(
                'Hanya Bidan dan Kader yang dapat diberikan wilayah kerja.'
            );
        }

        // Kolom jembatan sementara.
        $this->forceFill([
            'wilayah_kerja_id' => $wilayahId,
        ])->save();
    }


/**
 * Tetapkan Bidan/Kader ke satu Kelurahan/Desa.
 * wilayah_kerja_id tetap disimpan sementara sebagai jembatan
 * kompatibilitas dengan fitur lama.
 */
public function assignKelurahan(int $kelurahanDesaId, int $wilayahId): void
{
    if ($this->hasRole(RoleEnum::Bidan->value)) {
        $this->bidan()->updateOrCreate(
            [],
            [
                'kelurahan_desa_id' => $kelurahanDesaId,
                'wilayah_kerja_id' => $wilayahId,
            ]
        );
    } elseif ($this->hasRole(RoleEnum::Kader->value)) {
        $this->kader()->updateOrCreate(
            [],
            [
                'kelurahan_desa_id' => $kelurahanDesaId,
                'wilayah_kerja_id' => $wilayahId,
            ]
        );
    } else {
        throw new \LogicException(
            'Hanya Bidan dan Kader yang dapat diberikan wilayah kerja.'
        );
    }

    $this->forceFill([
        'wilayah_kerja_id' => $wilayahId,
    ])->save();
}


    /**
     * Bidan yang bertugas pada desa/wilayah yang sama.
     */
    public function bidanWilayah(): HasOne
    {
        return $this->hasOne(User::class, 'wilayah_kerja_id', 'wilayah_kerja_id')
            ->role(RoleEnum::Bidan->value);
    }

    /**
     * Kader yang bertugas pada desa/wilayah yang sama.
     */
    public function kaderWilayah(): HasOne
    {
        return $this->hasOne(User::class, 'wilayah_kerja_id', 'wilayah_kerja_id')
            ->role(RoleEnum::Kader->value);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleEnum::SuperAdmin->value);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleEnum::Admin->value);
    }

    /**
     * Wilayah yang dikelola Admin. Super Admin tidak dibatasi wilayah.
     */
    public function managedWilayahId(): ?int
    {
          return $this->admin?->wilayah_kerja_id;
    }

     /**
     * Puskesmas yang dikelola Admin.
     */
    public function managedPuskesmasId(): ?int
    {
        return $this->admin?->puskesmas_id;
    }

    public function isOrangTua(): bool
    {
        return $this->hasRole(RoleEnum::Ibu->value);
    }

    public function sedangHamil(): bool
{
    return $this->ibu?->sedangHamil() ?? false;
}

    /**
     * Tempat dan tanggal lahir (TTL).
     */
    public function ttl(): ?string
{
    return $this->ibu?->ttl();
}


public function notifications(): MorphMany
{
    return $this->morphMany(
        Notifikasi::class,
        'notifiable'
    )->latest();
}

    public function isActive(): bool
    {
        return $this->status === UserStatusEnum::Active;
    }

    /**
     * Role utama user (satu per user pada sistem SI-KIA).
     */
    public function primaryRole(): ?RoleEnum
    {
        $name = $this->getRoleNames()->first();

        return $name ? RoleEnum::tryFrom($name) : null;
    }

     
/**
 * Lepas Bidan/Kader dari penugasan wilayahnya.
 */
public function lepasWilayah(): void
{
    if ($this->hasRole(RoleEnum::Bidan->value)) {
        $this->bidan()->update([
            'wilayah_kerja_id' => null,
            'kelurahan_desa_id' => null,
        ]);
    } elseif ($this->hasRole(RoleEnum::Kader->value)) {
        $this->kader()->update([
            'wilayah_kerja_id' => null,
            'kelurahan_desa_id' => null,
        ]);
    }

    $this->forceFill([
        'wilayah_kerja_id' => null,
    ])->save();
}


}