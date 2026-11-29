<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\RoleEnum;
use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Bidan;
use App\Models\Ibu;
use App\Models\Kader;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use App\Models\Puskesmas;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | Statistik keseluruhan
        |--------------------------------------------------------------------------
        */

        $stats = [
            'puskesmas' => Puskesmas::count(),

            'admin' => User::role(RoleEnum::Admin->value)->count(),

            'bidan' => User::role(RoleEnum::Bidan->value)->count(),

            'kader' => User::role(RoleEnum::Kader->value)->count(),

            'ibu' => Ibu::where(
                'status_kehamilan',
                StatusKehamilanEnum::Hamil->value
            )->count(),

            'anak' => Anak::count(),

            'kegiatan' => KegiatanPosyandu::count(),

            // Khusus ibu hamil dengan pemeriksaan terakhir berisiko tinggi.
            'ibu_risiko_tinggi' => PemeriksaanIbu::query()
                ->terakhirPerIbu()
                ->where(
                    'tingkat_risiko',
                    PemeriksaanIbu::RISIKO_TINGGI
                )
                ->distinct()
                ->count('ibu_id'),
        ];

        /*
        |--------------------------------------------------------------------------
        | Perbandingan data setiap Puskesmas
        |--------------------------------------------------------------------------
        */

        $perbandinganPuskesmas = Puskesmas::query()
            ->with('kecamatan')
            ->orderBy('nama_puskesmas')
            ->get()
            ->map(function ($puskesmas) {

                // Ambil seluruh ID wilayah kerja milik Puskesmas.
                $wilayahIds = $puskesmas->wilayahKerja()
                    ->pluck('id');

                // Jumlah ibu hamil pada wilayah Puskesmas.
                $ibuHamil = Ibu::query()
                    ->whereIn('wilayah_kerja_id', $wilayahIds)
                    ->where(
                        'status_kehamilan',
                        StatusKehamilanEnum::Hamil->value
                    )
                    ->count();

                // Jumlah anak yang terdaftar melalui ibu pada wilayah tersebut.
                $anak = Anak::query()
                    ->whereHas('ibu', function ($query) use ($wilayahIds) {
                        $query->whereIn('wilayah_kerja_id', $wilayahIds);
                    })
                    ->count();

                // Jumlah bidan yang ditugaskan pada wilayah Puskesmas.
                $bidan = Bidan::query()
                    ->whereIn('wilayah_kerja_id', $wilayahIds)
                    ->count();

                // Jumlah kader yang ditugaskan pada wilayah Puskesmas.
                $kader = Kader::query()
                    ->whereIn('wilayah_kerja_id', $wilayahIds)
                    ->count();

                // Risiko tinggi dari pemeriksaan terakhir ibu.
                $risikoIbu = PemeriksaanIbu::query()
                    ->terakhirPerIbu()
                    ->where(
                        'tingkat_risiko',
                        PemeriksaanIbu::RISIKO_TINGGI
                    )
                    ->whereHas('ibu', function ($query) use ($wilayahIds) {
                        $query->whereIn('wilayah_kerja_id', $wilayahIds);
                    })
                    ->distinct()
                    ->count('ibu_id');

                // Risiko tinggi dari pemeriksaan terakhir anak.
                $risikoAnak = PemeriksaanPosyandu::query()
                    ->terakhirPerAnak()
                    ->where(
                        'tingkat_risiko',
                        PemeriksaanPosyandu::RISIKO_TINGGI
                    )
                    ->whereHas('anak.ibu', function ($query) use ($wilayahIds) {
                        $query->whereIn('wilayah_kerja_id', $wilayahIds);
                    })
                    ->distinct()
                    ->count('anak_id');

                // Gabungan risiko tinggi ibu dan anak.
                $puskesmas->ibu_hamil_count = $ibuHamil;
                $puskesmas->anak_count = $anak;
                $puskesmas->bidan_count = $bidan;
                $puskesmas->kader_count = $kader;
                $puskesmas->risiko_tinggi_count = $risikoIbu + $risikoAnak;

                return $puskesmas;
            });

        return view('superadmin.dashboard', compact(
            'stats',
            'perbandinganPuskesmas'
        ));
    }
}
