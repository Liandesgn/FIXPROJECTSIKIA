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

        // Admin mengelola data berdasarkan Puskesmas.
        $puskesmasId = $user->managedPuskesmasId()
            ?? $user->admin?->puskesmas_id;

        $puskesmas = $puskesmasId
            ? DB::table('puskesmas')->where('id', $puskesmasId)->first()
            : null;

        // Nilai awal statistik.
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

        // Data awal grafik risiko kehamilan.
        $grafikRisikoIbu = [
            ['label' => 'Rendah', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Sedang', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Tinggi', 'jumlah' => 0, 'persentase' => 0],
        ];

        // Data awal grafik status stunting.
        $grafikStunting = [
            ['label' => 'Normal', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Normal (waspada)', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Pendek (stunting)', 'jumlah' => 0, 'persentase' => 0],
            ['label' => 'Sangat pendek (stunting berat)', 'jumlah' => 0, 'persentase' => 0],
        ];

        if ($puskesmasId) {

            // Jumlah Kelurahan/Desa pada Puskesmas Admin.
            $stats['kelurahan'] = DB::table('kelurahan_desa')
                ->where('puskesmas_id', $puskesmasId)
                ->count();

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
             * GRAFIK STATUS RISIKO KEHAMILAN
             *
             * Ambil satu pemeriksaan terbaru untuk setiap ibu.
             * Jika tanggal pemeriksaan sama, ID terbesar dianggap terbaru.
             */
            $pemeriksaanIbuTerbaru = DB::table('pemeriksaan_ibu as pi')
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

            foreach ($pemeriksaanIbuTerbaru as $pemeriksaan) {
                $risiko = strtolower(trim($pemeriksaan->tingkat_risiko ?? ''));

                foreach ($grafikRisikoIbu as &$kategori) {
                    if (strtolower($kategori['label']) === $risiko) {
                        $kategori['jumlah']++;
                        break;
                    }
                }
                unset($kategori);
            }

            // Hitung persentase risiko kehamilan.
            $totalIbuBerisiko = array_sum(array_column($grafikRisikoIbu, 'jumlah'));

            foreach ($grafikRisikoIbu as &$kategori) {
                $kategori['persentase'] = $totalIbuBerisiko > 0
                    ? round(($kategori['jumlah'] / $totalIbuBerisiko) * 100, 1)
                    : 0;
            }
            unset($kategori);

            // Statistik jumlah ibu dengan risiko tinggi mengikuti data terbaru.
            $stats['ibu_risiko_tinggi'] = collect($grafikRisikoIbu)
                ->firstWhere('label', 'Tinggi')['jumlah'] ?? 0;

            /*
             * GRAFIK STATUS STUNTING
             *
             * Ambil satu pemeriksaan terbaru untuk setiap anak.
             * Data anak dibatasi berdasarkan Puskesmas Admin.
             */
            $pemeriksaanAnakTerbaru = DB::table('pemeriksaan_posyandu as pp')
                ->join('anak as a', 'a.id', '=', 'pp.anak_id')
                ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereRaw("
                    pp.id = (
                        SELECT pp2.id
                        FROM pemeriksaan_posyandu as pp2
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
                $status = strtolower(trim($pemeriksaan->status_stunting ?? ''));
                $risiko = strtolower(trim($pemeriksaan->tingkat_risiko ?? ''));
                $zScore = $pemeriksaan->z_score_tbu;

                $indexKategori = null;

                // Normal: Z-score >= -1 dan risiko rendah.
                if (
                    $status === 'normal'
                    && $risiko === 'rendah'
                    && $zScore !== null
                    && (float) $zScore >= -1
                ) {
                    $indexKategori = 0;
                }

                // Normal (waspada): risiko sedang.
                // Ini juga mencakup kondisi TB tidak bertambah
                // yang sudah ditandai sebagai risiko sedang.
                elseif (
                    $status === 'normal'
                    && $risiko === 'sedang'
                ) {
                    $indexKategori = 1;
                }

                // Pendek (stunting).
                elseif (
                    $status === 'pendek'
                    && $risiko === 'tinggi'
                ) {
                    $indexKategori = 2;
                }

                // Sangat pendek (stunting berat).
                elseif (
                    $status === 'sangat_pendek'
                    && $risiko === 'tinggi'
                ) {
                    $indexKategori = 3;
                }

                if ($indexKategori !== null) {
                    $grafikStunting[$indexKategori]['jumlah']++;
                }
            }

            // Hitung persentase status stunting.
            $totalAnakDiperiksa = array_sum(array_column($grafikStunting, 'jumlah'));

            foreach ($grafikStunting as &$kategori) {
                $kategori['persentase'] = $totalAnakDiperiksa > 0
                    ? round(($kategori['jumlah'] / $totalAnakDiperiksa) * 100, 1)
                    : 0;
            }
            unset($kategori);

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
            'grafikRisikoIbu',
            'grafikStunting'
        ));
    }
}
