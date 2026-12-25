<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Rw;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Menampilkan jadwal pemeriksaan ibu hamil dan jadwal Posyandu
     * sesuai bidan dan wilayah kerjanya.
     */
 
public function index(Request $request): View
{
    $user = $request->user();

    $bidan = $user->bidan()
        ->with('wilayahKerja.kelurahanDesa')
        ->firstOrFail();

    $wilayah = $bidan->wilayahKerja;
    $kelurahanDesaId = $wilayah?->kelurahan_desa_id;

    $jadwalPemeriksaan = collect();
    $jadwalPosyandu = collect();
    $riwayatPosyandu = collect();
    $daftarRw = collect();

    if ($kelurahanDesaId) {

        // Daftar RW hanya dari wilayah kerja Bidan.
        $daftarRw = Rw::where('kelurahan_desa_id', $kelurahanDesaId)
            ->orderBy('nomor_rw')
            ->get();

        // Batas jadwal: 30 hari terakhir sampai 3 hari ke depan.
        $tanggalMulai = today()->subDays(30)->toDateString();
        $tanggalAkhir = today()->copy()->addDays(3)->toDateString();

        // Jadwal Pemeriksaan Ibu Hamil.
        $jadwalPemeriksaan = Jadwal::with([
            'jadwalPemeriksaan.bidan.user',
            'jadwalPemeriksaan.wilayahKerja.kelurahanDesa',
        ])
            ->whereHas('jadwalPemeriksaan', function ($query) use ($bidan) {
                $query->where('id_bidan', $bidan->id);
            })
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
            ->orderBy('tanggal')
            ->orderBy('waktu')
            ->get();

        // Jadwal Posyandu.
        $jadwalPosyandu = Jadwal::with([
            'jadwalPosyandu.kegiatan.rw.kelurahanDesa',
            'jadwalPosyandu.kegiatan.rt',
            'jadwalPosyandu.bidan.user',
            'jadwalPosyandu.kader.user',
        ])
            ->whereHas(
                'jadwalPosyandu.kegiatan.rw',
                function ($query) use ($kelurahanDesaId) {
                    $query->where(
                        'kelurahan_desa_id',
                        $kelurahanDesaId
                    );
                }
            )
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
            ->orderBy('tanggal')
            ->orderBy('waktu')
            ->get();
    }

    return view('bidan.jadwal.index', [
        'bidan' => $bidan,
        'wilayah' => $wilayah,
        'jadwalPemeriksaan' => $jadwalPemeriksaan,
        'jadwalPosyandu' => $jadwalPosyandu,
        'riwayatPosyandu' => $riwayatPosyandu,
        'daftarRw' => $daftarRw,
    ]);
}

}
