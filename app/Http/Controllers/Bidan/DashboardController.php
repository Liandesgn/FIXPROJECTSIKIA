<?php

namespace App\Http\Controllers\Bidan;

use App\Models\Konsultasi;
use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('bidan.wilayahKerja');

        $wilayah = $user->bidan?->wilayahKerja;
        $wilayahId = $wilayah?->id;

        $stats = [
            'ibu_melahirkan' => 0,
            'ibu_hamil' => 0,
            'anak' => 0,
            'pemeriksaan_hari_ini' => 0,
            'ibu_risiko_tinggi' => 0,
            'kegiatan_posyandu' => 0,
            'konsultasi_menunggu' => 0,
        ];

        $jadwalTerdekat = collect();

        // Data awal grafik.
        $grafikIbu = [
            'normal' => 0,
            'sedang' => 0,
            'tinggi' => 0,
        ];

        $grafikAnak = [
            'normal' => 0,
            'waspada' => 0,
            'pendek' => 0,
            'sangat_pendek' => 0,
        ];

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

            // Pemeriksaan terakhir setiap ibu di wilayah Bidan.
            $pemeriksaanIbuTerakhir = PemeriksaanIbu::query()
                ->terakhirPerIbu()
                ->whereHas('ibu', function ($query) use ($wilayahId) {
                    $query->where('wilayah_kerja_id', $wilayahId);
                })
                ->get();

            // Grafik status risiko ibu berdasarkan pemeriksaan terakhir.
            $grafikIbu = [
                'normal' => $pemeriksaanIbuTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->tingkat_risiko) === 'normal')
                    ->count(),

                'sedang' => $pemeriksaanIbuTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->tingkat_risiko) === 'sedang')
                    ->count(),

                'tinggi' => $pemeriksaanIbuTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->tingkat_risiko) === 'tinggi')
                    ->count(),
            ];

            // Jumlah ibu dengan hasil pemeriksaan terakhir berisiko tinggi.
            $stats['ibu_risiko_tinggi'] = $grafikIbu['tinggi'];

            // Pemeriksaan terakhir setiap anak di wilayah Bidan.
            $pemeriksaanAnakTerakhir = PemeriksaanPosyandu::query()
                ->terakhirPerAnak()
                ->whereHas('anak.ibu', function ($query) use ($wilayahId) {
                    $query->where('wilayah_kerja_id', $wilayahId);
                })
                ->get();

            // Grafik status pertumbuhan anak berdasarkan pemeriksaan terakhir.
            $grafikAnak = [
                'normal' => $pemeriksaanAnakTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->status_stunting) === 'normal')
                    ->count(),

                'waspada' => $pemeriksaanAnakTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->status_stunting) === 'waspada')
                    ->count(),

                'pendek' => $pemeriksaanAnakTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->status_stunting) === 'pendek')
                    ->count(),

                'sangat_pendek' => $pemeriksaanAnakTerakhir
                    ->filter(fn ($item) => strtolower((string) $item->status_stunting) === 'sangat_pendek')
                    ->count(),
            ];

            // Jumlah kegiatan Posyandu hari ini di seluruh RW wilayah Bidan.
            $stats['kegiatan_posyandu'] = KegiatanPosyandu::query()
                ->whereHas('rw', function ($query) use ($wilayah) {
                    $query->where(
                        'kelurahan_desa_id',
                        $wilayah->kelurahan_desa_id
                    );
                })
                ->whereDate('tanggal', today())
                ->count();

            // Jumlah konsultasi yang menunggu balasan Bidan.
            $konsultasiMenunggu = Konsultasi::query()
                ->where('id_bidan', $user->bidan?->id)
                ->whereHas('ibu', function ($query) use ($wilayah) {
                    $query->whereHas('wilayahKerja', function ($wilayahQuery) use ($wilayah) {
                        $wilayahQuery->where(
                            'kelurahan_desa_id',
                            $wilayah->kelurahan_desa_id
                        );
                    });
                })
                ->with(['sesi.pesan'])
                ->get();

            $stats['konsultasi_menunggu'] = $konsultasiMenunggu
                ->filter(function ($konsultasi) {
                    $sesiAktif = $konsultasi->sesi
                        ->where('status', 'aktif')
                        ->sortByDesc('tanggal_sesi')
                        ->first();

                    if (!$sesiAktif) {
                        return false;
                    }

                    $pesanTerakhir = $sesiAktif->pesan
                        ->sortByDesc('created_at')
                        ->first();

                    return $pesanTerakhir
                        && $pesanTerakhir->pengirim === 'ibu'
                        && $pesanTerakhir->jenis !== 'otomatis';
                })
                ->count();

            // Jadwal Posyandu terdekat di wilayah Bidan.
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
        }

        return view('bidan.dashboard', [
            'user' => $user,
            'wilayah' => $wilayah,
            'stats' => $stats,
            'jadwalTerdekat' => $jadwalTerdekat,
            'grafikIbu' => $grafikIbu,
            'grafikAnak' => $grafikAnak,
        ]);
    }
}
