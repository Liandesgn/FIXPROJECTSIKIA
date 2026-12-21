<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $jadwalTerdekat = collect();

        if ($puskesmasId) {

<<<<<<< Updated upstream
            // Jumlah Kelurahan/Desa pada Puskesmas Admin.
            $stats['kelurahan'] = DB::table('kelurahan_desa')
                ->where('puskesmas_id', $puskesmasId)
                ->count();
=======
           // Desa/Kelurahan yang sudah didaftarkan melalui Kelola Wilayah Super Admin.
            $daftarKelurahan = DB::table('wilayah_kerja as wk')
                ->join('kelurahan_desa as kd', 'kd.id', '=', 'wk.kelurahan_desa_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->select('kd.id', 'kd.nama_kelurahan_desa')
                ->distinct()
                ->orderBy('kd.nama_kelurahan_desa')
                ->pluck('kd.nama_kelurahan_desa', 'kd.id')
                ->all();
>>>>>>> Stashed changes

            // Jumlah Posyandu dihitung dari RW unik yang memiliki kegiatan.
            $stats['posyandu'] = DB::table('kegiatan_posyandu as kp')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'kp.id_wilayah')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereNotNull('kp.rw_id')
                ->distinct()
                ->count('kp.rw_id');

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
            $stats['kegiatan'] = DB::table('kegiatan_posyandu as kp')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'kp.id_wilayah')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            // Ambil pemeriksaan terbaru berdasarkan ID untuk setiap ibu.
            $pemeriksaanTerbaru = DB::table('pemeriksaan_ibu')
                ->selectRaw('MAX(id) as id')
                ->groupBy('ibu_id');

            // Jumlah ibu dengan tingkat risiko Tinggi pada pemeriksaan terbaru.
            $stats['ibu_risiko_tinggi'] = DB::table('pemeriksaan_ibu as pi')
                ->joinSub($pemeriksaanTerbaru, 'terbaru', function ($join) {
                    $join->on('terbaru.id', '=', 'pi.id');
                })
                ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereRaw('LOWER(TRIM(pi.tingkat_risiko)) = ?', ['tinggi'])
                ->distinct()
                ->count('i.id');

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

            // Jadwal Posyandu terdekat.
            $jadwalPosyandu = DB::table('jadwal as j')
                ->join('jadwal_posyandu as jp', 'jp.id_jadwal', '=', 'j.id_jadwal')
                ->join('kegiatan_posyandu as kp', 'kp.id', '=', 'jp.id_kegiatan')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'kp.id_wilayah')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereDate('j.tanggal', '>=', today())
                ->select([
                    'j.jenis_kegiatan',
                    'j.tanggal',
                    'j.waktu',
                    'j.lokasi',
                ])
                ->get()
                ->map(function ($item) {
                    return [
                        'jadwal' => $item->jenis_kegiatan ?: 'Kegiatan Posyandu',
                        'tanggal' => $item->tanggal,
                        'waktu' => $item->waktu,
                        'lokasi' => $item->lokasi ?: '-',
                    ];
                });

            // Jadwal Pemeriksaan Ibu Hamil terdekat.
            $jadwalPemeriksaan = DB::table('jadwal as j')
                ->join('jadwal_pemeriksaan as jp', 'jp.id_jadwal', '=', 'j.id_jadwal')
                ->leftJoin('wilayah_kerja as wk', 'wk.id', '=', 'jp.id_wilayah_kerja')
                ->leftJoin('kelurahan_desa as kd', 'kd.id', '=', 'jp.kelurahan_desa_id')
                ->whereDate('j.tanggal', '>=', today())
                ->where(function ($query) use ($puskesmasId) {
                    $query->where('wk.puskesmas_id', $puskesmasId)
                        ->orWhere('kd.puskesmas_id', $puskesmasId);
                })
                ->select([
                    'j.jenis_kegiatan',
                    'j.tanggal',
                    'j.waktu',
                    'j.lokasi',
                ])
                ->get()
                ->map(function ($item) {
                    return [
                        'jadwal' => $item->jenis_kegiatan ?: 'Pemeriksaan Ibu Hamil',
                        'tanggal' => $item->tanggal,
                        'waktu' => $item->waktu,
                        'lokasi' => $item->lokasi ?: '-',
                    ];
                });

            // Gabungkan kedua jenis jadwal dan urutkan berdasarkan tanggal.
            $jadwalTerdekat = $jadwalPosyandu
                ->concat($jadwalPemeriksaan)
                ->sortBy(function ($item) {
                    return Carbon::parse($item['tanggal'])->format('Y-m-d')
                        . ' ' . ($item['waktu'] ?? '00:00:00');
                })
                ->take(5)
                ->values();
        }

        return view('admin.dashboard', compact(
            'stats',
            'puskesmas',
            'perKelurahan',
            'jadwalTerdekat'
        ));
    }
}
