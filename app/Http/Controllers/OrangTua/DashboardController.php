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

        // Pemeriksaan Posyandu terakhir untuk setiap anak.
        $pemeriksaanAnakTerakhir = collect();

        if ($anakList->isNotEmpty()) {
            $pemeriksaanAnakTerakhir = PemeriksaanPosyandu::with('kegiatan')
                ->whereIn('anak_id', $anakList->pluck('id'))
                ->get()
                ->sortByDesc(function ($pemeriksaan) {
                    $tanggal = $pemeriksaan->kegiatan?->tanggal;

                    return ($tanggal?->format('Y-m-d') ?? '')
                        . '-'
                        . str_pad(
                            (string) $pemeriksaan->id,
                            12,
                            '0',
                            STR_PAD_LEFT
                        );
                })
                ->groupBy('anak_id')
                ->map(fn ($riwayat) => $riwayat->first());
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
        ]);
    }
}
