<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Menampilkan jadwal sesuai status kehamilan dan wilayah tempat tinggal Ibu.
     */
    public function index(Request $request): View
    {
        $ibu = $request->user()
            ->ibu()
            ->with(['rt.rw.kelurahanDesa'])
            ->first();

        $jadwalPemeriksaan = collect();
        $jadwalPosyandu = collect();

        if ($ibu) {
            // Ambil nilai string dari Enum status kehamilan.
            $statusKehamilan = $ibu->status_kehamilan?->value;

            // Ibu HAMIL hanya melihat jadwal Pemeriksaan Ibu Hamil.
            if ($statusKehamilan === 'hamil' && $ibu->wilayah_kerja_id) {
                $jadwalPemeriksaan = Jadwal::query()
                    ->whereBetween('tanggal', [
    today()->subDays(30)->toDateString(),
    today()->copy()->addDays(3)->toDateString(),
])
                    ->whereHas('jadwalPemeriksaan', function ($query) use ($ibu) {
                        $query->where(
                            'id_wilayah_kerja',
                            $ibu->wilayah_kerja_id
                        );
                    })
                    ->with([
                        'jadwalPemeriksaan.wilayahKerja.kelurahanDesa',
                        'jadwalPemeriksaan.bidan.user',
                    ])
                    ->orderBy('tanggal')
                    ->orderBy('waktu')
                    ->get();
            }

            // Ibu MELAHIRKAN hanya melihat jadwal Posyandu.
            if ($statusKehamilan === 'melahirkan') {
                $rwId = $ibu->rt?->rw_id;

                if ($rwId) {
                    $jadwalPosyandu = Jadwal::query()
                        ->whereBetween('tanggal', [
                                today()->subDays(30)->toDateString(),
                                today()->copy()->addDays(3)->toDateString(),
                            ])
                        ->whereHas(
                            'jadwalPosyandu.kegiatan',
                            function ($query) use ($rwId) {
                                $query->where('rw_id', $rwId);
                            }
                        )
                        ->with([
                            'jadwalPosyandu.kegiatan.rw.kelurahanDesa',
                            'jadwalPosyandu.bidan.user',
                            'jadwalPosyandu.kader.user',
                        ])
                        ->orderBy('tanggal')
                        ->orderBy('waktu')
                        ->get();
                }
            }
        }

        return view('orang-tua.jadwal.index', [
            'ibu' => $ibu,
            'jadwalPemeriksaan' => $jadwalPemeriksaan,
            'jadwalPosyandu' => $jadwalPosyandu,
        ]);
    }
}
