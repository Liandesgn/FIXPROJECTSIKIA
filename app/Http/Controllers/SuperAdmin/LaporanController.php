<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\StatusKehamilanEnum;
use App\Models\JadwalPemeriksaan;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use App\Models\Puskesmas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use RuntimeException;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        return view('superadmin.laporan.index', $this->buildData($request));
    }

    /**
     * Data laporan digunakan untuk halaman dan PDF.
     */
    public function buildData(Request $request): array
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
            'puskesmas_id' => ['nullable', 'integer', 'exists:puskesmas,id'],
            'tab' => [
                'nullable',
                'in:rekap-kesehatan,laporan-kegiatan,data-risiko,rekap-kegiatan',
            ],
        ]);

        $periode = $validated['periode'] ?? null;
        $puskesmasId = $validated['puskesmas_id'] ?? null;
        $tab = $validated['tab'] ?? 'rekap-kesehatan';

        $tanggalMulai = $periode
            ? Carbon::createFromFormat('Y-m', $periode)->startOfMonth()
            : null;

        $tanggalAkhir = $periode
            ? Carbon::createFromFormat('Y-m', $periode)->endOfMonth()
            : null;

        $batasTanggal = $tanggalAkhir?->toDateString();

                $puskesmas = Puskesmas::with('kecamatan')
            ->whereHas('wilayahKerja')
            ->orderBy('nama_puskesmas')
            ->get();

        $puskesmasTerpilih = $puskesmas->firstWhere('id', (int) $puskesmasId);

        $namaPuskesmas = $puskesmasTerpilih
            ? $puskesmasTerpilih->nama_puskesmas
                .' - Kecamatan '
                .($puskesmasTerpilih->kecamatan?->nama_kecamatan ?? '-')
            : 'Semua Puskesmas (Terdaftar)';

        $mappingType = $this->puskesmasMappingType();
        $stuntingColumn = $this->stuntingColumn();

        /*
         * 1. REKAP KESEHATAN
         */
        $daftarPuskesmas = $puskesmas->when(
            $puskesmasId,
            fn (Collection $items) => $items->where('id', (int) $puskesmasId)
        )->values();

        $rekapPuskesmas = $daftarPuskesmas->map(function ($item) use (
            $batasTanggal,
            $mappingType,
            $stuntingColumn
        ) {
            $id = (int) $item->id;

            // Semua Ibu yang sudah terdaftar sampai akhir bulan.
            $jumlahIbu = Ibu::query()
               ->where(
                    'status_kehamilan',
                    StatusKehamilanEnum::Hamil->value
                )
                ->whereHas('wilayahKerja', function ($q) use ($id, $mappingType) {
                    $this->applyPuskesmasToWilayah($q, $id, $mappingType);
                })
                ->when($batasTanggal, function ($q) use ($batasTanggal) {
                    $q->whereDate('created_at', '<=', $batasTanggal);
                })
                ->count();

            // Semua Anak yang sudah terdaftar sampai akhir bulan.
            $jumlahAnak = Anak::query()
                ->whereHas('ibu.wilayahKerja', function ($q) use ($id, $mappingType) {
                    $this->applyPuskesmasToWilayah($q, $id, $mappingType);
                })
                ->when($batasTanggal, function ($q) use ($batasTanggal) {
                    $q->whereDate('anak.created_at', '<=', $batasTanggal);
                })
                ->count();

            // Pemeriksaan Ibu terbaru sampai akhir bulan.
            $ibuQuery = $this->pemeriksaanIbuTerakhirSampai($batasTanggal)
                ->whereHas('ibu.wilayahKerja', function ($q) use ($id, $mappingType) {
                    $this->applyPuskesmasToWilayah($q, $id, $mappingType);
                });

            $ibuRendah = (clone $ibuQuery)
                ->where('tingkat_risiko', 'rendah')
                ->count();

            $ibuSedang = (clone $ibuQuery)
                ->where('tingkat_risiko', 'sedang')
                ->count();

            $ibuTinggi = (clone $ibuQuery)
                ->where('tingkat_risiko', 'tinggi')
                ->count();

            $ibuBelumDihitung = (clone $ibuQuery)
            ->where(function ($q) {
                $q->whereNull('tingkat_risiko')
                    ->orWhereNotIn('tingkat_risiko', ['rendah', 'sedang', 'tinggi']);
            })
            ->count();

            // Pemeriksaan Anak terbaru sampai akhir bulan.
            $anakQuery = $this->pemeriksaanAnakTerakhirSampai($batasTanggal)
                ->whereHas('anak.ibu.wilayahKerja', function ($q) use ($id, $mappingType) {
                    $this->applyPuskesmasToWilayah($q, $id, $mappingType);
                });

            $anakRendah = (clone $anakQuery)
                ->where('tingkat_risiko', 'rendah')
                ->count();

            $anakSedang = (clone $anakQuery)
                ->where('tingkat_risiko', 'sedang')
                ->count();

            $anakTinggi = (clone $anakQuery)
                ->where('tingkat_risiko', 'tinggi')
                ->count();

                $anakBelumDihitung = (clone $anakQuery)
                ->where(function ($q) {
                    $q->whereNull('tingkat_risiko')
                        ->orWhereNotIn('tingkat_risiko', ['rendah', 'sedang', 'tinggi']);
                })
                ->count();

 $stuntingNormal = null;
$stuntingWaspada = null;
$stuntingPendek = null;
$stuntingSangatPendek = null;
$stuntingBelumDihitung = null;

if ($stuntingColumn === 'status_stunting') {
    // Normal + risiko sedang/tinggi = Waspada (aturan sama dengan Admin & Bidan).
    $stuntingNormal = (clone $anakQuery)
        ->where('status_stunting', 'normal')
        ->where(fn ($q) => $q->whereNull('tingkat_risiko')
            ->orWhereNotIn('tingkat_risiko', ['sedang', 'tinggi']))
        ->count();

    $stuntingWaspada = (clone $anakQuery)
        ->where(fn ($q) => $q->where('status_stunting', 'waspada')
            ->orWhere(fn ($n) => $n->where('status_stunting', 'normal')
                ->whereIn('tingkat_risiko', ['sedang', 'tinggi'])))
        ->count();

    $stuntingPendek = (clone $anakQuery)
        ->where('status_stunting', 'pendek')
        ->count();

    $stuntingSangatPendek = (clone $anakQuery)
        ->where('status_stunting', 'sangat_pendek')
        ->count();

    $stuntingBelumDihitung = (clone $anakQuery)
        ->where(function ($q) {
            $q->whereNull('status_stunting')
                ->orWhereNotIn('status_stunting', [
                    'normal',
                    'waspada',
                    'pendek',
                    'sangat_pendek',
                ]);
        })
        ->count();
}


            $jumlahStunting = null;

            if ($stuntingColumn) {
                $queryStunting = clone $anakQuery;

                $this->applyStuntingCondition($queryStunting, $stuntingColumn);

                $jumlahStunting = $queryStunting->count();
            }

            return (object) [
    'nama_puskesmas' => $item->nama_puskesmas,
    'nama_kecamatan' => $item->kecamatan?->nama_kecamatan ?? '-',

    'ibu_hamil' => $jumlahIbu,
    'anak' => $jumlahAnak,

    // Properti lama untuk tampilan laporan
    'risiko_rendah' => $ibuRendah + $anakRendah,
    'risiko_sedang' => $ibuSedang + $anakSedang,
    'risiko_tinggi' => $ibuTinggi + $anakTinggi,

   // Risiko Ibu Hamil
'ibu_risiko_rendah' => $ibuRendah,
'ibu_risiko_sedang' => $ibuSedang,
'ibu_risiko_tinggi' => $ibuTinggi,
'ibu_total_diperiksa' => $ibuRendah + $ibuSedang + $ibuTinggi + $ibuBelumDihitung,

// Risiko Anak
'anak_risiko_rendah' => $anakRendah,
'anak_risiko_sedang' => $anakSedang,
'anak_risiko_tinggi' => $anakTinggi,
'anak_total_diperiksa' => $anakRendah + $anakSedang + $anakTinggi + $anakBelumDihitung,

// Status Stunting
'stunting_normal' => $stuntingNormal,
'stunting_waspada' => $stuntingWaspada,
'stunting_pendek' => $stuntingPendek,
'stunting_sangat_pendek' => $stuntingSangatPendek,
'stunting_total_diperiksa' => $stuntingColumn === 'status_stunting'
    ? $stuntingNormal + $stuntingWaspada + $stuntingPendek + $stuntingSangatPendek + $stuntingBelumDihitung
    : null,

'anak_stunting' => $jumlahStunting,
];
        });

        // Puskesmas dengan risiko tinggi terbanyak ditampilkan lebih dahulu.
        $rekapPuskesmas = $rekapPuskesmas
            ->sortByDesc('risiko_tinggi')
            ->values();

        $ringkasan = [
            'ibu_hamil' => $rekapPuskesmas->sum('ibu_hamil'),
            'anak' => $rekapPuskesmas->sum('anak'),
            'ibu_risiko_tinggi' => $rekapPuskesmas->sum('ibu_risiko_tinggi'),
            'anak_stunting' => $stuntingColumn
                ? $rekapPuskesmas->sum('anak_stunting')
                : null,
        ];

       
/*
 * 2. LAPORAN KEGIATAN
 */

$puskesmasTerdaftarIds = $puskesmas->pluck('id')->map(fn ($id) => (int) $id)->all();

// A. Jadwal pemeriksaan Ibu Hamil.
$jadwalPemeriksaanIbu = JadwalPemeriksaan::query()
    ->with(['jadwal', 'wilayahKerja.kelurahanDesa', 'wilayahKerja.rw'])
    ->select('jadwal_pemeriksaan.*')

    // Total Ibu Hamil terdaftar pada wilayah jadwal.
    ->selectSub(function ($q) {
        $q->from('ibu')
            ->selectRaw('COUNT(*)')
            ->whereColumn(
                'ibu.wilayah_kerja_id',
                'jadwal_pemeriksaan.id_wilayah_kerja'
            )
            ->where('ibu.status_kehamilan', 'hamil');
    }, 'total_ibu_hamil')

    // Jumlah Ibu yang sudah diperiksa pada jadwal tersebut.
    ->selectSub(function ($q) {
        $q->from('pemeriksaan_ibu')
            ->selectRaw('COUNT(DISTINCT ibu_id)')
            ->whereColumn(
                'pemeriksaan_ibu.id_jadwal_pemeriksaan',
                'jadwal_pemeriksaan.id_jadwal_pemeriksaan'
            );
    }, 'ibu_diperiksa_count')

    ->whereHas('jadwal', function ($q) use (
        $periode,
        $tanggalMulai,
        $tanggalAkhir
    ) {
        if ($periode) {
            $q->whereBetween('tanggal', [
                $tanggalMulai->toDateString(),
                $tanggalAkhir->toDateString(),
            ]);
        }
    })

    ->whereHas('wilayahKerja', function ($wilayah) use ($puskesmasId, $puskesmasTerdaftarIds, $mappingType) {
        $this->applyPuskesmasToWilayah(
            $wilayah,
            $puskesmasId ? (int) $puskesmasId : $puskesmasTerdaftarIds,
            $mappingType
        );
    })

    ->get();

$jadwalPemeriksaanIbu->transform(function ($item) use (
    $puskesmas,
    $mappingType,
    $puskesmasTerdaftarIds
) {
    $wilayah = $item->wilayahKerja;

    $idPuskesmas = $wilayah
        ? $this->getPuskesmasIdForWilayah(
            (int) $wilayah->id,
            $mappingType,
            $puskesmasTerdaftarIds
        )
        : null;

    $puskesmasItem = $puskesmas->firstWhere('id', $idPuskesmas);

    $total = (int) $item->total_ibu_hamil;
    $diperiksa = (int) $item->ibu_diperiksa_count;

    $item->nama_puskesmas = $puskesmasItem?->nama_puskesmas ?? '-';
    $item->nama_kecamatan = $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-';

$item->nama_wilayah = $item->wilayahKerja?->rw?->nomor_rw
    ? 'RW ' . $item->wilayahKerja->rw->nomor_rw
    : '-';

$item->kelurahan_desa = $this->getNamaKelurahanDesa($wilayah);

$item->lokasi = $item->jadwal?->lokasi ?? '-';
    $item->tanggal = $item->jadwal?->tanggal;

    $item->ibu_belum_diperiksa = max(0, $total - $diperiksa);

    return $item;
});

// B. Kegiatan pemeriksaan Anak (Posyandu).

$kegiatanPosyandu = KegiatanPosyandu::query()
    ->with(['wilayah.rw.kelurahanDesa'])
    ->select('kegiatan_posyandu.*')

    // Total Anak terdaftar pada RW kegiatan Posyandu.
    ->selectSub(function ($q) {
        $q->from('anak')
            ->join('ibu', 'ibu.id', '=', 'anak.ibu_id')
            ->join(
                'wilayah_kerja',
                'wilayah_kerja.id',
                '=',
                'ibu.wilayah_kerja_id'
            )
            ->selectRaw('COUNT(DISTINCT anak.id)')
            ->whereColumn(
                'wilayah_kerja.rw_id',
                'kegiatan_posyandu.rw_id'
            );
    }, 'total_anak')

    // Jumlah Anak yang sudah diperiksa pada kegiatan tersebut.
    ->selectSub(function ($q) {
        $q->from('pemeriksaan_posyandu')
            ->selectRaw('COUNT(DISTINCT anak_id)')
            ->whereColumn(
                'pemeriksaan_posyandu.kegiatan_posyandu_id',
                'kegiatan_posyandu.id'
            );
    }, 'pemeriksaan_count')

    ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
        $q->whereBetween('tanggal', [
            $tanggalMulai->toDateString(),
            $tanggalAkhir->toDateString(),
        ]);
    })

    ->where(function ($q) use ($puskesmasId, $puskesmasTerdaftarIds, $mappingType) {
        $ids = $puskesmasId ? [(int) $puskesmasId] : $puskesmasTerdaftarIds;
        $q->whereHas('wilayah', function ($wilayah) use ($ids, $mappingType) {
            $this->applyPuskesmasToWilayah($wilayah, $ids, $mappingType);
        });
        $q->orWhereIn('rw_id', function ($sub) use ($ids, $mappingType) {
            $sub->from('wilayah_kerja')->select('rw_id')->whereNotNull('rw_id');
            if ($mappingType === 'wilayah') {
                $sub->whereIn('puskesmas_id', $ids);
            } elseif ($mappingType === 'kelurahan') {
                $sub->whereIn('kelurahan_desa_id', function ($s2) use ($ids) {
                    $s2->from('kelurahan_desa')->select('id')->whereIn('puskesmas_id', $ids);
                });
            } else {
                $kecamatanIds = DB::table('puskesmas')->whereIn('id', $ids)->pluck('kecamatan_id')->filter()->all();
                $sub->whereIn('kelurahan_desa_id', function ($s2) use ($kecamatanIds) {
                    $s2->from('kelurahan_desa')->select('id')->whereIn('kecamatan_id', $kecamatanIds ?: [-1]);
                });
            }
        });
        if (Schema::hasTable('rw') && Schema::hasColumn('rw', 'kelurahan_desa_id')) {
            $q->orWhereIn('rw_id', function ($sub) use ($ids) {
                $sub->from('rw')
                    ->join('kelurahan_desa as kd', 'kd.id', '=', 'rw.kelurahan_desa_id')
                    ->select('rw.id');
                if (Schema::hasColumn('kelurahan_desa', 'puskesmas_id')) {
                    $sub->whereIn('kd.puskesmas_id', $ids);
                } else {
                    $kecamatanIds = DB::table('puskesmas')->whereIn('id', $ids)->pluck('kecamatan_id')->filter()->all();
                    $sub->whereIn('kd.kecamatan_id', $kecamatanIds ?: [-1]);
                }
            });
        }
    })

    ->orderByDesc('tanggal')
    ->get();

$kegiatanPosyandu->transform(function ($item) use (
    $puskesmas,
    $mappingType,
    $puskesmasTerdaftarIds
) {
    $idPuskesmas = $item->id_wilayah
        ? $this->getPuskesmasIdForWilayah(
            (int) $item->id_wilayah,
            $mappingType,
            $puskesmasTerdaftarIds
        )
        : null;
    if (!$idPuskesmas && $item->rw_id) {
        $idPuskesmas = $this->getPuskesmasIdForWilayahByRw((int) $item->rw_id, $mappingType, $puskesmasTerdaftarIds);
    }

    $puskesmasItem = $puskesmas->firstWhere('id', $idPuskesmas);

    $total = (int) $item->total_anak;
    $diperiksa = (int) $item->pemeriksaan_count;

    $item->nama_puskesmas = $puskesmasItem?->nama_puskesmas ?? '-';
    $item->nama_kecamatan = $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-';
    $item->nama_posyandu = $this->getNamaPosyandu($item);
    $item->anak_belum_diperiksa = max(0, $total - $diperiksa);

    return $item;
});

// Ringkasan dan grafik tetap berdasarkan kegiatan Posyandu.
$ringkasanKegiatan = [
    'jumlah_kegiatan' => $kegiatanPosyandu->count(),
    'anak_diperiksa' => $kegiatanPosyandu->sum('pemeriksaan_count'),
];

$grafikLaporanKegiatan = $kegiatanPosyandu
    ->groupBy(fn ($item) => $item->nama_puskesmas.'|'.$item->nama_posyandu)
    ->map(function ($items) {
        $first = $items->first();
        return (object) [
            'nama_posyandu' => $first->nama_posyandu,
            'jumlah_kegiatan' => $items->count(),
            'anak_diperiksa' => $items->sum('pemeriksaan_count'),
            'nama_puskesmas' => $first->nama_puskesmas,
            'nama_kecamatan' => $first->nama_kecamatan,
        ];
    })
    ->sortByDesc('jumlah_kegiatan')
    ->values();


     
/*
 * 3. DATA RISIKO IBU
 */
$risikoIbu = $this->pemeriksaanIbuTerakhirSampai($batasTanggal)
    ->with([
        'ibu.user',
        'ibu.wilayahKerja.kelurahanDesa',
    ])
    ->whereIn('tingkat_risiko', ['sedang', 'tinggi'])
   ->whereHas('ibu', function ($q) {
    $q->where(
        'status_kehamilan',
        StatusKehamilanEnum::Hamil->value
    );
})
    ->whereHas('ibu.wilayahKerja', function ($q) use ($puskesmasId, $mappingType) {
        if ($puskesmasId) {
            $this->applyPuskesmasToWilayah(
                $q,
                (int) $puskesmasId,
                $mappingType
            );
        }
    })
    ->get();


       /*
 * 4. DATA RISIKO ANAK
 */
$risikoAnak = $this->pemeriksaanAnakTerakhirSampai($batasTanggal)
    ->with([
        'anak.ibu.wilayahKerja.kelurahanDesa',
        'kegiatan',
    ])
    ->whereHas('anak.ibu.wilayahKerja', function ($q) use ($puskesmasId, $mappingType) {
        if ($puskesmasId) {
            $this->applyPuskesmasToWilayah(
                $q,
                (int) $puskesmasId,
                $mappingType
            );
        }
    })
    ->whereIn('tingkat_risiko', ['sedang', 'tinggi'])
    ->get();


/*
 * 4.1. MEMBENTUK DATA RISIKO IBU DAN ANAK
 */
$dataRisiko = collect();

// Data risiko Ibu Hamil.
foreach ($risikoIbu as $pemeriksaan) {
    $wilayah = $pemeriksaan->ibu?->wilayahKerja;

    $idPuskesmas = $wilayah
        ? $this->getPuskesmasIdForWilayah(
            (int) $wilayah->id,
            $mappingType,
            $puskesmasTerdaftarIds
        )
        : null;

    $puskesmasItem = $puskesmas->firstWhere('id', $idPuskesmas);

    $dataRisiko->push((object) [
        'id_puskesmas' => $idPuskesmas,
        'nama' => $pemeriksaan->ibu?->user?->name ?? '-',
        'jenis' => 'Ibu Hamil',
        'nama_puskesmas' => $puskesmasItem?->nama_puskesmas ?? '-',
        'nama_kecamatan' => $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-',
        'kelurahan_desa' => $this->getNamaKelurahanDesa($wilayah),
        'risiko' => ucfirst((string) $pemeriksaan->tingkat_risiko),
        'stunting' => '-',
        'tanggal' => $pemeriksaan->tgl_pemeriksaan,
    ]);
}

// Data risiko Anak.
foreach ($risikoAnak as $pemeriksaan) {
    $wilayah = $pemeriksaan->anak?->ibu?->wilayahKerja;

    $idPuskesmas = $wilayah
        ? $this->getPuskesmasIdForWilayah(
            (int) $wilayah->id,
            $mappingType,
            $puskesmasTerdaftarIds
        )
        : null;

    $puskesmasItem = $puskesmas->firstWhere('id', $idPuskesmas);

    $dataRisiko->push((object) [
        'id_puskesmas' => $idPuskesmas,
        'nama' => $pemeriksaan->anak?->nama_anak ?? '-',
        'jenis' => 'Anak',
        'nama_puskesmas' => $puskesmasItem?->nama_puskesmas ?? '-',
        'nama_kecamatan' => $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-',
        'kelurahan_desa' => $this->getNamaKelurahanDesa($wilayah),
        'risiko' => ucfirst((string) $pemeriksaan->tingkat_risiko),
        'stunting' => $this->getStuntingLabel($pemeriksaan, $stuntingColumn),
        'tanggal' => $pemeriksaan->tgl_pemeriksaan,
    ]);
}

$dataRisiko = $dataRisiko->sortByDesc('tanggal')->values();

// Data grafik risiko berdasarkan Puskesmas.
$grafikDataRisiko = $daftarPuskesmas->map(function ($item) use ($dataRisiko) {
    $dataPuskesmas = $dataRisiko->where(
        'id_puskesmas',
        (int) $item->id
    );

    return (object) [
        'nama_puskesmas' => $item->nama_puskesmas,
        'ibu_hamil' => $dataPuskesmas->where('jenis', 'Ibu Hamil')->count(),
        'anak' => $dataPuskesmas->where('jenis', 'Anak')->count(),
    ];
})->values();

        /*
         * 5. REKAP KEGIATAN PER PUSKESMAS
         */
            $rekapKegiatan = $daftarPuskesmas->map(function ($item) use (
                $periode,
                $tanggalMulai,
                $tanggalAkhir,
                $mappingType,
                $kegiatanPosyandu
            ) {
                $id = (int) $item->id;

            $pemeriksaanIbu = PemeriksaanIbu::query()
                ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                    $q->whereBetween('tgl_pemeriksaan', [
                        $tanggalMulai->toDateString(),
                        $tanggalAkhir->toDateString(),
                    ]);
                })
                ->whereHas('ibu.wilayahKerja', function ($q) use ($id, $mappingType) {
                    $this->applyPuskesmasToWilayah($q, $id, $mappingType);
                })
                ->count();

            $pemeriksaanAnak = PemeriksaanPosyandu::query()
                ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                    $q->whereBetween('tgl_pemeriksaan', [
                        $tanggalMulai->toDateString(),
                        $tanggalAkhir->toDateString(),
                    ]);
                })
                ->whereHas('anak.ibu.wilayahKerja', function ($q) use ($id, $mappingType) {
                    $this->applyPuskesmasToWilayah($q, $id, $mappingType);
                })
                ->count();

            $jumlahKegiatan = $kegiatanPosyandu
            ->where('nama_puskesmas', $item->nama_puskesmas)
            ->count();

            return (object) [
                'nama_puskesmas' => $item->nama_puskesmas,
                'nama_kecamatan' => $item->kecamatan?->nama_kecamatan ?? '-',
                'bulan' => $periode
                    ? $tanggalMulai->translatedFormat('F Y')
                    : 'Semua Periode',
                'pemeriksaan_ibu' => $pemeriksaanIbu,
                'pemeriksaan_anak' => $pemeriksaanAnak,
                'kegiatan_posyandu' => $jumlahKegiatan,
            ];
        });
    

        /*
         * 6. KONDISI DATA KOSONG
         */
        $kosong = match ($tab) {
            'rekap-kesehatan' => (
                $ringkasan['ibu_hamil']
                + $ringkasan['anak']
                + $ringkasan['ibu_risiko_tinggi']
                + ($ringkasan['anak_stunting'] ?? 0)
            ) === 0,

           'laporan-kegiatan' => (
                $jadwalPemeriksaanIbu->isEmpty()
                && $kegiatanPosyandu->isEmpty()
            ),
            'data-risiko' => $dataRisiko->isEmpty(),

            'rekap-kegiatan' => $rekapKegiatan->sum(
                fn ($item) => $item->pemeriksaan_ibu
                    + $item->pemeriksaan_anak
                    + $item->kegiatan_posyandu
            ) === 0,

            default => true,
        };

        $pesanKosong = 'Belum ada data laporan pada periode dan Puskesmas yang dipilih.';

     $judulTab = [
    'rekap-kesehatan' => 'Rekap Kesehatan',
    'laporan-kegiatan' => 'Laporan Kegiatan',
    'data-risiko' => 'Data Risiko',
    'rekap-kegiatan' => 'Rekap Kegiatan',
];

    return compact(
    'puskesmas',
    'puskesmasId',
    'periode',
    'tab',
    'namaPuskesmas',
    'judulTab',
    'rekapPuskesmas',
    'jadwalPemeriksaanIbu',
    'kegiatanPosyandu',
    'ringkasanKegiatan',
    'grafikLaporanKegiatan',
    'dataRisiko',
    'grafikDataRisiko',
    'rekapKegiatan',
    'ringkasan',
    'kosong',
    'pesanKosong'
);
    }

    /**
     * Mengambil pemeriksaan Ibu paling baru sampai tanggal tertentu.
     */
    private function pemeriksaanIbuTerakhirSampai(?string $batasTanggal)
    {
        return PemeriksaanIbu::query()
            ->when($batasTanggal, function ($q) use ($batasTanggal) {
                $q->whereDate('tgl_pemeriksaan', '<=', $batasTanggal);
            })
            ->whereNotExists(function ($subquery) use ($batasTanggal) {
                $subquery->selectRaw('1')
                    ->from('pemeriksaan_ibu as terbaru')
                    ->whereColumn('terbaru.ibu_id', 'pemeriksaan_ibu.ibu_id')
                    ->where(function ($q) {
                        $q->whereColumn(
                            'terbaru.tgl_pemeriksaan',
                            '>',
                            'pemeriksaan_ibu.tgl_pemeriksaan'
                        )->orWhere(function ($sameDate) {
                            $sameDate->whereColumn(
                                'terbaru.tgl_pemeriksaan',
                                '=',
                                'pemeriksaan_ibu.tgl_pemeriksaan'
                            )->whereColumn('terbaru.id', '>', 'pemeriksaan_ibu.id');
                        });
                    })
                    ->when($batasTanggal, function ($q) use ($batasTanggal) {
                        $q->whereDate('terbaru.tgl_pemeriksaan', '<=', $batasTanggal);
                    });
            });
    }


/**
 * Mengambil pemeriksaan Ibu terbaru hanya dalam periode yang dipilih.
 * Jika periode tidak dipilih, mengambil pemeriksaan terbaru sepanjang riwayat.
 */
private function pemeriksaanIbuTerakhirDalamPeriode(
    ?string $tanggalMulai,
    ?string $tanggalAkhir
) {
    return PemeriksaanIbu::query()
        ->when($tanggalMulai && $tanggalAkhir, function ($q) use ($tanggalMulai, $tanggalAkhir) {
            $q->whereBetween('tgl_pemeriksaan', [
                $tanggalMulai,
                $tanggalAkhir,
            ]);
        })
        ->whereNotExists(function ($subquery) use ($tanggalMulai, $tanggalAkhir) {
            $subquery->selectRaw('1')
                ->from('pemeriksaan_ibu as terbaru')
                ->whereColumn(
                    'terbaru.ibu_id',
                    'pemeriksaan_ibu.ibu_id'
                )
                ->when($tanggalMulai && $tanggalAkhir, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                    $q->whereBetween('terbaru.tgl_pemeriksaan', [
                        $tanggalMulai,
                        $tanggalAkhir,
                    ]);
                })
                ->where(function ($q) {
                    $q->whereColumn(
                        'terbaru.tgl_pemeriksaan',
                        '>',
                        'pemeriksaan_ibu.tgl_pemeriksaan'
                    )
                    ->orWhere(function ($sameDate) {
                        $sameDate->whereColumn(
                            'terbaru.tgl_pemeriksaan',
                            '=',
                            'pemeriksaan_ibu.tgl_pemeriksaan'
                        )->whereColumn(
                            'terbaru.id',
                            '>',
                            'pemeriksaan_ibu.id'
                        );
                    });
                });
        });
}

    /**
     * Mengambil pemeriksaan Anak paling baru sampai tanggal tertentu.
     */
    private function pemeriksaanAnakTerakhirSampai(?string $batasTanggal)
    {
        return PemeriksaanPosyandu::query()
            ->when($batasTanggal, function ($q) use ($batasTanggal) {
                $q->whereDate('tgl_pemeriksaan', '<=', $batasTanggal);
            })
            ->whereNotExists(function ($subquery) use ($batasTanggal) {
                $subquery->selectRaw('1')
                    ->from('pemeriksaan_posyandu as terbaru')
                    ->whereColumn('terbaru.anak_id', 'pemeriksaan_posyandu.anak_id')
                    ->where(function ($q) {
                        $q->whereColumn(
                            'terbaru.tgl_pemeriksaan',
                            '>',
                            'pemeriksaan_posyandu.tgl_pemeriksaan'
                        )->orWhere(function ($sameDate) {
                            $sameDate->whereColumn(
                                'terbaru.tgl_pemeriksaan',
                                '=',
                                'pemeriksaan_posyandu.tgl_pemeriksaan'
                            )->whereColumn(
                                'terbaru.id',
                                '>',
                                'pemeriksaan_posyandu.id'
                            );
                        });
                    })
                    ->when($batasTanggal, function ($q) use ($batasTanggal) {
                        $q->whereDate('terbaru.tgl_pemeriksaan', '<=', $batasTanggal);
                    });
            });
    }

    private function puskesmasMappingType(): string
    {
        if (Schema::hasColumn('wilayah_kerja', 'puskesmas_id')) {
            return 'wilayah';
        }

        if (
            Schema::hasColumn('wilayah_kerja', 'kelurahan_desa_id')
            && Schema::hasColumn('kelurahan_desa', 'puskesmas_id')
        ) {
            return 'kelurahan';
        }

        if (
            Schema::hasColumn('wilayah_kerja', 'kelurahan_desa_id')
            && Schema::hasColumn('kelurahan_desa', 'kecamatan_id')
            && Schema::hasColumn('puskesmas', 'kecamatan_id')
        ) {
            return 'kecamatan';
        }

        throw new RuntimeException(
            'Hubungan wilayah kerja dengan Puskesmas belum ditemukan.'
        );
    }

    private function applyPuskesmasToWilayah(
        $query,
        int|array $puskesmasId,
        string $mappingType
    ): void {
        $ids = is_array($puskesmasId) ? array_values($puskesmasId) : [$puskesmasId];
        $useIn = is_array($puskesmasId);

        if ($mappingType === 'wilayah') {
            $useIn ? $query->whereIn('puskesmas_id', $ids) : $query->where('puskesmas_id', $ids[0]);
            return;
        }

        if ($mappingType === 'kelurahan') {
            $query->whereHas('kelurahanDesa', function ($q) use ($ids, $useIn) {
                $useIn ? $q->whereIn('puskesmas_id', $ids) : $q->where('puskesmas_id', $ids[0]);
            });
            return;
        }

        $kecamatanIds = DB::table('puskesmas')
            ->whereIn('id', $ids)
            ->pluck('kecamatan_id')
            ->filter()
            ->all();

        $query->whereHas('kelurahanDesa', function ($q) use ($kecamatanIds) {
            $q->whereIn('kecamatan_id', $kecamatanIds ?: [-1]);
        });
    }

    private function getPuskesmasIdForWilayahByRw(int $rwId, string $mappingType, array $allowedIds = []): ?int
    {
        if ($rwId <= 0) {
            return null;
        }
        $wilayahId = DB::table('wilayah_kerja')->where('rw_id', $rwId)->value('id');
        if ($wilayahId) {
            $id = $this->getPuskesmasIdForWilayah((int) $wilayahId, $mappingType, $allowedIds);
            if ($id) return $id;
        }

        if (Schema::hasTable('rw') && Schema::hasColumn('rw', 'kelurahan_desa_id')) {
            $kelurahanId = DB::table('rw')->where('id', $rwId)->value('kelurahan_desa_id');
            if ($kelurahanId) {
                if (Schema::hasColumn('kelurahan_desa', 'puskesmas_id')) {
                    $id = DB::table('kelurahan_desa')->where('id', $kelurahanId)->value('puskesmas_id');
                    if ($id && (empty($allowedIds) || in_array((int) $id, $allowedIds, true))) {
                        return (int) $id;
                    }
                }
                $id = DB::table('kelurahan_desa as kd')
                    ->join('puskesmas as p', 'p.kecamatan_id', '=', 'kd.kecamatan_id')
                    ->where('kd.id', $kelurahanId)
                    ->when(!empty($allowedIds), fn ($q) => $q->whereIn('p.id', $allowedIds))
                    ->value('p.id');
                if ($id) return (int) $id;
            }
        }

        return null;
    }

    private function getPuskesmasIdForWilayah(
        int $wilayahId,
        string $mappingType,
        array $allowedIds = []
    ): ?int {
        if ($mappingType === 'wilayah') {
            $id = DB::table('wilayah_kerja')
                ->where('id', $wilayahId)
                ->value('puskesmas_id');

            return $id ? (int) $id : null;
        }

        if ($mappingType === 'kelurahan') {
            $id = DB::table('wilayah_kerja as wk')
                ->join('kelurahan_desa as kd', 'kd.id', '=', 'wk.kelurahan_desa_id')
                ->where('wk.id', $wilayahId)
                ->value('kd.puskesmas_id');

            return $id ? (int) $id : null;
        }

        $q = DB::table('wilayah_kerja as wk')
            ->join('kelurahan_desa as kd', 'kd.id', '=', 'wk.kelurahan_desa_id')
            ->join('puskesmas as p', 'p.kecamatan_id', '=', 'kd.kecamatan_id')
            ->where('wk.id', $wilayahId);
        if (!empty($allowedIds)) {
            $q->whereIn('p.id', $allowedIds);
        }
        $id = $q->value('p.id');

        return $id ? (int) $id : null;
    }

    private function stuntingColumn(): ?string
    {
        foreach (['status_stunting', 'is_stunting', 'stunting'] as $column) {
            if (Schema::hasColumn('pemeriksaan_posyandu', $column)) {
                return $column;
            }
        }

        return null;
    }

    private function applyStuntingCondition($query, string $column): void
    {
        if (in_array($column, ['is_stunting', 'stunting'], true)) {
            $query->where($column, 1);
            return;
        }

        $query->whereIn($column, ['pendek', 'sangat_pendek']);
    }

    private function getStuntingLabel($pemeriksaan, ?string $column): string
    {
        if (!$column) {
            return 'Belum dihitung';
        }

        $value = $pemeriksaan->{$column} ?? null;

        if ($value === null || $value === '') {
            return 'Belum dihitung';
        }

        if (in_array($column, ['is_stunting', 'stunting'], true)) {
            return (bool) $value ? 'Stunting' : 'Tidak Stunting';
        }

        $value = strtolower(trim((string) $value));

        if ($value === 'sangat_pendek') {
            return 'Sangat Pendek';
        }

        if ($value === 'pendek') {
            return 'Pendek';
        }

        if ($value === 'normal') {
        return 'Normal';
        }

        if ($value === 'waspada') {
            return 'Normal (Waspada)';
        }

        return ucfirst($value);
    }

    private function getNamaKelurahanDesa($wilayah): string
    {
        $kelurahan = $wilayah?->kelurahanDesa;

        if (!$kelurahan) {
            return '-';
        }

        foreach ([
            'nama_kelurahan_desa',
            'nama_kelurahan',
            'nama_desa',
            'nama',
        ] as $column) {
            if ($kelurahan->{$column} ?? null) {
                return (string) $kelurahan->{$column};
            }
        }

        return '-';
    }

    private function getNamaPosyandu($kegiatan): string
    {
        foreach (['nama_posyandu', 'posyandu'] as $column) {
            if ($kegiatan->{$column} ?? null) {
                return (string) $kegiatan->{$column};
            }
        }

        $rw = null;
        if ($kegiatan->rw_id && Schema::hasTable('rw')) {
            $rw = \App\Models\Rw::with('kelurahanDesa')->find($kegiatan->rw_id);
        }
        if (!$rw && $kegiatan->relationLoaded('wilayah') && $kegiatan->wilayah) {
            $rw = $kegiatan->wilayah->rw;
            if (!$rw && $kegiatan->wilayah->rw_id && Schema::hasTable('rw')) {
                $rw = \App\Models\Rw::with('kelurahanDesa')->find($kegiatan->wilayah->rw_id);
            }
            if ($rw && !$rw->relationLoaded('kelurahanDesa')) {
                $rw->load('kelurahanDesa');
            }
        }

        if ($rw) {
            $no = $rw->nomor_rw ?? $rw->nama_rw ?? $rw->kode_rw ?? null;
            $namaRw = $no ? (stripos((string) $no, 'rw') === 0 ? (string) $no : 'RW '.(string) $no) : ('RW '.$rw->id);
            $desa = $rw->kelurahanDesa?->nama_kelurahan_desa;
            return $desa ? $namaRw.' - '.$desa : $namaRw;
        }

        if ($kegiatan->rw_id) {
            return 'RW '.$kegiatan->rw_id;
        }

        return 'Posyandu';
    }
}