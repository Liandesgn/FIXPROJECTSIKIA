<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\RoleEnum;
use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\Puskesmas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $hamil = StatusKehamilanEnum::Hamil->value;

        $stats = [
            'puskesmas' => Puskesmas::count(),
            'admin' => User::role(RoleEnum::Admin->value)->count(),
            'bidan' => User::role(RoleEnum::Bidan->value)->count(),
            'kader' => User::role(RoleEnum::Kader->value)->count(),
            'ibu' => Ibu::where('status_kehamilan', $hamil)->count(),
            'anak' => Anak::count(),
            'kegiatan' => KegiatanPosyandu::count(),

            // Ibu hamil dengan pemeriksaan terakhir berisiko tinggi
            // (definisi yang sama dengan grafik risiko kehamilan).
            'ibu_risiko_tinggi' => PemeriksaanIbu::query()
                ->terakhirPerIbu()
                ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_TINGGI)
                ->whereHas('ibu', fn ($q) => $q->where('status_kehamilan', $hamil))
                ->distinct()
                ->count('ibu_id'),
        ];

        // Periode grafik: bulan dan tahun berjalan.
        $awalBulan = now()->startOfMonth()->toDateString();
        $akhirBulan = now()->endOfMonth()->toDateString();
        $bulanGrafik = now()->translatedFormat('F Y');

        // Semua Puskesmas tampil, walau belum ada pemeriksaan.
        $daftarPuskesmas = Puskesmas::query()
            ->orderBy('nama_puskesmas')
            ->pluck('nama_puskesmas', 'id')
            ->all();

        // Pemeriksaan ibu HAMIL terbaru bulan ini (satu per ibu).
        $pemeriksaanIbu = DB::table('pemeriksaan_ibu as pi')
            ->join('ibu as i', 'i.id', '=', 'pi.ibu_id')
            ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
            ->where('i.status_kehamilan', $hamil)
            ->whereBetween('pi.tgl_pemeriksaan', [$awalBulan, $akhirBulan])
            ->whereRaw("
                pi.id = (
                    SELECT p2.id FROM pemeriksaan_ibu AS p2
                    WHERE p2.ibu_id = pi.ibu_id
                    AND p2.tgl_pemeriksaan BETWEEN ? AND ?
                    ORDER BY p2.tgl_pemeriksaan DESC, p2.id DESC
                    LIMIT 1
                )
            ", [$awalBulan, $akhirBulan])
            ->get(['wk.puskesmas_id', 'pi.tingkat_risiko']);

        // Pemeriksaan anak terbaru bulan ini (satu per anak).
        $pemeriksaanAnak = DB::table('pemeriksaan_posyandu as pp')
            ->join('anak as a', 'a.id', '=', 'pp.anak_id')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
            ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
            ->whereBetween('pp.tgl_pemeriksaan', [$awalBulan, $akhirBulan])
            ->whereRaw("
                pp.id = (
                    SELECT p2.id FROM pemeriksaan_posyandu AS p2
                    WHERE p2.anak_id = pp.anak_id
                    AND p2.tgl_pemeriksaan BETWEEN ? AND ?
                    ORDER BY p2.tgl_pemeriksaan DESC, p2.id DESC
                    LIMIT 1
                )
            ", [$awalBulan, $akhirBulan])
            ->get(['wk.puskesmas_id', 'pp.tingkat_risiko', 'pp.status_stunting']);

        $grafikRisikoIbuPuskesmas = $this->susunGrafik(
            $daftarPuskesmas,
            $pemeriksaanIbu->map(fn ($p) => [
                'kelompok_id' => $p->puskesmas_id,
                'nilai' => $this->nilaiRisiko($p->tingkat_risiko),
            ]),
            self::KATEGORI_RISIKO
        );

        $grafikRisikoAnakPuskesmas = $this->susunGrafik(
            $daftarPuskesmas,
            $pemeriksaanAnak->map(fn ($p) => [
                'kelompok_id' => $p->puskesmas_id,
                'nilai' => $this->nilaiRisiko($p->tingkat_risiko),
            ]),
            self::KATEGORI_RISIKO
        );

        $grafikStuntingPuskesmas = $this->susunGrafik(
            $daftarPuskesmas,
            $pemeriksaanAnak->map(fn ($p) => [
                'kelompok_id' => $p->puskesmas_id,
                'nilai' => $this->nilaiStunting($p->status_stunting, $p->tingkat_risiko),
            ]),
            self::KATEGORI_STUNTING
        );

        return view('superadmin.dashboard', compact(
            'stats',
            'bulanGrafik',
            'grafikRisikoIbuPuskesmas',
            'grafikRisikoAnakPuskesmas',
            'grafikStuntingPuskesmas'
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