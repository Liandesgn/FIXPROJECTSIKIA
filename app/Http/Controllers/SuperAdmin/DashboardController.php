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
        | Periode grafik: bulan dan tahun berjalan
        |--------------------------------------------------------------------------
        */

        $awalBulan = now()->startOfMonth()->toDateString();
        $akhirBulan = now()->endOfMonth()->toDateString();

        $bulanGrafik = now()->translatedFormat('F Y');

        /*
        |--------------------------------------------------------------------------
        | Perbandingan data setiap Puskesmas
        |--------------------------------------------------------------------------
        */

        $perbandinganPuskesmas = Puskesmas::query()
            ->with('kecamatan')
            ->orderBy('nama_puskesmas')
            ->get()
            ->map(function ($puskesmas) use ($awalBulan, $akhirBulan) {

                // Ambil ID wilayah kerja milik Puskesmas.
                $wilayahIds = $puskesmas->wilayahKerja()
                    ->pluck('id');

                // Jumlah ibu hamil saat ini.
                $ibuHamil = Ibu::query()
                    ->whereIn('wilayah_kerja_id', $wilayahIds)
                    ->where(
                        'status_kehamilan',
                        StatusKehamilanEnum::Hamil->value
                    )
                    ->count();

                // Jumlah anak yang terdaftar pada Puskesmas.
                $anak = Anak::query()
                    ->whereHas('ibu', function ($query) use ($wilayahIds) {
                        $query->whereIn('wilayah_kerja_id', $wilayahIds);
                    })
                    ->count();

                // Jumlah bidan.
                $bidan = Bidan::query()
                    ->whereIn('wilayah_kerja_id', $wilayahIds)
                    ->count();

                // Jumlah kader.
                $kader = Kader::query()
                    ->whereIn('wilayah_kerja_id', $wilayahIds)
                    ->count();

                /*
                |--------------------------------------------------------------------------
                | Pemeriksaan anak terakhir dalam bulan berjalan
                |--------------------------------------------------------------------------
                */

                $pemeriksaanAnak = PemeriksaanPosyandu::query()
                    ->whereBetween('pemeriksaan_posyandu.tgl_pemeriksaan', [
                        $awalBulan,
                        $akhirBulan,
                    ])
                    ->whereHas('anak.ibu', function ($query) use ($wilayahIds) {
                        $query->whereIn('wilayah_kerja_id', $wilayahIds);
                    })
                    ->whereRaw(
                        'pemeriksaan_posyandu.id = (
                            SELECT p2.id
                            FROM pemeriksaan_posyandu AS p2
                            WHERE p2.anak_id = pemeriksaan_posyandu.anak_id
                            AND p2.tgl_pemeriksaan BETWEEN ? AND ?
                            ORDER BY p2.tgl_pemeriksaan DESC, p2.id DESC
                            LIMIT 1
                        )',
                        [$awalBulan, $akhirBulan]
                    )
                    ->get([
                        'status_stunting',
                        'tingkat_risiko',
                    ]);

                $totalAnakDiperiksa = $pemeriksaanAnak->count();

                // Normal dengan risiko rendah.
                $anakNormal = $pemeriksaanAnak
                    ->where('status_stunting', 'normal')
                    ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_RENDAH)
                    ->count();

                // Normal dengan risiko sedang (Normal/Waspada).
                $anakWaspada = $pemeriksaanAnak
                    ->where('status_stunting', 'normal')
                    ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_SEDANG)
                    ->count();

                // Status pendek.
                $anakPendek = $pemeriksaanAnak
                    ->where('status_stunting', PemeriksaanPosyandu::STUNTING_PENDEK)
                    ->count();

                // Status sangat pendek.
                $anakSangatPendek = $pemeriksaanAnak
                    ->where('status_stunting', PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK)
                    ->count();

                /*
                |--------------------------------------------------------------------------
                | Pemeriksaan ibu terakhir dalam bulan berjalan
                |--------------------------------------------------------------------------
                */

                $pemeriksaanIbu = PemeriksaanIbu::query()
                    ->whereBetween('pemeriksaan_ibu.tgl_pemeriksaan', [
                        $awalBulan,
                        $akhirBulan,
                    ])
                    ->whereHas('ibu', function ($query) use ($wilayahIds) {
                        $query->whereIn('wilayah_kerja_id', $wilayahIds)
                            ->where(
                                'status_kehamilan',
                                StatusKehamilanEnum::Hamil->value
                            );
                    })
                    ->whereRaw(
                        'pemeriksaan_ibu.id = (
                            SELECT p2.id
                            FROM pemeriksaan_ibu AS p2
                            WHERE p2.ibu_id = pemeriksaan_ibu.ibu_id
                            AND p2.tgl_pemeriksaan BETWEEN ? AND ?
                            ORDER BY p2.tgl_pemeriksaan DESC, p2.id DESC
                            LIMIT 1
                        )',
                        [$awalBulan, $akhirBulan]
                    )
                    ->get(['tingkat_risiko']);

                $totalIbuDiperiksa = $pemeriksaanIbu->count();

                $ibuRisikoRendah = $pemeriksaanIbu
                    ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_RENDAH)
                    ->count();

                $ibuRisikoSedang = $pemeriksaanIbu
                    ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_SEDANG)
                    ->count();

                $ibuRisikoTinggi = $pemeriksaanIbu
                    ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_TINGGI)
                    ->count();

                // Mengubah jumlah menjadi persentase.
                $persentase = function ($jumlah, $total) {
                    return $total > 0
                        ? round(($jumlah / $total) * 100, 1)
                        : 0;
                };

                // Data grafik anak.
                $puskesmas->grafik_anak = [
                    'total' => $totalAnakDiperiksa,
                    'normal' => $persentase($anakNormal, $totalAnakDiperiksa),
                    'waspada' => $persentase($anakWaspada, $totalAnakDiperiksa),
                    'pendek' => $persentase($anakPendek, $totalAnakDiperiksa),
                    'sangat_pendek' => $persentase($anakSangatPendek, $totalAnakDiperiksa),
                ];

                // Data grafik ibu hamil.
                $puskesmas->grafik_ibu = [
                    'total' => $totalIbuDiperiksa,
                    'rendah' => $persentase($ibuRisikoRendah, $totalIbuDiperiksa),
                    'sedang' => $persentase($ibuRisikoSedang, $totalIbuDiperiksa),
                    'tinggi' => $persentase($ibuRisikoTinggi, $totalIbuDiperiksa),
                ];

                // Data ringkasan Puskesmas yang sudah ada.
                $puskesmas->ibu_hamil_count = $ibuHamil;
                $puskesmas->anak_count = $anak;
                $puskesmas->bidan_count = $bidan;
                $puskesmas->kader_count = $kader;

                return $puskesmas;
            });

        return view('superadmin.dashboard', compact(
            'stats',
            'perbandinganPuskesmas',
            'bulanGrafik'
        ));
    }
}
