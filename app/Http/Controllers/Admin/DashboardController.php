<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use App\Models\KegiatanPosyandu;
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

        // Periode grafik: bulan dan tahun berjalan.
        $awalBulan = now()->startOfMonth()->toDateString();
        $akhirBulan = now()->endOfMonth()->toDateString();
        $bulanGrafik = now()->translatedFormat('F Y');

        $grafikRisikoIbuPerKelurahan = [];
        $grafikRisikoAnakPerKelurahan = [];
        $grafikStuntingPerKelurahan = [];

        if ($puskesmasId) {
            $hamil = StatusKehamilanEnum::Hamil->value;

           // Desa/Kelurahan yang sudah didaftarkan melalui Kelola Wilayah Super Admin.
            $daftarKelurahan = DB::table('wilayah_kerja as wk')
                ->join('kelurahan_desa as kd', 'kd.id', '=', 'wk.kelurahan_desa_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->select('kd.id', 'kd.nama_kelurahan_desa')
                ->distinct()
                ->orderBy('kd.nama_kelurahan_desa')
                ->pluck('kd.nama_kelurahan_desa', 'kd.id')
                ->all();

            $stats['kelurahan'] = count($daftarKelurahan);

            $stats['posyandu'] = DB::table('jadwal_posyandu as jp')
                ->join('kegiatan_posyandu as kp', 'kp.id', '=', 'jp.id_kegiatan')
                ->join('rw as r', 'r.id', '=', 'kp.rw_id')
                ->join('kelurahan_desa as kd', 'kd.id', '=', 'r.kelurahan_desa_id')
                ->where('kd.puskesmas_id', $puskesmasId)
                ->distinct()
                ->count('r.nomor_rw');

            $stats['bidan'] = DB::table('bidan as b')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'b.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            $stats['kader'] = DB::table('kader as k')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'k.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            $stats['ibu_hamil'] = DB::table('ibu as i')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->where('i.status_kehamilan', $hamil)
                ->count();

            $stats['anak'] = DB::table('anak as a')
                ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->count();

            $stats['kegiatan'] = KegiatanPosyandu::query()
                ->where(function ($query) use ($puskesmasId) {
                    $query->whereHas('wilayah', fn ($w) => $w->where('puskesmas_id', $puskesmasId))
                        ->orWhereHas('rw.kelurahanDesa', fn ($k) => $k->where('puskesmas_id', $puskesmasId));
                })
                ->count();

            // Kartu "Ibu Risiko Tinggi": ibu hamil yang pemeriksaan terakhirnya berisiko tinggi
            // (definisi yang sama dengan grafik risiko kehamilan).
            $stats['ibu_risiko_tinggi'] = DB::table('pemeriksaan_ibu as pi')
                ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->where('i.status_kehamilan', $hamil)
                ->whereRaw('LOWER(TRIM(pi.tingkat_risiko)) = ?', ['tinggi'])
                ->whereRaw("
                    pi.id = (
                        SELECT pi2.id FROM pemeriksaan_ibu as pi2
                        WHERE pi2.ibu_id = pi.ibu_id
                        ORDER BY pi2.tgl_pemeriksaan DESC, pi2.id DESC
                        LIMIT 1
                    )
                ")
                ->count();

            // Pemeriksaan ibu HAMIL terbaru pada bulan berjalan (satu per ibu).
            $pemeriksaanIbu = DB::table('pemeriksaan_ibu as pi')
                ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->where('i.status_kehamilan', $hamil)
                ->whereBetween('pi.tgl_pemeriksaan', [$awalBulan, $akhirBulan])
                ->whereRaw("
                    pi.id = (
                        SELECT pi2.id FROM pemeriksaan_ibu as pi2
                        WHERE pi2.ibu_id = pi.ibu_id
                        AND pi2.tgl_pemeriksaan BETWEEN ? AND ?
                        ORDER BY pi2.tgl_pemeriksaan DESC, pi2.id DESC
                        LIMIT 1
                    )
                ", [$awalBulan, $akhirBulan])
                ->get(['wk.kelurahan_desa_id', 'pi.tingkat_risiko']);

            // Pemeriksaan anak terbaru pada bulan berjalan (satu per anak).
            $pemeriksaanAnak = DB::table('pemeriksaan_posyandu as pp')
                ->join('anak as a', 'a.id', '=', 'pp.anak_id')
                ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.puskesmas_id', $puskesmasId)
                ->whereBetween('pp.tgl_pemeriksaan', [$awalBulan, $akhirBulan])
                ->whereRaw("
                    pp.id = (
                        SELECT pp2.id FROM pemeriksaan_posyandu as pp2
                        WHERE pp2.anak_id = pp.anak_id
                        AND pp2.tgl_pemeriksaan BETWEEN ? AND ?
                        ORDER BY pp2.tgl_pemeriksaan DESC, pp2.id DESC
                        LIMIT 1
                    )
                ", [$awalBulan, $akhirBulan])
                ->get(['wk.kelurahan_desa_id', 'pp.tingkat_risiko', 'pp.status_stunting']);

            $grafikRisikoIbuPerKelurahan = $this->susunGrafik(
                $daftarKelurahan,
                $pemeriksaanIbu->map(fn ($p) => [
                    'kelompok_id' => $p->kelurahan_desa_id,
                    'nilai' => $this->nilaiRisiko($p->tingkat_risiko),
                ]),
                self::KATEGORI_RISIKO
            );

            $grafikRisikoAnakPerKelurahan = $this->susunGrafik(
                $daftarKelurahan,
                $pemeriksaanAnak->map(fn ($p) => [
                    'kelompok_id' => $p->kelurahan_desa_id,
                    'nilai' => $this->nilaiRisiko($p->tingkat_risiko),
                ]),
                self::KATEGORI_RISIKO
            );

            $grafikStuntingPerKelurahan = $this->susunGrafik(
                $daftarKelurahan,
                $pemeriksaanAnak->map(fn ($p) => [
                    'kelompok_id' => $p->kelurahan_desa_id,
                    'nilai' => $this->nilaiStunting($p->status_stunting, $p->tingkat_risiko),
                ]),
                self::KATEGORI_STUNTING
            );
        }

        return view('admin.dashboard', compact(
            'stats',
            'puskesmas',
            'bulanGrafik',
            'grafikRisikoIbuPerKelurahan',
            'grafikRisikoAnakPerKelurahan',
            'grafikStuntingPerKelurahan'
        ));
    }

    // ------------------------------------------------------------------
    // Hitungan grafik (dipakai hanya oleh dashboard ini)
    // ------------------------------------------------------------------

    /** nilai => label, dipakai untuk menyusun grafik. */
    private const KATEGORI_RISIKO = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
    ];

    private const KATEGORI_STUNTING = [
        'normal'        => 'Normal',
        'waspada'       => 'Normal (Waspada)',
        'pendek'        => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
    ];

    /** Rendah / sedang / tinggi, atau null bila kosong/tidak dikenal. */
    private function nilaiRisiko(?string $risiko): ?string
    {
        $risiko = strtolower(trim((string) $risiko));

        return array_key_exists($risiko, self::KATEGORI_RISIKO) ? $risiko : null;
    }

    /**
     * SATU aturan stunting untuk semua dashboard.
     * Status pendek/sangat pendek diambil apa adanya. Status normal dibagi dua:
     * risiko rendah = normal, selain itu = normal (waspada).
     */
    private function nilaiStunting(?string $status, ?string $risiko): ?string
    {
        $status = strtolower(trim((string) $status));
        $risiko = strtolower(trim((string) $risiko));

        return match (true) {
            $status === 'sangat_pendek'            => 'sangat_pendek',
            $status === 'pendek'                   => 'pendek',
            $status === 'normal' && $risiko === 'rendah' => 'normal',
            $status === 'normal'                   => 'waspada',
            default                                => null,
        };
    }

    /**
     * Susun data untuk grafik batang.
     *
     * @param iterable $kelompok       [id => nama]. Kelompok tanpa data tetap dikirim.
     * @param iterable $records        [['kelompok_id' => ..., 'nilai' => ...], ...]
     * @param array    $kategori       nilai => label
     * @param array    $statusTerakhir [id => nilai] (opsional, untuk lencana "Terakhir")
     */
    private function susunGrafik(iterable $kelompok, iterable $records, array $kategori, array $statusTerakhir = []): array
    {
        $hitung = [];
        foreach ($kelompok as $id => $nama) {
            $hitung[$id] = array_fill_keys(array_keys($kategori), 0);
        }

        foreach ($records as $row) {
            $id = $row['kelompok_id'] ?? null;
            $nilai = $row['nilai'] ?? null;

            if ($id !== null && $nilai !== null && isset($hitung[$id][$nilai])) {
                $hitung[$id][$nilai]++;
            }
        }

        $hasil = [];
        foreach ($kelompok as $id => $nama) {
            $jumlah = $hitung[$id];
            $total = array_sum($jumlah);

            // Persen bulat yang totalnya pasti 100 (metode sisa terbesar).
            $persen = array_fill_keys(array_keys($jumlah), 0);
            if ($total > 0) {
                $sisa = [];
                foreach ($jumlah as $k => $v) {
                    $mentah = $v / $total * 100;
                    $persen[$k] = (int) floor($mentah);
                    $sisa[$k] = $mentah - $persen[$k];
                }
                $kurang = 100 - array_sum($persen);
                arsort($sisa);
                foreach (array_keys($sisa) as $k) {
                    if ($kurang-- <= 0) break;
                    $persen[$k]++;
                }
            }

            $items = [];
            foreach ($kategori as $nilai => $label) {
                $items[] = [
                    'nilai'      => $nilai,
                    'label'      => $label,
                    'jumlah'     => $jumlah[$nilai],
                    'persentase' => $persen[$nilai],
                ];
            }

            $hasil[] = [
                'nama'     => $nama,
                'total'    => $total,
                'items'    => $items,
                'terakhir' => $statusTerakhir[$id] ?? null,
            ];
        }

        return $hasil;
    }
}