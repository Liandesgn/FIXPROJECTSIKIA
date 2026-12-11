<?php

namespace App\Http\Controllers\Bidan;

use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('bidan.wilayahKerja');

        $wilayah = $user->bidan?->wilayahKerja;
        $wilayahId = $wilayah?->id;

        // Nilai awal statistik dashboard.
        $stats = [
            'ibu_melahirkan' => 0,
            'ibu_hamil' => 0,
            'anak' => 0,
            'pemeriksaan_hari_ini' => 0,
            'ibu_risiko_tinggi' => 0,
            'kegiatan_posyandu' => 0,
            'konsultasi_menunggu' => 0,
        ];

        $notifikasiTerbaru = collect();
        $jadwalTerdekat = collect();

        // Mengambil data sesuai wilayah tugas Bidan.
        if ($wilayahId) {
            $ibuQuery = Ibu::query()
                ->where('wilayah_kerja_id', $wilayahId);

            // Jumlah ibu yang sudah melahirkan.
            $stats['ibu_melahirkan'] = (clone $ibuQuery)
                ->where(
                    'status_kehamilan',
                    StatusKehamilanEnum::Melahirkan->value
                )
                ->count();

            // Jumlah ibu yang masih hamil.
            $stats['ibu_hamil'] = (clone $ibuQuery)
                ->where(
                    'status_kehamilan',
                    StatusKehamilanEnum::Hamil->value
                )
                ->count();

            // Jumlah anak di wilayah tugas Bidan.
            $stats['anak'] = Anak::query()
                ->whereHas('ibu', function ($query) use ($wilayahId) {
                    $query->where('wilayah_kerja_id', $wilayahId);
                })
                ->count();

            // Jumlah pemeriksaan ibu pada hari ini.
            $stats['pemeriksaan_hari_ini'] = PemeriksaanIbu::query()
                ->whereDate('tgl_pemeriksaan', today())
                ->whereHas('ibu', function ($query) use ($wilayahId) {
                    $query->where('wilayah_kerja_id', $wilayahId);
                })
                ->count();

            // Jumlah ibu dengan hasil pemeriksaan terakhir berisiko tinggi.
            $stats['ibu_risiko_tinggi'] = PemeriksaanIbu::query()
                ->terakhirPerIbu()
                ->where('tingkat_risiko', 'tinggi')
                ->whereHas('ibu', function ($query) use ($wilayahId) {
                    $query->where('wilayah_kerja_id', $wilayahId);
                })
                ->distinct()
                ->count('ibu_id');

        // Jumlah seluruh kegiatan Posyandu di semua RW desa tempat Bidan bertugas.
        $stats['kegiatan_posyandu'] = KegiatanPosyandu::query()
            ->whereHas('rw', function ($query) use ($wilayah) {
                $query->where(
                    'kelurahan_desa_id',
                    $wilayah->kelurahan_desa_id
                );
            })
            ->whereBetween('tanggal', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->count();

        // Sementara 0 karena fitur konsultasi belum tersedia.
        $stats['konsultasi_menunggu'] = 0;

        // Jadwal Posyandu terdekat di semua RW desa tempat Bidan bertugas.
        $jadwalTerdekat = KegiatanPosyandu::query()
            ->with(['wilayah', 'rw.kelurahanDesa'])
            ->whereHas('rw', function ($query) use ($wilayah) {
                $query->where(
                    'kelurahan_desa_id',
                    $wilayah->kelurahan_desa_id
                );
            })
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('waktu')
            ->limit(5)
            ->get();

            // Notifikasi hanya untuk ibu dengan risiko tinggi.
            // Mengambil pemeriksaan terakhir setiap ibu agar tidak
            // menampilkan pemeriksaan lama yang sudah berubah status.
            $notifikasiTerbaru = PemeriksaanIbu::query()
                ->terakhirPerIbu()
                ->with(['ibu.user'])
                ->where('tingkat_risiko', 'tinggi')
                ->whereHas('ibu', function ($query) use ($wilayahId) {
                    $query->where('wilayah_kerja_id', $wilayahId);
                })
                ->orderByDesc('tgl_pemeriksaan')
                ->limit(5)
                ->get();
        }

        return view('bidan.dashboard', [
            'user' => $user,
            'wilayah' => $wilayah,
            'stats' => $stats,
            'jadwalTerdekat' => $jadwalTerdekat,
            'notifikasiTerbaru' => $notifikasiTerbaru,
        ]);
    }
}