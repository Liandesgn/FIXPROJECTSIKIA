<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\JadwalPemeriksaan;
use App\Enums\StatusKehamilanEnum;
use App\Support\DampakRisiko;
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
        return view('admin.laporan.index', $this->buildData($request))->with('base', 'admin');
    }

    /** Dipakai halaman laporan dan PDF, supaya angkanya selalu sama. */
    public function buildData(Request $request): array
    {
        $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
            'wilayah_id' => ['nullable', 'integer'],
            'tab' => [
                'nullable',
                'in:rekap-kesehatan,kegiatan-posyandu,data-risiko,rekap-pemeriksaan',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | 1. DATA ADMIN DAN WILAYAH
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

        // Ambil semua wilayah kerja milik Puskesmas.
        $semuaWilayah = WilayahKerja::query()
            ->where('puskesmas_id', $puskesmasId)
            ->with('kelurahanDesa')
            ->orderBy('id')
            ->get()
            ->filter(fn ($item) => $item->kelurahanDesa)
            ->groupBy('kelurahan_desa_id')
            ->map(function ($items) {
                // Satu Kelurahan/Desa hanya ditampilkan satu kali.
                $wilayahItem = $items->first();

                // Simpan semua ID wilayah kerja (RW) dalam desa tersebut.
                $wilayahItem->wilayah_ids = $items
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                // Nama yang ditampilkan hanya nama Kelurahan/Desa.
                $wilayahItem->nama_wilayah =
                    $wilayahItem->kelurahanDesa->nama_kelurahan_desa;

                return $wilayahItem;
            })
            ->sortBy('nama_wilayah', SORT_NATURAL)
            ->values();

        $wilayah = $semuaWilayah;

        $wilayahTerpilih = $request->input('wilayah_id');
        $wilayahKerjaTerpilih = null;

        if ($wilayahTerpilih !== null && $wilayahTerpilih !== '') {
            // Cari berdasarkan seluruh ID RW dalam Kelurahan/Desa.
            $wilayahKerjaTerpilih = $semuaWilayah->first(
                fn ($item) => in_array(
                    (int) $wilayahTerpilih,
                    $item->wilayah_ids
                )
            );

            abort_unless($wilayahKerjaTerpilih, 404);

            // Gunakan ID perwakilan agar sesuai dengan dropdown.
            $wilayahTerpilih = (int) $wilayahKerjaTerpilih->id;

            $daftarWilayah = collect([$wilayahKerjaTerpilih]);
        } else {
            $wilayahTerpilih = null;
            $daftarWilayah = $semuaWilayah;
        }

        // Seluruh ID wilayah kerja tetap digunakan untuk mengambil data.
        $wilayahIds = $daftarWilayah
            ->flatMap(fn ($item) => $item->wilayah_ids)
            ->unique()
            ->values()
            ->all();

        // Pemetaan ID RW ke ID perwakilan Kelurahan/Desa.
        $wilayahIdPerId = [];

        foreach ($semuaWilayah as $item) {
            foreach ($item->wilayah_ids as $id) {
                $wilayahIdPerId[$id] = $item->id;
            }
        }

        $namaWilayah = DB::table('puskesmas')
            ->where('id', $puskesmasId)
            ->value('nama_puskesmas') ?? 'Puskesmas';

        /*
        |--------------------------------------------------------------------------
        | 2. PERIODE LAPORAN
        |--------------------------------------------------------------------------
        */

        $periode = $request->input('periode');

        if ($periode) {
            $tanggalMulai = Carbon::createFromFormat('!Y-m', $periode)
                ->startOfMonth();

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
        | 3. HELPER
        |--------------------------------------------------------------------------
        */

        $paginasi = function (
            Collection $items,
            string $pageName = 'page'
        ) use ($request) {
            $halaman = LengthAwarePaginator::resolveCurrentPage($pageName);

            return new LengthAwarePaginator(
                $items->forPage($halaman, self::PER_HALAMAN)->values(),
                $items->count(),
                self::PER_HALAMAN,
                $halaman,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                    'pageName' => $pageName,
                ]
            );
        };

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
        | 4. FILTER KEGIATAN POSYANDU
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

                if (
                    $wilayahKerjaTerpilih
                    && $wilayahKerjaTerpilih->kelurahan_desa_id
                ) {
                    $scope->orWhereHas(
                        'rw.kelurahanDesa',
                        fn ($kelurahan) => $kelurahan
                            ->where(
                                'id',
                                $wilayahKerjaTerpilih->kelurahan_desa_id
                            )
                            ->where('puskesmas_id', $puskesmasId)
                    );
                } elseif (! $wilayahKerjaTerpilih) {
                    $scope->orWhereHas(
                        'rw.kelurahanDesa',
                        fn ($kelurahan) => $kelurahan
                            ->where('puskesmas_id', $puskesmasId)
                    );
                }
            });
        };

        $filterKegiatanPerWilayah = function (
            $query,
            $wilayahItem
        ) use (
            $tanggalAwalString,
            $tanggalAkhirString,
            $puskesmasId
        ) {
            $query->whereBetween('tanggal', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ]);

            $query->where(function ($scope) use (
                $wilayahItem,
                $puskesmasId
            ) {
                // Ambil kegiatan dari seluruh RW dalam Kelurahan/Desa.
                $scope->whereIn(
                    'id_wilayah',
                    $wilayahItem->wilayah_ids
                );

                if ($wilayahItem->kelurahan_desa_id) {
                    $scope->orWhereHas(
                        'rw.kelurahanDesa',
                        fn ($kelurahan) => $kelurahan
                            ->where(
                                'id',
                                $wilayahItem->kelurahan_desa_id
                            )
                            ->where('puskesmas_id', $puskesmasId)
                    );
                }
            });
        };

        /*
        |--------------------------------------------------------------------------
        | 5. QUERY PEMERIKSAAN TERAKHIR ANAK
        |--------------------------------------------------------------------------
        */

        $buatQueryAnakTerakhir = function (
            $wilayahItem = null
        ) use (
            $wilayahIds,
            $tanggalAwalString,
            $tanggalAkhirString,
            $filterKegiatanPuskesmas,
            $filterKegiatanPerWilayah
        ) {
            $query = PemeriksaanPosyandu::query()
                ->terakhirPerAnak();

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
                    $ibu->whereIn(
                        'wilayah_kerja_id',
                        $wilayahItem->wilayah_ids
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

            $query->whereHas('ibu', function ($ibu) use (
                $wilayahIds,
                $wilayahItem
            ) {
                if ($wilayahItem) {
                    $ibu->whereIn(
                        'wilayah_kerja_id',
                        $wilayahItem->wilayah_ids
                    );
                } else {
                    $ibu->whereIn('wilayah_kerja_id', $wilayahIds);
                }
            });

            return $query;
        };

        /*
        |--------------------------------------------------------------------------
        | 7. REKAP KESEHATAN
        |--------------------------------------------------------------------------
        */

        $rekapWilayahSemua = $daftarWilayah->map(
            function ($wilayahItem) use (
                $buatQueryAnakTerakhir,
                $buatQueryIbuTerakhir,
                $tanggalAwalString,
                $tanggalAkhirString,
                $periode
            ) {
                // Seluruh Ibu dalam Kelurahan/Desa.
                $ibuHamilQuery = Ibu::query()
                    ->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)
                    ->whereIn('wilayah_kerja_id', $wilayahItem->wilayah_ids);
                if ($periode) {
                    $ibuHamilQuery->whereBetween('created_at', [$tanggalAwalString . ' 00:00:00', $tanggalAkhirString . ' 23:59:59']);
                }
                $ibuHamil = $ibuHamilQuery->count();

                // Seluruh Anak dalam Kelurahan/Desa.
                $anakQuery = Anak::query()
                    ->whereHas('ibu', function ($query) use ($wilayahItem) {
                        $query->whereIn('wilayah_kerja_id', $wilayahItem->wilayah_ids);
                    });
                if ($periode) {
                    $anakQuery->whereBetween('created_at', [$tanggalAwalString . ' 00:00:00', $tanggalAkhirString . ' 23:59:59']);
                }
                $anak = $anakQuery->count();

                $ibuDiperiksa = $buatQueryIbuTerakhir($wilayahItem)
                    ->distinct()
                    ->count('ibu_id');

                $anakDiperiksa = $buatQueryAnakTerakhir($wilayahItem)
                    ->distinct()
                    ->count('anak_id');

                // Menghitung risiko Ibu.
                $risikoIbu = fn ($tingkat) =>
                    $buatQueryIbuTerakhir($wilayahItem)
                        ->where('tingkat_risiko', $tingkat)
                        ->distinct()
                        ->count('ibu_id');

                // Menghitung risiko Anak.
                $risikoAnak = fn ($tingkat) =>
                    $buatQueryAnakTerakhir($wilayahItem)
                        ->where('tingkat_risiko', $tingkat)
                        ->distinct()
                        ->count('anak_id');

                $ibuRendah = $risikoIbu(PemeriksaanIbu::RISIKO_RENDAH);
                $ibuSedang = $risikoIbu(PemeriksaanIbu::RISIKO_SEDANG);
                $ibuTinggi = $risikoIbu(PemeriksaanIbu::RISIKO_TINGGI);

                $anakRendah = $risikoAnak(PemeriksaanPosyandu::RISIKO_RENDAH);
                $anakSedang = $risikoAnak(PemeriksaanPosyandu::RISIKO_SEDANG);
                $anakTinggi = $risikoAnak(PemeriksaanPosyandu::RISIKO_TINGGI);

                $ibuPerhatian = $ibuSedang + $ibuTinggi;
                $anakPerhatian = $anakSedang + $anakTinggi;

                // Status stunting normal.
                $stuntingNormal = $buatQueryAnakTerakhir($wilayahItem)
                    ->where('status_stunting', 'normal')
                    ->where(function ($query) {
                        $query->whereNull('tingkat_risiko')
                            ->orWhereNotIn('tingkat_risiko', [
                                PemeriksaanPosyandu::RISIKO_SEDANG,
                                PemeriksaanPosyandu::RISIKO_TINGGI,
                            ]);
                    })
                    ->distinct()
                    ->count('anak_id');

                // Normal dengan risiko sedang/tinggi = normal waspada.
                $stuntingWaspada = $buatQueryAnakTerakhir($wilayahItem)
                    ->where('status_stunting', 'normal')
                    ->whereIn('tingkat_risiko', [
                        PemeriksaanPosyandu::RISIKO_SEDANG,
                        PemeriksaanPosyandu::RISIKO_TINGGI,
                    ])
                    ->distinct()
                    ->count('anak_id');

                $stuntingPendek = $buatQueryAnakTerakhir($wilayahItem)
                    ->where(
                        'status_stunting',
                        PemeriksaanPosyandu::STUNTING_PENDEK
                    )
                    ->distinct()
                    ->count('anak_id');

                $stuntingSangatPendek = $buatQueryAnakTerakhir($wilayahItem)
                    ->where(
                        'status_stunting',
                        PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK
                    )
                    ->distinct()
                    ->count('anak_id');

                $stunting = $stuntingPendek + $stuntingSangatPendek;

                return (object) [
                    'wilayah' => $wilayahItem->nama_wilayah,
                    'nama_wilayah' => $wilayahItem->nama_wilayah,

                    'ibu_hamil' => $ibuHamil,
                    'ibu_diperiksa' => $ibuDiperiksa,
                    'ibu_belum' => max(0, $ibuHamil - $ibuDiperiksa),
                    'ibu_perhatian' => $ibuPerhatian,

                    'ibu_rendah' => $ibuRendah,
                    'ibu_sedang' => $ibuSedang,
                    'ibu_tinggi' => $ibuTinggi,

                    'anak' => $anak,
                    'anak_diperiksa' => $anakDiperiksa,
                    'anak_belum' => max(0, $anak - $anakDiperiksa),
                    'anak_perhatian' => $anakPerhatian,

                    'anak_rendah' => $anakRendah,
                    'anak_sedang' => $anakSedang,
                    'anak_tinggi' => $anakTinggi,

                    'stunting_normal' => $stuntingNormal,
                    'stunting_waspada' => $stuntingWaspada,
                    'stunting_pendek' => $stuntingPendek,
                    'stunting_sangat_pendek' => $stuntingSangatPendek,

                    'stunting' => $stunting,
                ];
            }
        );

        $ibuRisikoTinggi = $buatQueryIbuTerakhir()
            ->where(
                'tingkat_risiko',
                PemeriksaanIbu::RISIKO_TINGGI
            )
            ->distinct()
            ->count('ibu_id');

        $ringkasan = [
            'ibu_hamil' => $rekapWilayahSemua->sum('ibu_hamil'),
            'anak' => $rekapWilayahSemua->sum('anak'),
            'ibu_risiko_tinggi' => $ibuRisikoTinggi,
            'anak_stunting' => $rekapWilayahSemua->sum('stunting'),

            'total_data' =>
                $rekapWilayahSemua->sum('ibu_rendah')
                + $rekapWilayahSemua->sum('ibu_sedang')
                + $rekapWilayahSemua->sum('ibu_tinggi')
                + $rekapWilayahSemua->sum('anak_rendah')
                + $rekapWilayahSemua->sum('anak_sedang')
                + $rekapWilayahSemua->sum('anak_tinggi'),
        ];

        $ringkasan = array_merge($ringkasan, [
            'ibu_rendah' => $rekapWilayahSemua->sum('ibu_rendah'),
            'ibu_sedang' => $rekapWilayahSemua->sum('ibu_sedang'),
            'ibu_tinggi' => $rekapWilayahSemua->sum('ibu_tinggi'),
            'anak_rendah' => $rekapWilayahSemua->sum('anak_rendah'),
            'anak_sedang' => $rekapWilayahSemua->sum('anak_sedang'),
            'anak_tinggi' => $rekapWilayahSemua->sum('anak_tinggi'),
        ]);

        $rekapWilayah = $paginasi($rekapWilayahSemua);

        /*
        |--------------------------------------------------------------------------
        | 8. KEGIATAN POSYANDU
        |--------------------------------------------------------------------------
        */

        $kegiatanSemua = KegiatanPosyandu::query()
            ->with([
                'wilayah.kelurahanDesa',
                'rw.kelurahanDesa',
            ])
            ->addSelect([
                'anak_diperiksa' => PemeriksaanPosyandu::query()
                    ->selectRaw(
                        'COUNT(DISTINCT pemeriksaan_posyandu.anak_id)'
                    )
                    ->whereColumn(
                        'pemeriksaan_posyandu.kegiatan_posyandu_id',
                        'kegiatan_posyandu.id'
                    ),
            ])
            ->whereBetween('tanggal', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->where($filterKegiatanPuskesmas)
            ->orderBy('tanggal')
            ->get();

        $ringkasanKegiatan = [
            'jumlah_kegiatan' => $kegiatanSemua->count(),
            'anak_diperiksa' => $kegiatanSemua->sum('anak_diperiksa'),
        ];

        // Jumlah Ibu dan Anak terdaftar per Kelurahan/Desa.
        $ibuTerdaftarPerWilayah = [];
        $anakTerdaftarPerWilayah = [];

        foreach ($wilayah as $w) {
            $ibuQ = Ibu::query()->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)->whereIn('wilayah_kerja_id', $w->wilayah_ids);
            $anakQ = Anak::query()->whereHas('ibu', fn ($q) => $q->whereIn('wilayah_kerja_id', $w->wilayah_ids));
            if ($periode) {
                $ibuQ->whereBetween('created_at', [$tanggalAwalString . ' 00:00:00', $tanggalAkhirString . ' 23:59:59']);
                $anakQ->whereBetween('created_at', [$tanggalAwalString . ' 00:00:00', $tanggalAkhirString . ' 23:59:59']);
            }
            $ibuTerdaftarPerWilayah[$w->id] = $ibuQ->count();
            $anakTerdaftarPerWilayah[$w->id] = $anakQ->count();
        }

        // Pemeriksaan Ibu pada periode.
        $pemeriksaanIbuPeriode = PemeriksaanIbu::query()
            ->with('ibu:id,wilayah_kerja_id')
            ->whereBetween('tgl_pemeriksaan', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->whereHas(
                'ibu',
                fn ($q) => $q->whereIn(
                    'wilayah_kerja_id',
                    $wilayahIds
                )
            )
            ->get(['id', 'ibu_id', 'tgl_pemeriksaan'])
            ->map(fn ($p) => (object) [
                'ibu_id' => $p->ibu_id,
                'wilayah_id' => $wilayahIdPerId[
                    $p->ibu?->wilayah_kerja_id
                ] ?? null,
                'tanggal' => Carbon::parse(
                    $p->tgl_pemeriksaan
                )->toDateString(),
            ]);

        $kegiatanPosyanduSemua = $kegiatanSemua->map(
            function ($k) use (
                $wilayah,
                $wilayahIdPerId,
                $labelRw,
                $ibuTerdaftarPerWilayah,
                $anakTerdaftarPerWilayah,
                $pemeriksaanIbuPeriode
            ) {
                // Tentukan ID perwakilan Kelurahan/Desa kegiatan.
                $wilayahIdAsli = $k->id_wilayah;

                $wilayahId = $wilayahIdPerId[$wilayahIdAsli] ?? null;

                if (! $wilayahId) {
                    $kelurahanDesaId = $k->rw?->kelurahan_desa_id
                        ?? $k->wilayah?->kelurahan_desa_id;

                    $wilayahId = $wilayah->firstWhere(
                        'kelurahan_desa_id',
                        $kelurahanDesaId
                    )?->id;
                }

                $tanggal = Carbon::parse($k->tanggal)->toDateString();

                $ibuDiperiksa = $pemeriksaanIbuPeriode
                    ->where('wilayah_id', $wilayahId)
                    ->where('tanggal', $tanggal)
                    ->pluck('ibu_id')
                    ->unique()
                    ->count();

                $ibuTerdaftar = $ibuTerdaftarPerWilayah[$wilayahId] ?? 0;
                $anakTerdaftar = $anakTerdaftarPerWilayah[$wilayahId] ?? 0;
                $anakDiperiksa = (int) $k->anak_diperiksa;

                return (object) [
                    'tanggal' => $k->tanggal,
                    'jenis_kegiatan' => $k->jenis_kegiatan,

                    'untuk_ibu' => str_contains(
                        strtolower((string) $k->jenis_kegiatan),
                        'ibu'
                    ),

                    'kelurahan' =>
                        $k->rw?->kelurahanDesa?->nama_kelurahan_desa
                        ?? $k->wilayah?->kelurahanDesa?->nama_kelurahan_desa
                        ?? '-',

                    'posyandu' => $k->rw
                        ? 'Posyandu ' . $labelRw($k->rw)
                        : '-',

                    'lokasi' => $k->lokasi,

                    'anak_diperiksa' => $anakDiperiksa,
                    'anak_belum' => max(
                        0,
                        $anakTerdaftar - $anakDiperiksa
                    ),

                    'ibu_diperiksa' => $ibuDiperiksa,
                    'ibu_belum' => max(
                        0,
                        $ibuTerdaftar - $ibuDiperiksa
                    ),
                ];
            }
        );

        // Kegiatan Ibu Hamil diambil dari jadwal pemeriksaan (sama dengan Super Admin).
        $kegiatanIbuSemua = JadwalPemeriksaan::query()
            ->with('jadwal')
            ->whereIn('id_wilayah_kerja', $wilayahIds)
            ->whereHas('jadwal', fn ($q) => $q->whereBetween('tanggal', [$tanggalAwalString, $tanggalAkhirString]))
            ->get()
            ->map(function ($j) use ($wilayah, $wilayahIdPerId) {
                $desa = $wilayah->firstWhere('id', $wilayahIdPerId[$j->id_wilayah_kerja] ?? null);
                $terdaftar = Ibu::query()
                    ->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)
                    ->where('wilayah_kerja_id', $j->id_wilayah_kerja)
                    ->count();
                $diperiksa = PemeriksaanIbu::query()
                    ->where('id_jadwal_pemeriksaan', $j->id_jadwal_pemeriksaan)
                    ->distinct()
                    ->count('ibu_id');

                return (object) [
                    'tanggal' => $j->jadwal?->tanggal,
                    'jenis_kegiatan' => $j->jadwal?->jenis_kegiatan ?? 'Pemeriksaan Ibu Hamil',
                    'kelurahan' => $desa?->nama_wilayah ?? '-',
                    'posyandu' => '-',
                    'lokasi' => $j->jadwal?->lokasi ?? '-',
                    'ibu_terdaftar' => $terdaftar,
                    'ibu_diperiksa' => $diperiksa,
                    'ibu_belum' => max(0, $terdaftar - $diperiksa),
                ];
            })
            ->sortBy('tanggal')
            ->values();

        $kegiatanIbu = $paginasi($kegiatanIbuSemua, 'page_ibu_kegiatan');
        $kegiatanPosyandu = $paginasi($kegiatanPosyanduSemua, 'page_posyandu');

        /*
        |--------------------------------------------------------------------------
        | 9. DATA RISIKO
        |--------------------------------------------------------------------------
        */

        $dataRisikoSemua = collect();

        // Data risiko Ibu: sedang dan tinggi.
        $risikoIbuData = $buatQueryIbuTerakhir()
            ->with([
                'ibu.user',
                'ibu.wilayahKerja.kelurahanDesa',
            ])
            ->whereIn('tingkat_risiko', [
                PemeriksaanIbu::RISIKO_SEDANG,
                PemeriksaanIbu::RISIKO_TINGGI,
            ])
            ->get();

        foreach ($risikoIbuData as $pemeriksaan) {
            $dataRisikoSemua->push((object) [
                'nama' => $pemeriksaan->ibu?->user?->name ?? '-',
                'jenis' => 'Ibu hamil',

                'wilayah' =>
                    $pemeriksaan->ibu?->wilayahKerja?->kelurahanDesa
                        ?->nama_kelurahan_desa
                    ?? '-',

                'posyandu' => '-',

                'risiko' => match ($pemeriksaan->tingkat_risiko) {
                    PemeriksaanIbu::RISIKO_TINGGI => 'Tinggi',
                    PemeriksaanIbu::RISIKO_SEDANG => 'Sedang',
                    default => '-',
                },

                'stunting' => null,
                'alasan' => DampakRisiko::ibu($pemeriksaan->tingkat_risiko)['alasan'],
                'dampak' => DampakRisiko::ibu($pemeriksaan->tingkat_risiko)['dampak'],
                'tanggal' => $pemeriksaan->tgl_pemeriksaan,
            ]);
        }

        // Data risiko Anak.
        $risikoAnakData = $buatQueryAnakTerakhir()
            ->with([
                'anak.ibu.user',
                'anak.ibu.wilayahKerja.kelurahanDesa',
                'kegiatan.rw.kelurahanDesa',
            ])
            ->where(function ($query) {
                $query->whereIn('tingkat_risiko', [
                    PemeriksaanPosyandu::RISIKO_SEDANG,
                    PemeriksaanPosyandu::RISIKO_TINGGI,
                ])->orWhereIn('status_stunting', [
                    PemeriksaanPosyandu::STUNTING_PENDEK,
                    PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                ]);
            })
            ->get();

        foreach ($risikoAnakData as $pemeriksaan) {
            $namaIbu = $pemeriksaan->anak?->ibu?->user?->name;
            $namaAnak = $pemeriksaan->anak?->nama_anak ?? '-';

            $statusDampak = in_array($pemeriksaan->status_stunting, [
                PemeriksaanPosyandu::STUNTING_PENDEK,
                PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
            ], true) ? $pemeriksaan->status_stunting : 'waspada';
            $detail = DampakRisiko::anak($statusDampak);

            $dataRisikoSemua->push((object) [
                'alasan' => $detail['alasan'],
                'dampak' => $detail['dampak'],
                'nama' => $namaIbu
                    ? "{$namaAnak} (anak {$namaIbu})"
                    : $namaAnak,

                'jenis' => 'Anak',

                'wilayah' =>
                    $pemeriksaan->anak?->ibu?->wilayahKerja
                        ?->kelurahanDesa?->nama_kelurahan_desa
                    ?? $pemeriksaan->kegiatan?->rw
                        ?->kelurahanDesa?->nama_kelurahan_desa
                    ?? '-',

                'posyandu' => $labelRw(
                    $pemeriksaan->kegiatan?->rw
                ),

                'risiko' => match ($pemeriksaan->tingkat_risiko) {
                    PemeriksaanPosyandu::RISIKO_TINGGI => 'Tinggi',
                    PemeriksaanPosyandu::RISIKO_SEDANG => 'Sedang',
                    default => null,
                },

                'stunting' => match ($pemeriksaan->status_stunting) {
                    PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK => 'Sangat pendek',
                    PemeriksaanPosyandu::STUNTING_PENDEK => 'Pendek',
                    default => null,
                },

                'tanggal' =>
                    $pemeriksaan->tgl_pemeriksaan
                    ?? $pemeriksaan->kegiatan?->tanggal,
            ]);
        }

        $dataRisikoSemua = $dataRisikoSemua
            ->sortByDesc(fn ($item) => $item->tanggal
                ? Carbon::parse($item->tanggal)->timestamp
                : 0)
            ->values();

        $dataRisiko = $paginasi($dataRisikoSemua);

        $dataRisikoIbu = $paginasi(
            $dataRisikoSemua
                ->where('jenis', 'Ibu hamil')
                ->values(),
            'page_ibu'
        );

        $dataRisikoAnak = $paginasi(
            $dataRisikoSemua
                ->where('jenis', 'Anak')
                ->values(),
            'page_anak'
        );

        /*
        |--------------------------------------------------------------------------
        | 10. REKAP PEMERIKSAAN
        |--------------------------------------------------------------------------
        */

        $jumlahPemeriksaanIbu = PemeriksaanIbu::query()
            ->whereBetween('tgl_pemeriksaan', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->whereHas(
                'ibu',
                fn ($q) => $q->whereIn(
                    'wilayah_kerja_id',
                    $wilayahIds
                )
            )
            ->count();

        $jumlahPemeriksaanAnak = PemeriksaanPosyandu::query()
            ->whereHas('kegiatan', function ($query) use (
                $tanggalAwalString,
                $tanggalAkhirString,
                $filterKegiatanPuskesmas
            ) {
                $query->whereBetween('tanggal', [
                    $tanggalAwalString,
                    $tanggalAkhirString,
                ]);

                $filterKegiatanPuskesmas($query);
            })
            ->count();

        $rekapPemeriksaan = $daftarWilayah->map(function ($w) use ($labelPeriode, $tanggalAwalString, $tanggalAkhirString, $filterKegiatanPerWilayah) {
            $filterIbu = fn ($q) => $q->whereIn('wilayah_kerja_id', $w->wilayah_ids);
            $filterKegiatan = fn ($q) => $filterKegiatanPerWilayah($q, $w);

            return (object) [
                'nama_wilayah' => $w->nama_wilayah,
                'bulan' => $labelPeriode,
                'pemeriksaan_ibu' => PemeriksaanIbu::query()
                    ->whereBetween('tgl_pemeriksaan', [$tanggalAwalString, $tanggalAkhirString])
                    ->whereHas('ibu', $filterIbu)->count(),
                'pemeriksaan_anak' => PemeriksaanPosyandu::query()
                    ->whereHas('kegiatan', $filterKegiatan)
                    ->whereHas('anak.ibu', $filterIbu)->count(),
                'kegiatan_posyandu' => KegiatanPosyandu::query()->where($filterKegiatan)->count(),
            ];
        })->values();

        /*
        |--------------------------------------------------------------------------
        | 11. GRAFIK REKAP KESEHATAN
        |--------------------------------------------------------------------------
        */

        $grafikRekapKesehatan = [
            'labels' => $rekapWilayahSemua
                ->pluck('nama_wilayah')
                ->all(),

            'ibu_hamil' => $rekapWilayahSemua
                ->pluck('ibu_hamil')
                ->all(),

            'anak' => $rekapWilayahSemua
                ->pluck('anak')
                ->all(),

            'risiko_tinggi' => $rekapWilayahSemua
                ->map(fn ($item) =>
                    $item->ibu_tinggi + $item->anak_tinggi
                )
                ->all(),

            'stunting' => $rekapWilayahSemua
                ->pluck('stunting')
                ->all(),
        ];

        $grafikRekapIbu = [
            'labels' => $rekapWilayahSemua
                ->pluck('nama_wilayah')
                ->all(),

            'risiko_rendah' => $rekapWilayahSemua
                ->pluck('ibu_rendah')
                ->all(),

            'risiko_sedang' => $rekapWilayahSemua
                ->pluck('ibu_sedang')
                ->all(),

            'risiko_tinggi' => $rekapWilayahSemua
                ->pluck('ibu_tinggi')
                ->all(),
        ];

        $grafikRekapAnak = [
            'labels' => $rekapWilayahSemua
                ->pluck('nama_wilayah')
                ->all(),

            'risiko_rendah' => $rekapWilayahSemua
                ->pluck('anak_rendah')
                ->all(),

            'risiko_sedang' => $rekapWilayahSemua
                ->pluck('anak_sedang')
                ->all(),

            'risiko_tinggi' => $rekapWilayahSemua
                ->pluck('anak_tinggi')
                ->all(),

            'stunting' => $rekapWilayahSemua
                ->pluck('stunting')
                ->all(),
        ];

        /*
        |--------------------------------------------------------------------------
        | 12. GRAFIK KEGIATAN POSYANDU
        |--------------------------------------------------------------------------
        */

        $grafikKegiatanData = $kegiatanPosyanduSemua
            ->groupBy(fn ($item) =>
                ($item->kelurahan ?? '-')
                . '|'
                . ($item->posyandu ?? '-')
            )
            ->map(function ($items) {
                $pertama = $items->first();

                return [
                    'label' =>
                        ($pertama->kelurahan ?? '-')
                        . ' - '
                        . ($pertama->posyandu ?? '-'),

                    'jumlah_kegiatan' => $items->count(),
                    'anak_diperiksa' => $items->sum('anak_diperiksa'),
                ];
            })
            ->values();

        $grafikKegiatan = [
            'labels' => $grafikKegiatanData
                ->pluck('label')
                ->all(),

            'jumlah_kegiatan' => $grafikKegiatanData
                ->pluck('jumlah_kegiatan')
                ->all(),

            'anak_diperiksa' => $grafikKegiatanData
                ->pluck('anak_diperiksa')
                ->all(),
        ];

        /*
        |--------------------------------------------------------------------------
        | 13. GRAFIK RISIKO
        |--------------------------------------------------------------------------
        */

        $grafikRisiko = [
            'labels' => [
                'Ibu hamil',
                'Anak',
            ],

            'risiko_sedang' => [
                $dataRisikoSemua
                    ->where('jenis', 'Ibu hamil')
                    ->where('risiko', 'Sedang')
                    ->count(),

                $dataRisikoSemua
                    ->where('jenis', 'Anak')
                    ->where('risiko', 'Sedang')
                    ->count(),
            ],

            'risiko_tinggi' => [
                $dataRisikoSemua
                    ->where('jenis', 'Ibu hamil')
                    ->where('risiko', 'Tinggi')
                    ->count(),

                $dataRisikoSemua
                    ->where('jenis', 'Anak')
                    ->where('risiko', 'Tinggi')
                    ->count(),
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | 14. GRAFIK REKAP PEMERIKSAAN
        |--------------------------------------------------------------------------
        */

        $grafikPemeriksaan = [
            'labels' => [$labelPeriode],

            'pemeriksaan_ibu' => [
                $jumlahPemeriksaanIbu,
            ],

            'pemeriksaan_anak' => [
                $jumlahPemeriksaanAnak,
            ],

            'kegiatan_posyandu' => [
                $ringkasanKegiatan['jumlah_kegiatan'],
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | 15. PILIHAN PERIODE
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
                        fn ($q) => $q->whereIn(
                            'wilayah_kerja_id',
                            $wilayahIds
                        )
                    )
                    ->pluck('tgl_pemeriksaan')
            )
            ->filter()
            ->map(fn ($tanggal) =>
                Carbon::parse($tanggal)->format('Y-m')
            )
            ->unique()
            ->sortDesc()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | 16. KIRIM DATA KE BLADE
        |--------------------------------------------------------------------------
        */

        $judul = 'Laporan SI-KIA';

        $tab = $request->input('tab', 'rekap-kesehatan');

        // Variabel ini digunakan oleh Blade bagian rekap kesehatan.
        $data = $rekapWilayahSemua;

        $semuaKegiatanIbu = $kegiatanIbuSemua;
        $semuaKegiatanAnak = $kegiatanPosyanduSemua;
        $semuaRisiko = $dataRisikoSemua;

        return compact(
            'semuaKegiatanIbu',
            'semuaKegiatanAnak',
            'semuaRisiko',
            'judul',
            'tab',
            'data',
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
            'rekapPemeriksaan',
            'grafikRekapKesehatan',
            'grafikKegiatan',
            'grafikRisiko',
            'grafikPemeriksaan',
            'kegiatanIbu',
            'dataRisikoIbu',
            'dataRisikoAnak',
            'grafikRekapIbu',
            'grafikRekapAnak'
        );
    }
}