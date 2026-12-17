<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('admin');

        // Admin hanya mengelola data dari Puskesmas miliknya.
        $puskesmasId = $user->managedPuskesmasId()
            ?? $user->admin?->puskesmas_id;

        $puskesmas = $puskesmasId
            ? DB::table('puskesmas')->where('id', $puskesmasId)->first()
            : null;

        $stats = [
            'kelurahan' => 0,
            'posyandu' => 0,
            'bidan' => 0,
            'kader' => 0,
            'ibu_hamil' => 0,
            'anak' => 0,
            'kegiatan' => 0,
            'ibu_risiko_tinggi' => 0,
        ];

        $perKelurahan = collect();

        // Periode grafik otomatis mengikuti bulan dan tahun sekarang.
        $awalBulan = now()->startOfMonth()->toDateString();
        $akhirBulan = now()->endOfMonth()->toDateString();
        $bulanGrafik = now()->translatedFormat('F Y');

        $grafikRisikoIbuPerKelurahan = [];
        $grafikRisikoAnakPerKelurahan = [];
        $grafikStuntingPerKelurahan = [];

        if ($puskesmasId) {

            // Daftar seluruh Kelurahan/Desa milik Puskesmas Admin.
            // Tetap ditampilkan meskipun belum memiliki pemeriksaan.
            $daftarKelurahan = DB::table('kelurahan_desa')
                ->where('puskesmas_id', $puskesmasId)
                ->select('id', 'nama_kelurahan_desa')
                ->orderBy('nama_kelurahan_desa')
                ->get();

            $stats['kelurahan'] = $daftarKelurahan->count();

            // Jumlah Posyandu dihitung dari RW unik yang memiliki kegiatan.
            $rwPosyandu = DB::table('jadwal_posyandu as jp')
                ->join('kegiatan_posyandu as kp', 'kp.id', '=', 'jp.id_kegiatan')
                ->join('rw as r', 'r.id', '=', 'kp.rw_id')
                ->join('kelurahan_desa as kd', 'kd.id', '=', 'r.kelurahan_desa_id')
                ->where('kd.puskesmas_id', $puskesmasId)
                ->select('r.nomor_rw')
                ->distinct()
                ->pluck('r.nomor_rw');

            $stats['posyandu'] = $rwPosyandu->count();

            // Jumlah Bidan.
            $stats['bidan'] = DB::table('bidan as b')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'b.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            // Jumlah Kader.
            $stats['kader'] = DB::table('kader as k')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'k.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            // Jumlah Ibu Hamil.
            $stats['ibu_hamil'] = DB::table('ibu as i')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->where('i.status_kehamilan', StatusKehamilanEnum::Hamil->value)
                ->count();

            // Jumlah Anak.
            $stats['anak'] = DB::table('anak as a')
                ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            // Jumlah seluruh kegiatan Posyandu.
            $stats['kegiatan'] = \App\Models\KegiatanPosyandu::query()
                ->where(function ($query) use ($puskesmasId) {
                    $query->whereHas('wilayah', function ($wilayah) use ($puskesmasId) {
                        $wilayah->where('puskesmas_id', $puskesmasId);
                    })
                    ->orWhereHas('rw.kelurahanDesa', function ($kelurahan) use ($puskesmasId) {
                        $kelurahan->where('puskesmas_id', $puskesmasId);
                    });
                })
                ->count();

            /*
             * KARTU IBU RISIKO TINGGI
             * Tetap menggunakan pemeriksaan terbaru sepanjang waktu,
             * agar perilaku kartu statistik sebelumnya tidak berubah.
             */
            $pemeriksaanIbuTerbaruSemua = DB::table('pemeriksaan_ibu as pi')
                ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereRaw("
                    pi.id = (
                        SELECT pi2.id
                        FROM pemeriksaan_ibu as pi2
                        WHERE pi2.ibu_id = pi.ibu_id
                        ORDER BY pi2.tgl_pemeriksaan DESC, pi2.id DESC
                        LIMIT 1
                    )
                ")
                ->select('pi.tingkat_risiko')
                ->get();

            $stats['ibu_risiko_tinggi'] = $pemeriksaanIbuTerbaruSemua
                ->filter(fn ($item) => strtolower(trim($item->tingkat_risiko ?? '')) === 'tinggi')
                ->count();

            /*
             * DATA PEMERIKSAAN IBU DALAM BULAN BERJALAN
             * Satu pemeriksaan terbaru untuk setiap ibu di bulan ini.
             */
            $pemeriksaanIbuBulanIni = DB::table('pemeriksaan_ibu as pi')
                ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereBetween('pi.tgl_pemeriksaan', [$awalBulan, $akhirBulan])
                ->whereRaw("
                    pi.id = (
                        SELECT pi2.id
                        FROM pemeriksaan_ibu as pi2
                        WHERE pi2.ibu_id = pi.ibu_id
                        AND pi2.tgl_pemeriksaan BETWEEN ? AND ?
                        ORDER BY pi2.tgl_pemeriksaan DESC, pi2.id DESC
                        LIMIT 1
                    )
                ", [$awalBulan, $akhirBulan])
                ->select([
                    'wk.kelurahan_desa_id',
                    'pi.tingkat_risiko',
                ])
                ->get();

            /*
             * DATA PEMERIKSAAN ANAK DALAM BULAN BERJALAN
             * Satu pemeriksaan terbaru untuk setiap anak di bulan ini.
             */
            $pemeriksaanAnakBulanIni = DB::table('pemeriksaan_posyandu as pp')
                ->join('anak as a', 'a.id', '=', 'pp.anak_id')
                ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereBetween('pp.tgl_pemeriksaan', [$awalBulan, $akhirBulan])
                ->whereRaw("
                    pp.id = (
                        SELECT pp2.id
                        FROM pemeriksaan_posyandu as pp2
                        WHERE pp2.anak_id = pp.anak_id
                        AND pp2.tgl_pemeriksaan BETWEEN ? AND ?
                        ORDER BY pp2.tgl_pemeriksaan DESC, pp2.id DESC
                        LIMIT 1
                    )
                ", [$awalBulan, $akhirBulan])
                ->select([
                    'wk.kelurahan_desa_id',
                    'pp.tingkat_risiko',
                    'pp.status_stunting',
                ])
                ->get();

            /*
             * Fungsi untuk menghitung jumlah dan persentase
             * setiap kategori pada masing-masing Kelurahan/Desa.
             */
            $buatGrafik = function ($data, array $kategori) use ($daftarKelurahan) {
                return $daftarKelurahan->map(function ($wilayah) use ($data, $kategori) {
                    $dataWilayah = $data->where(
                        'kelurahan_desa_id',
                        $wilayah->id
                    );

                    $total = 0;
                    $items = [];

                    foreach ($kategori as $nilai => $label) {
                        $jumlah = $dataWilayah
                            ->filter(function ($item) use ($nilai) {
                                return strtolower(trim($item->kategori ?? '')) === $nilai;
                            })
                            ->count();

                        $total += $jumlah;

                        $items[] = [
                            'nilai' => $nilai,
                            'label' => $label,
                            'jumlah' => $jumlah,
                        ];
                    }

                    foreach ($items as &$item) {
                        $item['persentase'] = $total > 0
                            ? round(($item['jumlah'] / $total) * 100, 1)
                            : 0;
                    }
                    unset($item);

                    return [
                        'nama_kelurahan_desa' => $wilayah->nama_kelurahan_desa,
                        'total' => $total,
                        'items' => $items,
                    ];
                })->values()->all();
            };

            // Siapkan data risiko ibu.
            $dataRisikoIbu = $pemeriksaanIbuBulanIni->map(function ($item) {
                return (object) [
                    'kelurahan_desa_id' => $item->kelurahan_desa_id,
                    'kategori' => $item->tingkat_risiko,
                ];
            });

            $grafikRisikoIbuPerKelurahan = $buatGrafik(
                $dataRisikoIbu,
                [
                    'rendah' => 'Rendah',
                    'sedang' => 'Sedang',
                    'tinggi' => 'Tinggi',
                ]
            );

            // Siapkan data risiko anak.
            $dataRisikoAnak = $pemeriksaanAnakBulanIni->map(function ($item) {
                return (object) [
                    'kelurahan_desa_id' => $item->kelurahan_desa_id,
                    'kategori' => $item->tingkat_risiko,
                ];
            });

            $grafikRisikoAnakPerKelurahan = $buatGrafik(
                $dataRisikoAnak,
                [
                    'rendah' => 'Rendah',
                    'sedang' => 'Sedang',
                    'tinggi' => 'Tinggi',
                ]
            );

            // Siapkan data status stunting anak.
            $dataStuntingAnak = $pemeriksaanAnakBulanIni->map(function ($item) {
                return (object) [
                    'kelurahan_desa_id' => $item->kelurahan_desa_id,
                    'kategori' => $item->status_stunting,
                ];
            });

          // Kategori stunting dibentuk dari status_stunting dan tingkat_risiko.
$dataStuntingAnak = $pemeriksaanAnakBulanIni->map(function ($item) {
    $status = strtolower(trim($item->status_stunting ?? ''));
    $risiko = strtolower(trim($item->tingkat_risiko ?? ''));

    $kategori = match (true) {
        $status === 'normal' && $risiko === 'rendah' => 'normal',
        $status === 'normal' && $risiko === 'sedang' => 'normal_waspada',
        $status === 'pendek' && $risiko === 'tinggi' => 'pendek',
        $status === 'sangat_pendek' && $risiko === 'tinggi' => 'sangat_pendek',
        default => null,
    };

    return (object) [
        'kelurahan_desa_id' => $item->kelurahan_desa_id,
        'kategori' => $kategori,
    ];
})->filter(fn ($item) => $item->kategori !== null);

$grafikStuntingPerKelurahan = $buatGrafik(
    $dataStuntingAnak,
    [
        'normal' => 'Normal',
        'normal_waspada' => 'Normal (Waspada)',
        'pendek' => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
    ]
);

            // Perbandingan jumlah Ibu Hamil dan Anak per Kelurahan/Desa.
            $perKelurahan = DB::table('kelurahan_desa as kd')
                ->where('kd.puskesmas_id', $puskesmasId)
                ->select([
                    'kd.id',
                    'kd.nama_kelurahan_desa',
                ])
                ->selectSub(function ($query) use ($puskesmasId) {
                    $query->from('ibu as i')
                        ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                        ->whereColumn('wk.kelurahan_desa_id', 'kd.id')
                        ->where('wk.puskesmas_id', $puskesmasId)
                        ->where('i.status_kehamilan', StatusKehamilanEnum::Hamil->value)
                        ->selectRaw('COUNT(DISTINCT i.id)');
                }, 'jumlah_ibu_hamil')
                ->selectSub(function ($query) use ($puskesmasId) {
                    $query->from('anak as a')
                        ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                        ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                        ->whereColumn('wk.kelurahan_desa_id', 'kd.id')
                        ->where('wk.puskesmas_id', $puskesmasId)
                        ->selectRaw('COUNT(DISTINCT a.id)');
                }, 'jumlah_anak')
                ->orderBy('kd.nama_kelurahan_desa')
                ->get();
        }

        return view('admin.dashboard', compact(
            'stats',
            'puskesmas',
            'perKelurahan',
            'bulanGrafik',
            'grafikRisikoIbuPerKelurahan',
            'grafikRisikoAnakPerKelurahan',
            'grafikStuntingPerKelurahan'
        ));
    }
}
