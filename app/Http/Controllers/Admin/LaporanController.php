<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use App\Models\WilayahKerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Validasi filter
        |--------------------------------------------------------------------------
        */

        $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
            'wilayah_id' => ['nullable', 'integer'],
        ]);

        /*
        |--------------------------------------------------------------------------
        | 2. Puskesmas milik Admin
        |--------------------------------------------------------------------------
        */

        $admin = $request->user()
            ->loadMissing('admin')
            ->admin;

        abort_unless(
            $admin && $admin->puskesmas_id,
            403,
            'Akun Admin belum terhubung dengan Puskesmas.'
        );

        $puskesmasId = (int) $admin->puskesmas_id;

        /*
        |--------------------------------------------------------------------------
        | 3. Wilayah kerja milik Puskesmas Admin
        |--------------------------------------------------------------------------
        */

        $wilayah = WilayahKerja::query()
            ->where('puskesmas_id', $puskesmasId)
            ->with('kelurahanDesa')
            ->orderBy('nama_wilayah')
            ->get();

        $wilayahTerpilih = $request->input('wilayah_id');

        if ($wilayahTerpilih !== null && $wilayahTerpilih !== '') {
            $wilayahKerjaTerpilih = $wilayah->firstWhere('id', (int) $wilayahTerpilih);

            // Admin tidak boleh melihat wilayah Puskesmas lain.
            abort_unless($wilayahKerjaTerpilih, 404);

            $wilayahTerpilih = (int) $wilayahTerpilih;
            $daftarWilayah = $wilayah->where('id', $wilayahTerpilih)->values();
        } else {
            $wilayahTerpilih = null;
            $wilayahKerjaTerpilih = null;
            $daftarWilayah = $wilayah;
        }

        $wilayahIds = $daftarWilayah->pluck('id')->all();

        $namaWilayah = DB::table('puskesmas')
            ->where('id', $puskesmasId)
            ->value('nama_puskesmas') ?? 'Puskesmas';

        /*
        |--------------------------------------------------------------------------
        | 4. Periode laporan
        |--------------------------------------------------------------------------
        */

        $periode = $request->input('periode');

        if ($periode) {
            $tanggalMulai = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
            $tanggalAkhir = $tanggalMulai->copy()->endOfMonth();
            $labelPeriode = $tanggalMulai->translatedFormat('F Y');
        } else {
            $tanggalMulai = Carbon::parse('1900-01-01')->startOfDay();
            $tanggalAkhir = Carbon::parse('9999-12-31')->endOfDay();
            $labelPeriode = 'Semua Periode';
        }

        $tanggalAwalString = $tanggalMulai->toDateString();
        $tanggalAkhirString = $tanggalAkhir->toDateString();

        /*
        |--------------------------------------------------------------------------
        | Helper kecil
        |--------------------------------------------------------------------------
        */

        // Paginasi untuk collection biasa.
        $paginasi = function (Collection $items) use ($request) {
            $halaman = LengthAwarePaginator::resolveCurrentPage();

            return new LengthAwarePaginator(
                $items->forPage($halaman, self::PER_HALAMAN)->values(),
                $items->count(),
                self::PER_HALAMAN,
                $halaman,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        };

        // Label RW: "RW 01".
        // CATATAN: sesuaikan nama kolom di tabel RW Anda (nama_rw / nomor_rw).
        $labelRw = function ($rw) {
            if (! $rw) {
                return '-';
            }

            $nilai = $rw->nama_rw ?? $rw->nomor_rw ?? null;

            if ($nilai === null || $nilai === '') {
                return '-';
            }

            $nilai = (string) $nilai;

            return str_starts_with(strtoupper($nilai), 'RW')
                ? $nilai
                : 'RW ' . str_pad($nilai, 2, '0', STR_PAD_LEFT);
        };

        /*
        |--------------------------------------------------------------------------
        | 5. Filter kegiatan Posyandu untuk cakupan Admin
        |--------------------------------------------------------------------------
        */

        $filterKegiatanPuskesmas = function ($query) use (
            $puskesmasId,
            $wilayahIds,
            $wilayahKerjaTerpilih
        ) {
            $query->where(function ($scope) use (
                $puskesmasId,
                $wilayahIds,
                $wilayahKerjaTerpilih
            ) {
                $scope->whereIn('id_wilayah', $wilayahIds);

                if ($wilayahKerjaTerpilih && $wilayahKerjaTerpilih->kelurahan_desa_id) {
                    $scope->orWhereHas(
                        'rw.kelurahanDesa',
                        fn ($kelurahan) => $kelurahan->where(
                            'id',
                            $wilayahKerjaTerpilih->kelurahan_desa_id
                        )
                    );
                } elseif (! $wilayahKerjaTerpilih) {
                    $scope->orWhereHas(
                        'rw.kelurahanDesa',
                        fn ($kelurahan) => $kelurahan->where('puskesmas_id', $puskesmasId)
                    );
                }
            });
        };

        /*
        |--------------------------------------------------------------------------
        | 6. Filter kegiatan berdasarkan satu wilayah
        |--------------------------------------------------------------------------
        */

        $filterKegiatanPerWilayah = function ($query, $wilayahItem) use (
            $tanggalAwalString,
            $tanggalAkhirString
        ) {
            $query->whereBetween('tanggal', [$tanggalAwalString, $tanggalAkhirString]);

            $query->where(function ($scope) use ($wilayahItem) {
                $scope->where('id_wilayah', $wilayahItem->id);

                if ($wilayahItem->kelurahan_desa_id) {
                    $scope->orWhereHas(
                        'rw.kelurahanDesa',
                        fn ($kelurahan) => $kelurahan->where(
                            'id',
                            $wilayahItem->kelurahan_desa_id
                        )
                    );
                }
            });
        };

        /*
        |--------------------------------------------------------------------------
        | 7. Query pemeriksaan terakhir setiap anak
        |--------------------------------------------------------------------------
        */

        $buatQueryAnakTerakhir = function ($wilayahItem = null) use (
            $wilayahIds,
            $tanggalAwalString,
            $tanggalAkhirString,
            $filterKegiatanPuskesmas,
            $filterKegiatanPerWilayah
        ) {
            $query = PemeriksaanPosyandu::query()->terakhirPerAnak();

<<<<<<< Updated upstream
            $query->whereHas(
                'kegiatan',
                function ($kegiatan) use (
                    $wilayahItem,
                    $tanggalAwalString,
                    $tanggalAkhirString,
                    $filterKegiatanPuskesmas,
                    $filterKegiatanPerWilayah
                ) {
                    if ($wilayahItem) {
                        $filterKegiatanPerWilayah($kegiatan, $wilayahItem);
                    } else {
                        $kegiatan->whereBetween('tanggal', [
                            $tanggalAwalString,
                            $tanggalAkhirString,
                        ]);
=======
            $query->whereHas('kegiatan', function ($kegiatan) use (
                $wilayahItem,
                $tanggalAwalString,
                $tanggalAkhirString,
                $filterKegiatanPuskesmas,
                $filterKegiatanPerWilayah
            ) {
                if ($wilayahItem) {
                    $filterKegiatanPerWilayah(
                        $kegiatan,
                        $wilayahItem
                    );
                } else {
                    $kegiatan->whereBetween('tanggal', [
                        $tanggalAwalString,
                        $tanggalAkhirString,
                    ]);

                    $filterKegiatanPuskesmas($kegiatan);
                }
            });

            $query->whereHas('anak.ibu', function ($ibu) use (
                $wilayahIds,
                $wilayahItem
            ) {
                if ($wilayahItem) {
                    $ibu->where(
                        'wilayah_kerja_id',
                        $wilayahItem->id
                    );
                } else {
                    $ibu->whereIn('wilayah_kerja_id', $wilayahIds);
                }
            });

            return $query;
        };

        /*
        |--------------------------------------------------------------------------
        | 6. QUERY PEMERIKSAAN TERAKHIR IBU
        |--------------------------------------------------------------------------
        */

        $buatQueryIbuTerakhir = function (
            $wilayahItem = null
        ) use (
            $wilayahIds,
            $tanggalAwalString,
            $tanggalAkhirString
        ) {
           $query = PemeriksaanIbu::query()
    ->terakhirPerIbuDalamPeriode(
        $tanggalAwalString,
        $tanggalAkhirString
    );
>>>>>>> Stashed changes

                        $filterKegiatanPuskesmas($kegiatan);
                    }
                }
            );

            $query->whereHas(
                'anak.ibu',
                function ($ibu) use ($wilayahIds, $wilayahItem) {
                    if ($wilayahItem) {
                        $ibu->where('wilayah_kerja_id', $wilayahItem->id);
                    } else {
                        $ibu->whereIn('wilayah_kerja_id', $wilayahIds);
                    }
                }
            );

            return $query;
        };

<<<<<<< Updated upstream
=======
       
        
>>>>>>> Stashed changes
        /*
        |--------------------------------------------------------------------------
        | 8. TAB REKAP KESEHATAN: rekap per kelurahan/desa
        |--------------------------------------------------------------------------
        | Kolom: ibu hamil, anak, risiko rendah/sedang/tinggi, stunting.
        */

        $rekapWilayahSemua = $daftarWilayah->map(
            function ($wilayahItem) use (
                $tanggalMulai,
                $tanggalAkhir,
                $tanggalAwalString,
                $tanggalAkhirString,
                $buatQueryAnakTerakhir
            ) {
                $ibuHamil = Ibu::query()
                    ->where('wilayah_kerja_id', $wilayahItem->id)
                    ->whereBetween('tanggal_pemeriksaan_awal', [
                        $tanggalAwalString,
                        $tanggalAkhirString,
                    ])
                    ->count();

                $anak = Anak::query()
                    ->whereBetween('created_at', [
                        $tanggalMulai->copy()->startOfDay(),
                        $tanggalAkhir->copy()->endOfDay(),
                    ])
                    ->whereHas(
                        'ibu',
                        fn ($q) => $q->where('wilayah_kerja_id', $wilayahItem->id)
                    )
                    ->count();

                $hitungRisiko = fn (string $tingkat) => $buatQueryAnakTerakhir($wilayahItem)
                    ->where('tingkat_risiko', $tingkat)
                    ->distinct()
                    ->count('anak_id');

                $stunting = $buatQueryAnakTerakhir($wilayahItem)
                    ->whereIn('status_stunting', [
                        PemeriksaanPosyandu::STUNTING_PENDEK,
                        PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                    ])
                    ->distinct()
                    ->count('anak_id');

                return (object) [
                    'nama_wilayah' => $wilayahItem->nama_wilayah,
                    'ibu_hamil' => $ibuHamil,
                    'anak' => $anak,
                    'risiko_rendah' => $hitungRisiko(PemeriksaanPosyandu::RISIKO_RENDAH),
                    'risiko_sedang' => $hitungRisiko(PemeriksaanPosyandu::RISIKO_SEDANG),
                    'risiko_tinggi' => $hitungRisiko(PemeriksaanPosyandu::RISIKO_TINGGI),
                    'stunting' => $stunting,
                ];
            }
        );

        // Jumlah ibu dengan pemeriksaan terakhir "perlu perhatian" (risiko tinggi).
        $ibuRisikoTinggi = PemeriksaanIbu::query()
            ->terakhirPerIbu()
            ->where('status_kesehatan', PemeriksaanIbu::PERLU_PERHATIAN)
            ->whereBetween('tgl_pemeriksaan', [$tanggalAwalString, $tanggalAkhirString])
            ->whereHas(
                'ibu',
                fn ($q) => $q->whereIn('wilayah_kerja_id', $wilayahIds)
            )
            ->distinct()
            ->count('ibu_id');

        $ringkasan = [
            'ibu_hamil' => $rekapWilayahSemua->sum('ibu_hamil'),
            'anak' => $rekapWilayahSemua->sum('anak'),
            'ibu_risiko_tinggi' => $ibuRisikoTinggi,
            'anak_stunting' => $rekapWilayahSemua->sum('stunting'),
            // Dipakai blade untuk mendeteksi data kosong.
            'total_data' => $rekapWilayahSemua->sum('risiko_rendah')
                + $rekapWilayahSemua->sum('risiko_sedang')
                + $rekapWilayahSemua->sum('risiko_tinggi'),
        ];

        $rekapWilayah = $paginasi($rekapWilayahSemua);

        /*
        |--------------------------------------------------------------------------
        | 9. TAB LAPORAN KEGIATAN
        |--------------------------------------------------------------------------
        | Kolom: tanggal, jenis kegiatan, kelurahan/desa, posyandu, lokasi,
        | anak diperiksa.
        */

        $kegiatanSemua = KegiatanPosyandu::query()
            ->with(['wilayah', 'rw.kelurahanDesa'])
            ->addSelect([
                'anak_diperiksa' => PemeriksaanPosyandu::query()
                    ->selectRaw('COUNT(DISTINCT pemeriksaan_posyandu.anak_id)')
                    ->whereColumn(
                        'pemeriksaan_posyandu.kegiatan_posyandu_id',
                        'kegiatan_posyandu.id'
                    ),
            ])
            ->whereBetween('tanggal', [$tanggalAwalString, $tanggalAkhirString])
            ->where($filterKegiatanPuskesmas)
            ->orderBy('tanggal')
            ->get();

        $ringkasanKegiatan = [
            'jumlah_kegiatan' => $kegiatanSemua->count(),
            'anak_diperiksa' => $kegiatanSemua->sum('anak_diperiksa'),
        ];

        $kegiatanPosyandu = $paginasi(
            $kegiatanSemua->map(fn ($k) => (object) [
                'tanggal' => $k->tanggal,
                'jenis_kegiatan' => $k->jenis_kegiatan,
                'kelurahan' => $k->rw?->kelurahanDesa?->nama_kelurahan_desa
                    ?? $k->wilayah?->nama_wilayah
                    ?? '-',
                'posyandu' => $k->rw ? 'Posyandu ' . $labelRw($k->rw) : '-',
                'lokasi' => $k->lokasi,
                'anak_diperiksa' => (int) $k->anak_diperiksa,
            ])
        );

        /*
        |--------------------------------------------------------------------------
        | 10. TAB DATA RISIKO
        |--------------------------------------------------------------------------
        | Kolom: nama, jenis, kelurahan/desa, posyandu, risiko, stunting,
        | pemeriksaan terakhir.
        */

        $dataRisiko = collect();

        $risikoIbu = PemeriksaanIbu::query()
            ->with(['ibu.user', 'ibu.wilayahKerja'])
            ->terakhirPerIbu()
            ->where('status_kesehatan', PemeriksaanIbu::PERLU_PERHATIAN)
            ->whereBetween('tgl_pemeriksaan', [$tanggalAwalString, $tanggalAkhirString])
            ->whereHas(
                'ibu',
                fn ($q) => $q->whereIn('wilayah_kerja_id', $wilayahIds)
            )
            ->get();

        foreach ($risikoIbu as $pemeriksaan) {
            $dataRisiko->push((object) [
                'nama' => $pemeriksaan->ibu?->user?->name ?? '-',
                'jenis' => 'Ibu hamil',
                'wilayah' => $pemeriksaan->ibu?->wilayahKerja?->nama_wilayah ?? '-',
                // CATATAN: sesuaikan jika relasi RW pada model Ibu berbeda.
                'posyandu' => $labelRw($pemeriksaan->ibu?->rw ?? null),
                'risiko' => 'Tinggi',
                'stunting' => null,
                'tanggal' => $pemeriksaan->tgl_pemeriksaan,
            ]);
        }

        $risikoAnak = $buatQueryAnakTerakhir()
            ->with(['anak.ibu.user', 'anak.ibu.wilayahKerja', 'kegiatan.rw.kelurahanDesa'])
            ->where(function ($query) {
                $query->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_TINGGI)
                    ->orWhereIn('status_stunting', [
                        PemeriksaanPosyandu::STUNTING_PENDEK,
                        PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                    ]);
            })
            ->get();

        foreach ($risikoAnak as $pemeriksaan) {
            $namaIbu = $pemeriksaan->anak?->ibu?->user?->name;
            $namaAnak = $pemeriksaan->anak?->nama_anak ?? '-';

            $dataRisiko->push((object) [
                'nama' => $namaIbu ? "{$namaAnak} (anak {$namaIbu})" : $namaAnak,
                'jenis' => 'Anak',
                'wilayah' => $pemeriksaan->anak?->ibu?->wilayahKerja?->nama_wilayah
                    ?? $pemeriksaan->kegiatan?->rw?->kelurahanDesa?->nama_kelurahan_desa
                    ?? '-',
                'posyandu' => $labelRw($pemeriksaan->kegiatan?->rw),
                'risiko' => $pemeriksaan->tingkat_risiko === PemeriksaanPosyandu::RISIKO_TINGGI
                    ? 'Tinggi'
                    : null,
                'stunting' => match ($pemeriksaan->status_stunting) {
                    PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK => 'Sangat pendek',
                    PemeriksaanPosyandu::STUNTING_PENDEK => 'Pendek',
                    default => null,
                },
                'tanggal' => $pemeriksaan->tgl_pemeriksaan
                    ?? $pemeriksaan->kegiatan?->tanggal,
            ]);
        }

        $dataRisiko = $paginasi(
            $dataRisiko
                ->sortByDesc(fn ($item) => $item->tanggal
                    ? Carbon::parse($item->tanggal)->timestamp
                    : 0)
                ->values()
        );

        /*
        |--------------------------------------------------------------------------
        | 11. TAB REKAP KEGIATAN (rekap pemeriksaan)
        |--------------------------------------------------------------------------
        */

        $jumlahPemeriksaanIbu = PemeriksaanIbu::query()
            ->whereBetween('tgl_pemeriksaan', [$tanggalAwalString, $tanggalAkhirString])
            ->whereHas(
                'ibu',
                fn ($q) => $q->whereIn('wilayah_kerja_id', $wilayahIds)
            )
            ->count();

        $jumlahPemeriksaanAnak = PemeriksaanPosyandu::query()
            ->whereHas(
                'kegiatan',
                function ($query) use (
                    $tanggalAwalString,
                    $tanggalAkhirString,
                    $filterKegiatanPuskesmas
                ) {
                    $query->whereBetween('tanggal', [$tanggalAwalString, $tanggalAkhirString]);
                    $filterKegiatanPuskesmas($query);
                }
            )
            ->count();

        $rekapPemeriksaan = collect([
            (object) [
                'bulan' => $labelPeriode,
                'pemeriksaan_ibu' => $jumlahPemeriksaanIbu,
                'pemeriksaan_anak' => $jumlahPemeriksaanAnak,
                'kegiatan_posyandu' => $ringkasanKegiatan['jumlah_kegiatan'],
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | 12. Pilihan periode
        |--------------------------------------------------------------------------
        */

        $periodeOptions = collect()
            ->merge(
                KegiatanPosyandu::query()
                    ->where($filterKegiatanPuskesmas)
                    ->pluck('tanggal')
            )
            ->merge(
                PemeriksaanIbu::query()
                    ->whereHas(
                        'ibu',
                        fn ($q) => $q->whereIn('wilayah_kerja_id', $wilayahIds)
                    )
                    ->pluck('tgl_pemeriksaan')
            )
            ->filter()
            ->map(fn ($tanggal) => Carbon::parse($tanggal)->format('Y-m'))
            ->unique()
            ->sortDesc()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | 13. Kirim ke Blade
        |--------------------------------------------------------------------------
        */

        return view('admin.laporan.index', compact(
            'wilayah',
            'wilayahTerpilih',
            'namaWilayah',
            'rekapWilayah',
            'ringkasan',
            'ringkasanKegiatan',
            'periode',
            'periodeOptions',
            'labelPeriode',
            'kegiatanPosyandu',
            'dataRisiko',
            'rekapPemeriksaan'
        ))->with('base', 'admin');
    }
}
