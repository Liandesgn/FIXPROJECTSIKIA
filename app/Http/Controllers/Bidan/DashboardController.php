<?php

namespace App\Http\Controllers\Bidan;

use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\Jadwal;
use App\Models\Konsultasi;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('bidan.wilayahKerja');

        $wilayah = $user->bidan?->wilayahKerja;

        // Cakupan Bidan = satu kelurahan/desa (semua RW di dalamnya),
        // sama dengan cakupan jadwal dan Kader.
        $desaId = $wilayah?->kelurahan_desa_id;

        $stats = [
            'ibu_melahirkan' => 0,
            'ibu_hamil' => 0,
            'anak' => 0,
            'pemeriksaan_hari_ini' => 0,
            'ibu_risiko_tinggi' => 0,
            'kegiatan_posyandu' => 0,
            'konsultasi_menunggu' => 0,
        ];

        $jadwalTerdekat = collect();
        $jadwalPemeriksaan = collect();
        $grafikRisikoIbuPerRw = [];
        $grafikRisikoAnakPerRw = [];
        $grafikStuntingPerRw = [];

        if ($desaId) {
            $diDesa = fn ($q) => $q->where('kelurahan_desa_id', $desaId);

            $ibuQuery = Ibu::query()->whereHas('wilayahKerja', $diDesa);

            $stats['ibu_melahirkan'] = (clone $ibuQuery)
                ->where('status_kehamilan', StatusKehamilanEnum::Melahirkan->value)
                ->count();

            $stats['ibu_hamil'] = (clone $ibuQuery)
                ->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)
                ->count();

            $stats['anak'] = Anak::query()
                ->whereHas('ibu.wilayahKerja', $diDesa)
                ->count();

            // Pemeriksaan hari ini = pemeriksaan ibu + pemeriksaan anak.
            $stats['pemeriksaan_hari_ini'] =
                PemeriksaanIbu::query()
                    ->whereDate('tgl_pemeriksaan', today())
                    ->whereHas('ibu.wilayahKerja', $diDesa)
                    ->count()
                + PemeriksaanPosyandu::query()
                    ->whereDate('tgl_pemeriksaan', today())
                    ->whereHas('anak.ibu.wilayahKerja', $diDesa)
                    ->count();

            // Grafik per RW (pemeriksaan terakhir tiap ibu hamil dan tiap anak).
            $grafik = $this->grafikPerRw($desaId);

            $grafikRisikoIbuPerRw = $grafik['ibu'];
            $grafikRisikoAnakPerRw = $grafik['anak'];
            $grafikStuntingPerRw = $grafik['stunting'];
            $stats['ibu_risiko_tinggi'] = $grafik['ibu_tinggi'];

            $stats['kegiatan_posyandu'] = KegiatanPosyandu::query()
                ->whereHas('rw', $diDesa)
                ->whereDate('tanggal', today())
                ->count();

            $konsultasiMenunggu = Konsultasi::query()
                ->whereHas('ibu.wilayahKerja', $diDesa)
                ->with([
                    'pesan' => function ($query) {
                        $query->where('jenis', 'manual')
                            ->latest('id')
                            ->limit(1);
                    },
                ])
                ->get();

            $stats['konsultasi_menunggu'] = $konsultasiMenunggu
                ->filter(function ($konsultasi) {
                    $pesanTerakhir = $konsultasi->pesan->first();

                    return $pesanTerakhir
                        && $pesanTerakhir->pengirim === 'ibu';
                })
                ->count();

            $jadwalTerdekat = KegiatanPosyandu::query()
                ->with(['wilayah', 'rw.kelurahanDesa'])
                ->whereHas('rw', $diDesa)
                ->whereBetween('tanggal', [
                    today()->toDateString(),
                    today()->copy()->addDays(3)->toDateString(),
                ])
                ->orderBy('tanggal')
                ->orderBy('waktu')
                ->limit(5)
                ->get();

            $jadwalPemeriksaan = Jadwal::query()
                ->with([
                    'jadwalPemeriksaan.bidan.user',
                    'jadwalPemeriksaan.wilayahKerja.kelurahanDesa',
                ])
                ->whereHas('jadwalPemeriksaan', function ($query) use ($user, $diDesa) {
                    $query->where('id_bidan', $user->bidan?->id)
                        ->whereHas('wilayahKerja', $diDesa);
                })
                ->whereBetween('tanggal', [
                    today()->toDateString(),
                    today()->copy()->addDays(3)->toDateString(),
                ])
                ->orderBy('tanggal')
                ->orderBy('waktu')
                ->limit(5)
                ->get();
        }

        return view('bidan.dashboard', [
            'user' => $user,
            'wilayah' => $wilayah,
            'stats' => $stats,
            'jadwalTerdekat' => $jadwalTerdekat,
            'jadwalPemeriksaan' => $jadwalPemeriksaan,
            'grafikRisikoIbuPerRw' => $grafikRisikoIbuPerRw,
            'grafikRisikoAnakPerRw' => $grafikRisikoAnakPerRw,
            'grafikStuntingPerRw' => $grafikStuntingPerRw,
        ]);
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

    /**
     * Grafik per RW untuk Bidan dan Kader (cakupan 1 kelurahan/desa).
     * Memakai pemeriksaan TERAKHIR tiap ibu hamil dan tiap anak.
     */
    private function grafikPerRw(int $kelurahanDesaId): array
    {
        $daftarRw = DB::table('rw')
            ->where('kelurahan_desa_id', $kelurahanDesaId)
            ->orderBy('nomor_rw')
            ->get()
            ->mapWithKeys(fn ($rw) => [$rw->id => 'RW ' . str_pad((string) $rw->nomor_rw, 2, '0', STR_PAD_LEFT)])
            ->all();

        $diDesa = fn ($q) => $q->where('kelurahan_desa_id', $kelurahanDesaId);

        $pemeriksaanIbu = PemeriksaanIbu::query()
            ->terakhirPerIbu()
            ->whereHas('ibu', function ($q) use ($diDesa) {
                $q->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)
                  ->whereHas('wilayahKerja', $diDesa);
            })
            ->with('ibu.rt')
            ->get();

        $pemeriksaanAnak = PemeriksaanPosyandu::query()
            ->terakhirPerAnak()
            ->whereHas('anak.ibu.wilayahKerja', $diDesa)
            ->with('anak.ibu.rt')
            ->get();

        $risikoIbu = $pemeriksaanIbu->map(fn ($p) => [
            'kelompok_id' => $p->ibu?->rt?->rw_id,
            'nilai'       => $this->nilaiRisiko($p->tingkat_risiko),
        ]);

        $risikoAnak = $pemeriksaanAnak->map(fn ($p) => [
            'kelompok_id' => $p->anak?->ibu?->rt?->rw_id,
            'nilai'       => $this->nilaiRisiko($p->tingkat_risiko),
        ]);

        $stunting = $pemeriksaanAnak->map(fn ($p) => [
            'kelompok_id' => $p->anak?->ibu?->rt?->rw_id,
            'nilai'       => $this->nilaiStunting($p->status_stunting, $p->tingkat_risiko),
        ]);

        $grafikIbu = $this->susunGrafik($daftarRw, $risikoIbu, self::KATEGORI_RISIKO);

        return [
            'ibu'       => $grafikIbu,
            'anak'      => $this->susunGrafik($daftarRw, $risikoAnak, self::KATEGORI_RISIKO),
            'stunting'  => $this->susunGrafik($daftarRw, $stunting, self::KATEGORI_STUNTING),
            // Angka kartu dihitung dari data yang sama dengan grafik, supaya selalu cocok.
            'ibu_tinggi' => collect($grafikIbu)->sum(fn ($g) => $g['items'][2]['jumlah']),
        ];
    }
}