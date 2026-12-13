<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanPosyandu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load([
            'kader.wilayahKerja',
            'wilayahKerja',
        ]);

        // Wilayah kerja Kader.
        $wilayah = $user->kader?->wilayahKerja
            ?? $user->wilayahKerja;

        // Cakupan Kader berdasarkan kelurahan/desa.
        $kelurahanDesaId = $wilayah?->kelurahan_desa_id;

        $stats = [
            'posyandu' => 0,
            'pengukuran' => 0,
        ];

        $jadwalTerdekat = collect();
        $notifikasiTerbaru = collect();
        

        // Data awal grafik.
        $grafikRisikoIbu = [
            ['label' => 'Rendah', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Sedang', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Tinggi', 'jumlah' => 0, 'persentase' => 0],
        ];

        $grafikStunting = [
            ['label' => 'Normal', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Normal (waspada)', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Pendek (stunting)', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Sangat pendek (stunting berat)', 'jumlah' => 0, 'persentase' => 0],
        ];

        if ($kelurahanDesaId) {

            // Jumlah seluruh kegiatan Posyandu di wilayah Kader.
            $stats['posyandu'] = KegiatanPosyandu::query()
                ->whereHas('rw', function ($query) use ($kelurahanDesaId) {
                    $query->where(
                        'kelurahan_desa_id',
                        $kelurahanDesaId
                    );
                })
                ->count();

            // Jumlah anak unik yang diukur pada bulan berjalan.
            $stats['pengukuran'] = PemeriksaanPosyandu::query()
                ->whereBetween('tgl_pemeriksaan', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ])
                ->whereHas('kegiatan.rw', function ($query) use ($kelurahanDesaId) {
                    $query->where(
                        'kelurahan_desa_id',
                        $kelurahanDesaId
                    );
                })
                ->distinct()
                ->count('anak_id');

                // Jadwal Posyandu mendatang di wilayah Kader.
                $jadwalTerdekat = KegiatanPosyandu::query()
                    ->with('rw')
                    ->whereHas('rw', function ($query) use ($kelurahanDesaId) {
                        $query->where('kelurahan_desa_id', $kelurahanDesaId);
                    })
                    ->whereDate('tanggal', '>=', today())
                    ->orderBy('tanggal')
                    ->orderBy('waktu')
                    ->limit(5)
                    ->get();
            /*
             * GRAFIK RISIKO KEHAMILAN
             * Mengambil pemeriksaan terbaru setiap ibu.
             */
            $pemeriksaanIbuTerbaru = DB::table('pemeriksaan_ibu as pi')
                ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
                ->whereRaw("
                    pi.id = (
                        SELECT pi2.id
                        FROM pemeriksaan_ibu pi2
                        WHERE pi2.ibu_id = pi.ibu_id
                        ORDER BY pi2.tgl_pemeriksaan DESC, pi2.id DESC
                        LIMIT 1
                    )
                ")
                ->select('pi.tingkat_risiko')
                ->get();

            foreach ($pemeriksaanIbuTerbaru as $pemeriksaan) {
                foreach ($grafikRisikoIbu as $index => $item) {
                    if ($item['label'] === ucfirst(strtolower($pemeriksaan->tingkat_risiko ?? ''))) {
                        $grafikRisikoIbu[$index]['jumlah']++;
                        break;
                    }
                }
            }

            $totalRisikoIbu = array_sum(array_column($grafikRisikoIbu, 'jumlah'));

            foreach ($grafikRisikoIbu as $index => $item) {
                $grafikRisikoIbu[$index]['persentase'] = $totalRisikoIbu > 0
                    ? round(($item['jumlah'] / $totalRisikoIbu) * 100, 1)
                    : 0;
            }

            /*
             * GRAFIK STATUS STUNTING ANAK
             * Mengambil pemeriksaan terbaru setiap anak.
             */
            $pemeriksaanAnakTerbaru = DB::table('pemeriksaan_posyandu as pp')
                ->join('anak as a', 'a.id', '=', 'pp.anak_id')
                ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
                ->whereRaw("
                    pp.id = (
                        SELECT pp2.id
                        FROM pemeriksaan_posyandu pp2
                        WHERE pp2.anak_id = pp.anak_id
                        ORDER BY pp2.tgl_pemeriksaan DESC, pp2.id DESC
                        LIMIT 1
                    )
                ")
                ->select([
                    'pp.status_stunting',
                    'pp.tingkat_risiko',
                    'pp.z_score_tbu',
                ])
                ->get();

            foreach ($pemeriksaanAnakTerbaru as $pemeriksaan) {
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

            $totalStunting = array_sum(array_column($grafikStunting, 'jumlah'));

            foreach ($grafikStunting as $index => $item) {
                $grafikStunting[$index]['persentase'] = $totalStunting > 0
                    ? round(($item['jumlah'] / $totalStunting) * 100, 1)
                    : 0;
            }

            // Notifikasi pemeriksaan anak yang perlu perhatian.
            // Hanya tampil untuk H, H-1, dan H-3.
            $notifikasiTerbaru = PemeriksaanPosyandu::query()
                ->with([
                    'anak.ibu.user',
                    'kegiatan',
                ])
                ->whereIn('tingkat_risiko', ['sedang', 'tinggi'])
                ->whereIn('tgl_pemeriksaan', [
                    today()->toDateString(),
                    today()->copy()->subDays(1)->toDateString(),
                    today()->copy()->subDays(3)->toDateString(),
                ])
                ->whereHas('kegiatan.rw', function ($query) use ($kelurahanDesaId) {
                    $query->where(
                        'kelurahan_desa_id',
                        $kelurahanDesaId
                    );
                })
                ->orderByDesc('tgl_pemeriksaan')
                ->orderByDesc('id')
                ->limit(5)
                ->get();
        }

       return view('kader.dashboard', [
    'user' => $user,
    'wilayah' => $wilayah,
    'stats' => $stats,
    'jadwalTerdekat' => $jadwalTerdekat,
    'grafikRisikoIbu' => $grafikRisikoIbu,
    'grafikStunting' => $grafikStunting,
]);
    }
}
