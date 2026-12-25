<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use App\Enums\StatusKehamilanEnum;
use App\Models\Bidan;
use App\Models\Ibu;
use App\Models\Anak;
use App\Models\Rw;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildData($request);

        return view('bidan.laporan.index', $data)
            ->with('base', 'bidan');
    }

    /**
     * Dipakai juga oleh LaporanPdfController.
     */
    public function buildData(Request $request): array
    {
        $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
            'rw_id' => ['nullable', 'integer'],
        ]);

        /* 1. Wilayah Bidan */

        $bidan = Bidan::with('wilayahKerja.kelurahanDesa', 'wilayahKerja.puskesmas')
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $wilayahKerja = $bidan->wilayahKerja;

        abort_unless(
            $wilayahKerja && $wilayahKerja->kelurahan_desa_id,
            403,
            'Akun Bidan belum memiliki wilayah kerja yang lengkap.'
        );

        $kelurahanDesaId = $wilayahKerja->kelurahan_desa_id;

        $namaDesa = $wilayahKerja->kelurahanDesa?->nama_kelurahan_desa
            ?? $wilayahKerja->nama_wilayah;
        $namaPuskesmas = $wilayahKerja->puskesmas?->nama_puskesmas
            ?? $wilayahKerja->nama_wilayah
            ?? $namaDesa;

        /* 2. Daftar RW */

        $daftarRw = Rw::query()
            ->where('kelurahan_desa_id', $kelurahanDesaId)
            ->orderBy('nomor_rw')
            ->get();

        abort_if(
            $daftarRw->isEmpty(),
            403,
            'Desa tempat Bidan bertugas belum memiliki data RW.'
        );

        $rwTerpilih = $request->filled('rw_id')
            ? (int) $request->input('rw_id')
            : null;

        if ($rwTerpilih !== null) {
            abort_unless(
                $daftarRw->contains('id', $rwTerpilih),
                404,
                'Posyandu yang dipilih bukan bagian dari desa Anda.'
            );
        }

        $rwUntukLaporan = $rwTerpilih !== null
            ? $daftarRw->where('id', $rwTerpilih)->values()
            : $daftarRw;

        $rwIds = $rwUntukLaporan->pluck('id')->all();

        $namaPosyandu = $rwTerpilih !== null
            ? 'Posyandu RW ' . $daftarRw->firstWhere('id', $rwTerpilih)->nomor_rw
            : 'Semua Posyandu';

    /* 3. Periode */

$periode = $request->input('periode');

if ($periode) {
    $tanggalMulai = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
    $tanggalAkhir = $tanggalMulai->copy()->endOfMonth();
} else {
    $tahun = now()->year;

    $tanggalMulai = Carbon::create($tahun, 1, 1)->startOfDay();
    $tanggalAkhir = Carbon::create($tahun, 12, 31)->endOfDay();
}

$tahun = $tanggalMulai->year;

$tanggalAwalString = $tanggalMulai->toDateString();
$tanggalAkhirString = $tanggalAkhir->toDateString();

$awalTahun = Carbon::create($tahun, 1, 1)->toDateString();
$akhirTahun = Carbon::create($tahun, 12, 31)->toDateString();

    
        /* 4. Filter */

        // Ibu hamil periksa di Puskesmas: cakupannya se-desa, tidak ikut filter Posyandu/RW.
        $filterIbu = fn ($q) => $q->whereHas(
            'rt.rw',
            fn ($rw) => $rw->where('kelurahan_desa_id', $kelurahanDesaId)
        );

        $filterAnakDesa = fn ($q) => $q->whereHas(
            'ibu',
            fn ($ibu) => $ibu->whereHas(
                'rt.rw',
                fn ($rw) => $rw->where('kelurahan_desa_id', $kelurahanDesaId)
            )
        );

        $filterKegiatan = fn ($awal, $akhir) => fn ($q) => $q
            ->whereIn('rw_id', $rwIds)
            ->whereBetween('tanggal', [$awal, $akhir]);

        $risikoIbuPerhatian = [
            PemeriksaanIbu::RISIKO_SEDANG,
            PemeriksaanIbu::RISIKO_TINGGI,
        ];

        $risikoAnakPerhatian = [
            PemeriksaanPosyandu::RISIKO_SEDANG,
            PemeriksaanPosyandu::RISIKO_TINGGI,
        ];

        $labelPosyandu = fn ($rw) => $rw ? 'Posyandu RW ' . $rw->nomor_rw : '-';

        /* 5. Pemeriksaan terakhir periode ini (sekali ambil) */

        $ibuTerakhir = PemeriksaanIbu::query()
            ->with(['ibu.user', 'ibu.rt.rw'])
            ->terakhirPerIbu()
            ->whereBetween('tgl_pemeriksaan', [$tanggalAwalString, $tanggalAkhirString])
            ->whereHas('ibu', $filterIbu)
            ->get();

        $anakTerakhir = PemeriksaanPosyandu::query()
            ->with(['anak.ibu.user', 'anak.ibu.rt.rw', 'kegiatan.rw'])
            ->terakhirPerAnak()
            ->whereHas('kegiatan', $filterKegiatan($tanggalAwalString, $tanggalAkhirString))
            ->whereHas('anak', $filterAnakDesa)
            ->get();

        $anakPerRw = $anakTerakhir->groupBy(fn ($p) => $p->kegiatan?->rw_id);

        $unik = fn ($koleksi, $kolom) => $koleksi->pluck($kolom)->unique()->count();

        /* 6a. Rekap Ibu Hamil per Kelurahan/Desa */

        $jumlahIbuHamilQuery = Ibu::query()
            ->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)
            ->where($filterIbu);
        if ($periode) {
            $jumlahIbuHamilQuery->whereBetween('created_at', [$tanggalAwalString . ' 00:00:00', $tanggalAkhirString . ' 23:59:59']);
        }
        $jumlahIbuHamil = $jumlahIbuHamilQuery->count();

        $ibuRisikoJumlah = fn ($tingkat) => $unik($ibuTerakhir->where('tingkat_risiko', $tingkat), 'ibu_id');
        $ibuDiperiksa = $unik($ibuTerakhir, 'ibu_id');

        $rekapIbu = (object) [
            'nama_wilayah' => $namaDesa,
            'ibu_hamil' => $jumlahIbuHamil,
            'ibu_diperiksa' => $ibuDiperiksa,
            'ibu_belum' => max(0, $jumlahIbuHamil - $ibuDiperiksa),
            'ibu_rendah' => $ibuRisikoJumlah(PemeriksaanIbu::RISIKO_RENDAH),
            'ibu_sedang' => $ibuRisikoJumlah(PemeriksaanIbu::RISIKO_SEDANG),
            'ibu_tinggi' => $ibuRisikoJumlah(PemeriksaanIbu::RISIKO_TINGGI),
        ];
        $rekapIbu->ibu_perhatian = $rekapIbu->ibu_sedang + $rekapIbu->ibu_tinggi;

        /* 6b. Rekap Anak per RW (Posyandu) */

        $anakTerdaftarPerRw = $rwUntukLaporan->mapWithKeys(function ($rw) use ($periode, $tanggalAwalString, $tanggalAkhirString) {
            $q = Anak::query()->whereHas('ibu.rt', fn ($q) => $q->where('rw_id', $rw->id));
            if ($periode) {
                $q->whereBetween('created_at', [$tanggalAwalString . ' 00:00:00', $tanggalAkhirString . ' 23:59:59']);
            }
            return [$rw->id => $q->count()];
        });

        $rekapWilayah = $rwUntukLaporan->map(function ($rw) use (
            $namaDesa,
            $anakPerRw,
            $anakTerdaftarPerRw,
            $risikoAnakPerhatian,
            $unik
        ) {
            $jumlahAnak = $anakTerdaftarPerRw[$rw->id] ?? 0;

            $anakRw = $anakPerRw->get($rw->id, collect());

            $anakDiperiksa = $unik($anakRw, 'anak_id');

            $anakRendah = $unik($anakRw->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_RENDAH), 'anak_id');
            $anakSedang = $unik($anakRw->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_SEDANG), 'anak_id');
            $anakTinggi = $unik($anakRw->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_TINGGI), 'anak_id');

            // Stunting: normal dengan risiko sedang/tinggi = normal waspada.
            $normalSemua = $anakRw->where('status_stunting', 'normal');

            $stuntingWaspada = $unik(
                $normalSemua->filter(fn ($p) => in_array($p->tingkat_risiko, $risikoAnakPerhatian, true)),
                'anak_id'
            );

            $stuntingNormal = $unik(
                $normalSemua->reject(fn ($p) => in_array($p->tingkat_risiko, $risikoAnakPerhatian, true)),
                'anak_id'
            );

            $stuntingPendek = $unik(
                $anakRw->where('status_stunting', PemeriksaanPosyandu::STUNTING_PENDEK),
                'anak_id'
            );

            $stuntingSangatPendek = $unik(
                $anakRw->where('status_stunting', PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK),
                'anak_id'
            );

            return (object) [
                'rw_id' => $rw->id,
                'nomor_rw' => $rw->nomor_rw,
                'nama_wilayah' => 'Posyandu RW ' . $rw->nomor_rw,
                'posyandu' => 'Posyandu RW ' . $rw->nomor_rw,
                'kelurahan' => $namaDesa,

                // Anak.
                'anak' => $jumlahAnak,
                'anak_diperiksa' => $anakDiperiksa,
                'anak_belum' => max(0, $jumlahAnak - $anakDiperiksa),
                'anak_perhatian' => $anakSedang + $anakTinggi,
                'anak_rendah' => $anakRendah,
                'anak_sedang' => $anakSedang,
                'anak_tinggi' => $anakTinggi,

                // Stunting.
                'stunting_normal' => $stuntingNormal,
                'stunting_waspada' => $stuntingWaspada,
                'stunting_pendek' => $stuntingPendek,
                'stunting_sangat_pendek' => $stuntingSangatPendek,
                'stunting' => $stuntingPendek + $stuntingSangatPendek,
            ];
        })->values();

/* 7. Rekap pemeriksaan berdasarkan periode */

if ($periode) {
    // Jika bulan dipilih, ambil data bulan tersebut.

    $tanggalIbu = PemeriksaanIbu::query()
        ->whereBetween('tgl_pemeriksaan', [
            $tanggalAwalString,
            $tanggalAkhirString,
        ])
        ->whereHas('ibu', $filterIbu)
        ->pluck('tgl_pemeriksaan');

    $tanggalAnak = PemeriksaanPosyandu::query()
        ->with('kegiatan')
        ->whereHas('kegiatan', $filterKegiatan(
            $tanggalAwalString,
            $tanggalAkhirString
        ))
        ->whereHas('anak', $filterAnakDesa)
        ->get()
        ->pluck('kegiatan.tanggal');

    $tanggalKegiatan = KegiatanPosyandu::query()
        ->whereIn('rw_id', $rwIds)
        ->whereBetween('tanggal', [
            $tanggalAwalString,
            $tanggalAkhirString,
        ])
        ->pluck('tanggal');

    $jumlahPemeriksaanIbu = $tanggalIbu->filter()->count();
    $jumlahPemeriksaanAnak = $tanggalAnak->filter()->count();
    $jumlahKegiatan = $tanggalKegiatan->filter()->count();

    $rekapPemeriksaan = collect([
        (object) [
            'bulan' => $tanggalMulai->translatedFormat('F Y'),
            'nama_bulan' => $tanggalMulai->translatedFormat('F'),
            'pemeriksaan_ibu' => $jumlahPemeriksaanIbu,
            'pemeriksaan_anak' => $jumlahPemeriksaanAnak,
            'kegiatan_posyandu' => $jumlahKegiatan,
            'total_pemeriksaan' => $jumlahPemeriksaanIbu + $jumlahPemeriksaanAnak,
        ],
    ]);
} else {
    // Jika bulan dikosongkan, ambil seluruh data Januari–Desember.

    $tanggalIbu = PemeriksaanIbu::query()
        ->whereBetween('tgl_pemeriksaan', [$awalTahun, $akhirTahun])
        ->whereHas('ibu', $filterIbu)
        ->pluck('tgl_pemeriksaan');

    $tanggalAnak = PemeriksaanPosyandu::query()
        ->with('kegiatan')
        ->whereHas('kegiatan', $filterKegiatan($awalTahun, $akhirTahun))
        ->whereHas('anak', $filterAnakDesa)
        ->get()
        ->pluck('kegiatan.tanggal');

    $tanggalKegiatan = KegiatanPosyandu::query()
        ->whereIn('rw_id', $rwIds)
        ->whereBetween('tanggal', [$awalTahun, $akhirTahun])
        ->pluck('tanggal');

    $perBulan = fn ($tanggal) => collect($tanggal)
        ->filter()
        ->countBy(fn ($t) => Carbon::parse($t)->month);

    $ibuBulan = $perBulan($tanggalIbu);
    $anakBulan = $perBulan($tanggalAnak);
    $kegiatanBulan = $perBulan($tanggalKegiatan);

    $rekapPemeriksaan = collect(range(1, 12))->map(function ($bulan) use (
        $tahun,
        $ibuBulan,
        $anakBulan,
        $kegiatanBulan
    ) {
        $tanggal = Carbon::create($tahun, $bulan, 1);

        $ibu = (int) $ibuBulan->get($bulan, 0);
        $anak = (int) $anakBulan->get($bulan, 0);

        return (object) [
            'bulan' => $tanggal->translatedFormat('F Y'),
            'nama_bulan' => $tanggal->translatedFormat('F'),
            'pemeriksaan_ibu' => $ibu,
            'pemeriksaan_anak' => $anak,
            'kegiatan_posyandu' => (int) $kegiatanBulan->get($bulan, 0),
            'total_pemeriksaan' => $ibu + $anak,
        ];
    });

    $jumlahPemeriksaanIbu = $rekapPemeriksaan->sum('pemeriksaan_ibu');
    $jumlahPemeriksaanAnak = $rekapPemeriksaan->sum('pemeriksaan_anak');
    $jumlahKegiatan = $rekapPemeriksaan->sum('kegiatan_posyandu');

}

        /* 8. Ringkasan */

        $ringkasan = [
            'ibu_hamil' => $rekapIbu->ibu_hamil,
            'anak' => $rekapWilayah->sum('anak'),
            'ibu_perhatian' => $rekapIbu->ibu_perhatian,
            'ibu_risiko_tinggi' => $rekapIbu->ibu_tinggi,
            'anak_stunting' => $rekapWilayah->sum('stunting'),
            'total_data' => $jumlahPemeriksaanIbu + $jumlahPemeriksaanAnak,
        ];

        /* 9. Laporan kegiatan Posyandu */

        $kegiatanPosyandu = KegiatanPosyandu::query()
            ->with(['wilayah', 'rw.kelurahanDesa'])
            ->withCount(['pemeriksaan as anak_diperiksa'])
            ->whereIn('rw_id', $rwIds)
            ->whereBetween('tanggal', [$tanggalAwalString, $tanggalAkhirString])
            ->orderBy('tanggal')
            ->get()
            ->map(function ($item) use ($anakTerdaftarPerRw, $labelPosyandu) {
                $item->kelurahan = $item->rw?->kelurahanDesa?->nama_kelurahan_desa
                    ?? $item->wilayah?->nama_wilayah
                    ?? '-';

                $item->posyandu = $labelPosyandu($item->rw);

                $item->anak_belum_diperiksa = max(
                    0,
                    ($anakTerdaftarPerRw[$item->rw_id] ?? 0) - $item->anak_diperiksa
                );

                return $item;
            });

        /* 10. Data risiko */

        $dataRisiko = collect();

        $risikoIbu = $ibuTerakhir->filter(
            fn ($p) => in_array($p->tingkat_risiko, $risikoIbuPerhatian, true)
        );

        foreach ($risikoIbu as $item) {
            $tingkat = ucfirst($item->tingkat_risiko);

            $dataRisiko->push((object) [
                'nama' => $item->ibu?->user?->name ?? '-',
                'jenis' => 'Ibu Hamil',
                'wilayah' => $namaDesa,
                'posyandu' => '-',
                'risiko' => $tingkat,
                'stunting' => null,
                'tanggal' => $item->tgl_pemeriksaan,
                'indikator' => 'Tingkat risiko: ' . $tingkat,
                'penanda' => 'Risiko ' . $tingkat,
            ]);
        }

        $risikoAnak = $anakTerakhir->filter(
            fn ($p) => in_array($p->tingkat_risiko, $risikoAnakPerhatian, true)
                || in_array($p->status_stunting, [
                    PemeriksaanPosyandu::STUNTING_PENDEK,
                    PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                ], true)
        );

        foreach ($risikoAnak as $item) {
            $adaRisiko = in_array($item->tingkat_risiko, $risikoAnakPerhatian, true);

            $stunting = match ($item->status_stunting) {
                PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK => 'Sangat pendek',
                PemeriksaanPosyandu::STUNTING_PENDEK => 'Pendek',
                default => null,
            };

            $penanda = array_filter([
                $adaRisiko ? 'Risiko ' . ucfirst($item->tingkat_risiko) : null,
                $stunting ? 'Stunting ' . strtolower($stunting) : null,
            ]);

            $dataRisiko->push((object) [
                'nama' => $item->anak?->nama_anak ?? '-',
                'jenis' => 'Anak',
                'wilayah' => $namaDesa,
                'posyandu' => $labelPosyandu($item->kegiatan?->rw),
                'risiko' => $adaRisiko ? ucfirst($item->tingkat_risiko) : null,
                'stunting' => $stunting,
                'tanggal' => $item->tgl_pemeriksaan ?? $item->kegiatan?->tanggal,
                'indikator' => 'BB: ' . ($item->berat_badan ?? '-')
                    . ' kg, TB: ' . ($item->tinggi_badan ?? '-') . ' cm',
                'penanda' => implode(', ', $penanda),
            ]);
        }

        $dataRisiko = $dataRisiko
            ->sortByDesc(fn ($item) => $item->tanggal
                ? Carbon::parse($item->tanggal)->timestamp
                : 0)
            ->values();

        /* 11. Grafik batang */

        $grafikPerPosyandu = function (string $judul, array $seri) use ($rekapWilayah) {
            $urut = $rekapWilayah
                ->sortByDesc(fn ($r) => collect($seri)->sum(fn ($prop) => $r->{$prop}))
                ->values();

            return [
                'judul' => $judul,
                'labels' => $urut->pluck('nama_wilayah')->all(),
                'seri' => collect($seri)->map(fn ($prop, $nama) => [
                    'nama' => $nama,
                    'values' => $urut->pluck($prop)->all(),
                ])->values()->all(),
            ];
        };

        $hitungRisiko = fn ($jenis, $tingkat) => $dataRisiko
            ->where('jenis', $jenis)
            ->where('risiko', $tingkat)
            ->count();

        $ibuSedangData = $hitungRisiko('Ibu Hamil', 'Sedang');
        $ibuTinggiData = $hitungRisiko('Ibu Hamil', 'Tinggi');
        $anakSedangData = $hitungRisiko('Anak', 'Sedang');
        $anakTinggiData = $hitungRisiko('Anak', 'Tinggi');

        $grafikBidan = [
            'rekap-kesehatan' => [
                [
                    'judul' => 'Ibu hamil: risiko per Kelurahan/Desa',
                    'labels' => [$namaDesa],
                    'seri' => [
                        ['nama' => 'Risiko rendah', 'values' => [$rekapIbu->ibu_rendah]],
                        ['nama' => 'Risiko sedang', 'values' => [$rekapIbu->ibu_sedang]],
                        ['nama' => 'Risiko tinggi', 'values' => [$rekapIbu->ibu_tinggi]],
                    ],
                ],
                $grafikPerPosyandu(
                    'Anak: risiko tinggi dan stunting per Posyandu',
                    ['Risiko tinggi' => 'anak_tinggi', 'Stunting' => 'stunting']
                ),
            ],

            'data-risiko' => [
                [
                    'judul' => 'Ibu hamil: status perhatian dan risiko',
                    'labels' => ['Perlu perhatian', 'Risiko sedang', 'Risiko tinggi'],
                    'seri' => [[
                        'nama' => 'Jumlah',
                        'values' => [
                            $ibuSedangData + $ibuTinggiData,
                            $ibuSedangData,
                            $ibuTinggiData,
                        ],
                    ]],
                ],
                [
                    'judul' => 'Anak: status perhatian, risiko, dan stunting',
                    'labels' => [
                        'Perlu perhatian', 'Risiko sedang', 'Risiko tinggi',
                        'Stunting pendek', 'Stunting sangat pendek',
                    ],
                    'seri' => [[
                        'nama' => 'Jumlah',
                        'values' => [
                            $anakSedangData + $anakTinggiData,
                            $anakSedangData,
                            $anakTinggiData,
                            $dataRisiko->where('jenis', 'Anak')->where('stunting', 'Pendek')->count(),
                            $dataRisiko->where('jenis', 'Anak')->where('stunting', 'Sangat pendek')->count(),
                        ],
                    ]],
                ],
            ],

            'rekap-pemeriksaan' => [[
                'judul' => $periode
                    ? 'Rekap kegiatan bulan ' . $tanggalMulai->translatedFormat('F Y')
                    : 'Rekap kegiatan per bulan tahun ' . $tahun,

                'labels' => $rekapPemeriksaan->pluck('nama_bulan')->all(),

                'seri' => [
                    [
                        'nama' => 'Ibu hamil diperiksa',
                        'values' => $rekapPemeriksaan->pluck('pemeriksaan_ibu')->all(),
                    ],
                    [
                        'nama' => 'Anak diperiksa',
                        'values' => $rekapPemeriksaan->pluck('pemeriksaan_anak')->all(),
                    ],
                    [
                        'nama' => 'Kegiatan Posyandu',
                        'values' => $rekapPemeriksaan->pluck('kegiatan_posyandu')->all(),
                    ],
                ],
            ]],
        ];

        $dataRisikoIbu = $dataRisiko->where('jenis', 'Ibu Hamil')->values();
        $dataRisikoAnak = $dataRisiko->where('jenis', 'Anak')->values();

        $wilayah = collect([$wilayahKerja]);

        return compact(
            'wilayah',
            'rekapWilayah',
            'rekapIbu',
            'ringkasan',
            'periode',
            'tahun',
            'grafikBidan',
            'kegiatanPosyandu',
            'dataRisiko',
            'dataRisikoIbu',
            'dataRisikoAnak',
            'rekapPemeriksaan',
            'daftarRw',
            'rwTerpilih',
            'rwIds',
            'namaDesa',
            'namaPuskesmas',
            'namaPosyandu',
            'tanggalMulai',
            'tanggalAkhir',
            'jumlahPemeriksaanIbu',
            'jumlahPemeriksaanAnak',
            'jumlahKegiatan'
        );
    }
}