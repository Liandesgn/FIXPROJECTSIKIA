<?php

namespace App\Support;

use App\Models\User;

class NotifikasiQuery
{
    // Mengambil notifikasi yang belum dibaca untuk angka lonceng.
    public static function belumDibaca(User $user)
    {
        return $user->unreadNotifications()
            ->where(function ($query) {
                $query->whereNull('data->kategori_jadwal')
                    ->orWhereNotIn('data->kategori_jadwal', ['pemeriksaan', 'posyandu'])
                    ->orWhereNull('data->tanggal')
                    ->orWhereDate('data->tanggal', '>=', today());
            });
    }

    // Mengambil notifikasi yang masih boleh ditampilkan.
    public static function ditampilkan(User $user)
    {
        return $user->notifications()
            ->where(function ($query) {
                // Notifikasi biasa hanya ditampilkan jika belum dibaca.
                $query->where(function ($q) {
                    $q->whereNull('read_at')
                        ->where(function ($jenis) {
                            $jenis->whereNull('data->kategori_jadwal')
                                ->orWhereNotIn('data->kategori_jadwal', ['pemeriksaan', 'posyandu']);
                        });
                })

                // Notifikasi jadwal tetap ditampilkan sampai hari H.
                ->orWhere(function ($q) {
                    $q->whereIn('data->kategori_jadwal', ['pemeriksaan', 'posyandu'])
                        ->whereNotNull('data->tanggal')
                        ->whereDate('data->tanggal', '>=', today());
                });
            });
    }

    // Mengambil notifikasi biasa yang belum dibaca.
    public static function notifikasiBiasaBelumDibaca(User $user)
    {
        return $user->unreadNotifications()
            ->where(function ($query) {
                $query->whereNull('data->kategori_jadwal')
                    ->orWhereNotIn('data->kategori_jadwal', ['pemeriksaan', 'posyandu']);
            });
    }
}
