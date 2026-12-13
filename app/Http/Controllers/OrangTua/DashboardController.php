<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load([
            'ibu.wilayahKerja',
            'ibu.anak',
            'ibu.rt.rw.kelurahanDesa',
            'wilayahKerja',
        ]);

        $profil = $user->ibu;

        $wilayah = $profil?->wilayahKerja
            ?? $user->wilayahKerja;

        $bidanWilayah = $wilayah?->bidan;
        $kaderWilayah = $wilayah?->kaders()->first();

        // Data anak milik orang tua.
        $anakList = $profil?->anak ?? collect();

        // Pemeriksaan ibu terakhir.
        $pemeriksaanIbuTerakhir = $profil
            ? PemeriksaanIbu::where('ibu_id', $profil->id)
                ->orderByDesc('tgl_pemeriksaan')
                ->orderByDesc('id')
                ->first()
            : null;

        // Data awal grafik risiko kehamilan.
        $grafikRisikoIbu = [
            ['label' => 'Rendah', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Sedang', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Tinggi', 'jumlah' => 0, 'persentase' => 0],
        ];

        // Menggunakan hasil pemeriksaan terakhir ibu.
        $risikoIbu = strtolower(
            $pemeriksaanIbuTerakhir?->tingkat_risiko ?? ''
        );

        foreach ($grafikRisikoIbu as $index => $item) {
            if (strtolower($item['label']) === $risikoIbu) {
                $grafikRisikoIbu[$index]['jumlah'] = 1;
                $grafikRisikoIbu[$index]['persentase'] = 100;
                break;
            }
        }

        // Data awal grafik status stunting anak.
        $grafikStunting = [
            ['label' => 'Normal', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Normal (waspada)', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Pendek (stunting)', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Sangat pendek (stunting berat)', 'jumlah' => 0, 'persentase' => 0],
        ];

        // Pemeriksaan terakhir untuk setiap anak.
        $pemeriksaanAnakTerakhir = collect();

        if ($anakList->isNotEmpty()) {
            $pemeriksaanAnakTerakhir = PemeriksaanPosyandu::query()
                ->whereIn('anak_id', $anakList->pluck('id'))
                ->orderByDesc('tgl_pemeriksaan')
                ->orderByDesc('id')
                ->get()
                ->groupBy('anak_id')
                ->map(fn ($riwayat) => $riwayat->first());
        }

        // Mengelompokkan hasil pemeriksaan terakhir setiap anak.
        foreach ($pemeriksaanAnakTerakhir as $pemeriksaan) {
            $status = strtolower($pemeriksaan->status_stunting ?? '');
            $risiko = strtolower($pemeriksaan->tingkat_risiko ?? '');
            $zScore = $pemeriksaan->z_score_tbu;

            $indexGrafik = null;

            if (
                $status === 'normal'
                && $risiko === 'rendah'
                && $zScore !== null
                && $zScore >= -1
            ) {
                $indexGrafik = 0;
            } elseif (
                $status === 'normal'
                && $risiko === 'sedang'
            ) {
                $indexGrafik = 1;
            } elseif (
                $status === 'pendek'
                && $risiko === 'tinggi'
            ) {
                $indexGrafik = 2;
            } elseif (
                $status === 'sangat_pendek'
                && $risiko === 'tinggi'
            ) {
                $indexGrafik = 3;
            }

            if ($indexGrafik !== null) {
                $grafikStunting[$indexGrafik]['jumlah']++;
            }
        }

        // Menghitung persentase status anak.
        $totalStunting = array_sum(
            array_column($grafikStunting, 'jumlah')
        );

        foreach ($grafikStunting as $index => $item) {
            $grafikStunting[$index]['persentase'] = $totalStunting > 0
                ? round(($item['jumlah'] / $totalStunting) * 100, 1)
                : 0;
        }

        // Jadwal terdekat mengikuti status kehamilan Ibu.
        $jadwalTerdekat = collect();

        $statusKehamilan = $profil?->status_kehamilan instanceof \BackedEnum
            ? $profil->status_kehamilan->value
            : $profil?->status_kehamilan;

        if ($profil) {

            // Ibu hamil: hanya jadwal Pemeriksaan Ibu Hamil.
            if ($statusKehamilan === 'hamil' && $profil->wilayah_kerja_id) {
                $jadwalTerdekat = Jadwal::query()
                    ->whereDate('tanggal', '>=', today())
                    ->whereHas('jadwalPemeriksaan', function ($query) use ($profil) {
                        $query->where(
                            'id_wilayah_kerja',
                            $profil->wilayah_kerja_id
                        );
                    })
                    ->with([
                        'jadwalPemeriksaan.bidan.user',
                    ])
                    ->orderBy('tanggal', 'asc')
                    ->orderBy('waktu', 'asc')
                    ->get();
            }

            // Ibu melahirkan: hanya jadwal Posyandu berdasarkan RW.
            if ($statusKehamilan === 'melahirkan') {
                $rwId = $profil->rt?->rw_id;

                if ($rwId) {
                    $jadwalTerdekat = Jadwal::query()
                        ->whereDate('tanggal', '>=', today())
                        ->whereHas(
                            'jadwalPosyandu.kegiatan',
                            function ($query) use ($rwId) {
                                $query->where('rw_id', $rwId);
                            }
                        )
                        ->with([
                            'jadwalPosyandu.kegiatan.rw',
                            'jadwalPosyandu.bidan.user',
                            'jadwalPosyandu.kader.user',
                        ])
                        ->orderBy('tanggal')
                        ->orderBy('waktu')
                        ->take(3)
                        ->get();
                }
            }
        }

        return view('orang-tua.dashboard', [
            'user' => $user,
            'bidanWilayah' => $bidanWilayah,
            'kaderWilayah' => $kaderWilayah,
            'anakList' => $anakList,
            'jadwalTerdekat' => $jadwalTerdekat,
            'pemeriksaanIbuTerakhir' => $pemeriksaanIbuTerakhir,
            'pemeriksaanAnakTerakhir' => $pemeriksaanAnakTerakhir,
            'grafikRisikoIbu' => $grafikRisikoIbu,
            'grafikStunting' => $grafikStunting,
        ]);
    }
}
