<?php

namespace App\Support;

use App\Models\User;

class NotifikasiQuery
{
    /**
     * Query notifikasi belum dibaca yang masih ditampilkan.
     */
    public static function belumDibaca(User $user)
    {
        return $user->unreadNotifications()
            ->where(function ($query) {
                $query->whereNull('data->kategori_jadwal')
                    ->orWhereNotIn('data->kategori_jadwal', [
                        'pemeriksaan',
                        'posyandu',
                    ])
                    ->orWhereNull('data->tanggal')
                    ->orWhereDate('data->tanggal', '>=', today());
            });
    }
}
