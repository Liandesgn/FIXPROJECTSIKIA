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

        $wilayah = $profil?->wilayahKerja ?? $user->wilayahKerja;

        $bidanWilayah = $wilayah?->bidan;
        $kaderWilayah = $wilayah?->kaders()->first();

        $anakList = $profil?->anak ?? collect();

        // Seluruh riwayat pemeriksaan ibu, terbaru di urutan pertama.
        $riwayatIbu = $profil
            ? PemeriksaanIbu::where('ibu_id', $profil->id)
                ->orderByDesc('tgl_pemeriksaan')
                ->orderByDesc('id')
                ->get()
            : collect();

        $pemeriksaanIbuTerakhir = $riwayatIbu->first();

        // Seluruh riwayat pemeriksaan anak-anak Ibu, dikelompokkan per anak.
        $riwayatAnak = $anakList->isNotEmpty()
            ? PemeriksaanPosyandu::query()
                ->whereIn('anak_id', $anakList->pluck('id'))
                ->orderByDesc('tgl_pemeriksaan')
                ->orderByDesc('id')
                ->get()
                ->groupBy('anak_id')
            : collect();

        $pemeriksaanAnakTerakhir = $riwayatAnak->map(fn ($riwayat) => $riwayat->first());

        /*
         * GRAFIK
         * Satu orang hanya punya satu hasil per pemeriksaan, jadi grafiknya menampilkan
         * sebaran SELURUH riwayat pemeriksaannya, dan lencana "Terakhir" menunjukkan hasil terbaru.
         */
        $namaIbu = [$profil?->id ?? 0 => $user->name];

        $grafikRisikoIbuSaya = $profil
            ? $this->susunGrafik(
                $namaIbu,
                $riwayatIbu->map(fn ($p) => [
                    'kelompok_id' => $profil->id,
                    'nilai' => $this->nilaiRisiko($p->tingkat_risiko),
                ]),
                self::KATEGORI_RISIKO,
                [$profil->id => $this->nilaiRisiko($pemeriksaanIbuTerakhir?->tingkat_risiko)]
            )
            : [];

        $namaAnak = $anakList->mapWithKeys(fn ($a) => [
            $a->id => $a->nama ?? $a->nama_anak ?? ('Anak ' . $a->id),
        ])->all();

        $recordAnak = $riwayatAnak->flatten(1);

        $grafikRisikoAnakSaya = $this->susunGrafik(
            $namaAnak,
            $recordAnak->map(fn ($p) => [
                'kelompok_id' => $p->anak_id,
                'nilai' => $this->nilaiRisiko($p->tingkat_risiko),
            ]),
            self::KATEGORI_RISIKO,
            $pemeriksaanAnakTerakhir->map(fn ($p) => $this->nilaiRisiko($p->tingkat_risiko))->all()
        );

        $grafikStuntingAnakSaya = $this->susunGrafik(
            $namaAnak,
            $recordAnak->map(fn ($p) => [
                'kelompok_id' => $p->anak_id,
                'nilai' => $this->nilaiStunting($p->status_stunting, $p->tingkat_risiko),
            ]),
            self::KATEGORI_STUNTING,
            $pemeriksaanAnakTerakhir->map(fn ($p) => $this->nilaiStunting($p->status_stunting, $p->tingkat_risiko))->all()
        );

        // Jadwal terdekat mengikuti status kehamilan Ibu.
        $jadwalTerdekat = collect();

        $statusKehamilan = $profil?->status_kehamilan instanceof \BackedEnum
            ? $profil->status_kehamilan->value
            : $profil?->status_kehamilan;

        if ($profil) {
            // Ibu hamil: jadwal Pemeriksaan Ibu Hamil.
            if ($statusKehamilan === 'hamil' && $profil->wilayah_kerja_id) {
                $jadwalTerdekat = Jadwal::query()
                    ->whereBetween('tanggal', [
                        today()->toDateString(),
                        today()->copy()->addDays(3)->toDateString(),
                    ])
                    ->whereHas('jadwalPemeriksaan', function ($query) use ($profil) {
                        $query->where('id_wilayah_kerja', $profil->wilayah_kerja_id);
                    })
                    ->with(['jadwalPemeriksaan.bidan.user'])
                    ->orderBy('tanggal')
                    ->orderBy('waktu')
                    ->take(3)
                    ->get();
            }

            // Ibu melahirkan: jadwal Posyandu berdasarkan RW.
            if ($statusKehamilan === 'melahirkan') {
                $rwId = $profil->rt?->rw_id;

                if ($rwId) {
                    $jadwalTerdekat = Jadwal::query()
                        ->whereBetween('tanggal', [
                            today()->toDateString(),
                            today()->copy()->addDays(3)->toDateString(),
                        ])
                        ->whereHas('jadwalPosyandu.kegiatan', fn ($q) => $q->where('rw_id', $rwId))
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
            'grafikRisikoIbuSaya' => $grafikRisikoIbuSaya,
            'grafikRisikoAnakSaya' => $grafikRisikoAnakSaya,
            'grafikStuntingAnakSaya' => $grafikStuntingAnakSaya,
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
}