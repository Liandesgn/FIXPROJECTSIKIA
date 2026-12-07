<?php

namespace App\Http\Controllers\SuperAdmin;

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
     * Data yang sama dipakai untuk halaman dan PDF.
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

        /*
         * Mengambil daftar Puskesmas beserta Kecamatan.
         */
        $puskesmas = Puskesmas::query()
            ->with('kecamatan')
            ->orderBy('nama_puskesmas')
            ->get();

        $puskesmasTerpilih = $puskesmasId
            ? $puskesmas->firstWhere('id', (int) $puskesmasId)
            : null;

        $namaPuskesmas = $puskesmasTerpilih
            ? $puskesmasTerpilih->nama_puskesmas
                .' — Kecamatan '
                .($puskesmasTerpilih->kecamatan?->nama_kecamatan ?? '-')
            : 'Semua Puskesmas';

        /*
         * Menentukan hubungan wilayah kerja dengan Puskesmas.
         */
        $mappingType = $this->puskesmasMappingType();

        /*
         * Kolom stunting hanya dipakai apabila memang tersedia.
         * Jika belum tersedia, laporan akan menampilkan "Belum dihitung".
         */
        $stuntingColumn = $this->stuntingColumn();

        /*
         * 1. REKAP KESEHATAN PER PUSKESMAS
         */
        $daftarPuskesmas = $puskesmas
            ->when(
                $puskesmasId,
                fn (Collection $items) => $items->where('id', (int) $puskesmasId)
            )
            ->values();

        $rekapPuskesmas = $daftarPuskesmas->map(function ($item) use (
            $periode,
            $tanggalMulai,
            $tanggalAkhir,
            $mappingType,
            $stuntingColumn
        ) {
            $idPuskesmas = (int) $item->id;

            // Jumlah ibu hamil yang terdaftar pada periode terpilih.
            // Jika periode kosong, semua ibu hamil sejak sistem berjalan dihitung.
            $jumlahIbuHamil = Ibu::query()
                ->where('status_kehamilan', 'hamil')
                ->whereHas('wilayahKerja', function ($q) use (
                    $idPuskesmas,
                    $mappingType
                ) {
                    $this->applyPuskesmasToWilayah(
                        $q,
                        $idPuskesmas,
                        $mappingType
                    );
                })
                ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                    $q->whereBetween('created_at', [
                        $tanggalMulai->copy()->startOfDay(),
                        $tanggalAkhir->copy()->endOfDay(),
                    ]);
                })
                ->count();

            // Jumlah anak yang terdaftar pada periode terpilih.
            $jumlahAnak = Anak::query()
                ->whereHas('ibu.wilayahKerja', function ($q) use (
                    $idPuskesmas,
                    $mappingType
                ) {
                    $this->applyPuskesmasToWilayah(
                        $q,
                        $idPuskesmas,
                        $mappingType
                    );
                })
                ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                    $q->whereBetween('anak.created_at', [
                        $tanggalMulai->copy()->startOfDay(),
                        $tanggalAkhir->copy()->endOfDay(),
                    ]);
                })
                ->count();

            /*
             * Pemeriksaan terakhir ibu pada Puskesmas ini.
             */
            $latestIbuQuery = function () use (
                $idPuskesmas,
                $mappingType,
                $periode,
                $tanggalMulai,
                $tanggalAkhir
            ) {
                return PemeriksaanIbu::query()
                    ->terakhirPerIbu()
                    ->whereHas('ibu.wilayahKerja', function ($q) use (
                        $idPuskesmas,
                        $mappingType
                    ) {
                        $this->applyPuskesmasToWilayah(
                            $q,
                            $idPuskesmas,
                            $mappingType
                        );
                    })
                    ->when($periode, function ($q) use (
                        $tanggalMulai,
                        $tanggalAkhir
                    ) {
                        $q->whereBetween('tgl_pemeriksaan', [
                            $tanggalMulai->toDateString(),
                            $tanggalAkhir->toDateString(),
                        ]);
                    });
            };

            $ibuRisikoRendah = $latestIbuQuery()
                ->where('status_kesehatan', 'normal')
                ->distinct()
                ->count('ibu_id');

            $ibuRisikoTinggi = $latestIbuQuery()
                ->where(
                    'status_kesehatan',
                    PemeriksaanIbu::PERLU_PERHATIAN
                )
                ->distinct()
                ->count('ibu_id');

            /*
             * Pemeriksaan terakhir anak pada Puskesmas ini.
             */
            $latestAnakQuery = function () use (
                $idPuskesmas,
                $mappingType,
                $periode,
                $tanggalMulai,
                $tanggalAkhir
            ) {
                return PemeriksaanPosyandu::query()
                    ->terakhirPerAnak()
                    ->whereHas('anak.ibu.wilayahKerja', function ($q) use (
                        $idPuskesmas,
                        $mappingType
                    ) {
                        $this->applyPuskesmasToWilayah(
                            $q,
                            $idPuskesmas,
                            $mappingType
                        );
                    })
                    ->whereHas('kegiatan', function ($q) use (
                        $periode,
                        $tanggalMulai,
                        $tanggalAkhir
                    ) {
                        $q->when($periode, function ($kegiatan) use (
                            $tanggalMulai,
                            $tanggalAkhir
                        ) {
                            $kegiatan->whereBetween('tanggal', [
                                $tanggalMulai->toDateString(),
                                $tanggalAkhir->toDateString(),
                            ]);
                        });
                    });
            };

            $anakRisikoRendah = $latestAnakQuery()
                ->whereRaw(
                    "LOWER(COALESCE(tingkat_risiko, '')) LIKE ?",
                    ['%rendah%']
                )
                ->distinct()
                ->count('anak_id');

            $anakRisikoSedang = $latestAnakQuery()
                ->whereRaw(
                    "LOWER(COALESCE(tingkat_risiko, '')) LIKE ?",
                    ['%sedang%']
                )
                ->distinct()
                ->count('anak_id');

            $anakRisikoTinggi = $latestAnakQuery()
                ->whereRaw(
                    "LOWER(COALESCE(tingkat_risiko, '')) LIKE ?",
                    ['%tinggi%']
                )
                ->distinct()
                ->count('anak_id');

            $jumlahAnakStunting = null;

            if ($stuntingColumn) {
                $queryStunting = $latestAnakQuery();

                $this->applyStuntingCondition(
                    $queryStunting,
                    $stuntingColumn
                );

                $jumlahAnakStunting = $queryStunting
                    ->distinct()
                    ->count('anak_id');
            }

            return (object) [
                'nama_puskesmas' => $item->nama_puskesmas,
                'nama_kecamatan' => $item->kecamatan?->nama_kecamatan ?? '-',
                'ibu_hamil' => $jumlahIbuHamil,
                'anak' => $jumlahAnak,
                'risiko_rendah' => $ibuRisikoRendah + $anakRisikoRendah,
                'risiko_sedang' => $anakRisikoSedang,
                'risiko_tinggi' => $ibuRisikoTinggi + $anakRisikoTinggi,
                'ibu_risiko_tinggi' => $ibuRisikoTinggi,
                'anak_stunting' => $jumlahAnakStunting,
            ];
        });

        $ringkasan = [
            'ibu_hamil' => $rekapPuskesmas->sum('ibu_hamil'),
            'anak' => $rekapPuskesmas->sum('anak'),
            'ibu_risiko_tinggi' => $rekapPuskesmas->sum('ibu_risiko_tinggi'),
            'anak_stunting' => $stuntingColumn
                ? $rekapPuskesmas->sum('anak_stunting')
                : null,
        ];

        /*
         * 2. LAPORAN KEGIATAN POSYANDU
         */
        $kegiatanPosyandu = KegiatanPosyandu::query()
            ->with('wilayah')
            ->withCount('pemeriksaan')
            ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                $q->whereBetween('tanggal', [
                    $tanggalMulai->toDateString(),
                    $tanggalAkhir->toDateString(),
                ]);
            })
            ->when($puskesmasId, function ($q) use (
                $puskesmasId,
                $mappingType
            ) {
                $q->whereHas('wilayah', function ($wilayah) use (
                    $puskesmasId,
                    $mappingType
                ) {
                    $this->applyPuskesmasToWilayah(
                        $wilayah,
                        (int) $puskesmasId,
                        $mappingType
                    );
                });
            })
            ->orderByDesc('tanggal')
            ->get();

        $kegiatanPosyandu->transform(function ($item) use ($puskesmas, $mappingType) {
            $wilayahId = $item->id_wilayah;

            $idPuskesmas = $wilayahId
                ? $this->getPuskesmasIdForWilayah(
                    (int) $wilayahId,
                    $mappingType
                )
                : null;

            $puskesmasItem = $idPuskesmas
                ? $puskesmas->firstWhere('id', $idPuskesmas)
                : null;

            $item->nama_puskesmas = $puskesmasItem?->nama_puskesmas ?? '-';
            $item->nama_kecamatan = $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-';
            $item->nama_posyandu = $this->getNamaPosyandu($item);

            return $item;
        });

        $ringkasanKegiatan = [
            'jumlah_kegiatan' => $kegiatanPosyandu->count(),
            'anak_diperiksa' => $kegiatanPosyandu->sum('pemeriksaan_count'),
        ];

        /*
         * 3. DATA RISIKO IBU
         */
        $risikoIbu = PemeriksaanIbu::query()
            ->with([
                'ibu.user',
                'ibu.wilayahKerja.kelurahanDesa',
            ])
            ->terakhirPerIbu()
            ->where(
                'status_kesehatan',
                PemeriksaanIbu::PERLU_PERHATIAN
            )
            ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                $q->whereBetween('tgl_pemeriksaan', [
                    $tanggalMulai->toDateString(),
                    $tanggalAkhir->toDateString(),
                ]);
            })
            ->whereHas('ibu.wilayahKerja', function ($q) use (
                $puskesmasId,
                $mappingType
            ) {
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
        $risikoAnak = PemeriksaanPosyandu::query()
            ->with([
                'anak.ibu.wilayahKerja.kelurahanDesa',
                'kegiatan',
            ])
            ->terakhirPerAnak()
            ->whereHas('kegiatan', function ($q) use (
                $periode,
                $tanggalMulai,
                $tanggalAkhir
            ) {
                $q->when($periode, function ($kegiatan) use (
                    $tanggalMulai,
                    $tanggalAkhir
                ) {
                    $kegiatan->whereBetween('tanggal', [
                        $tanggalMulai->toDateString(),
                        $tanggalAkhir->toDateString(),
                    ]);
                });
            })
            ->whereHas('anak.ibu.wilayahKerja', function ($q) use (
                $puskesmasId,
                $mappingType
            ) {
                if ($puskesmasId) {
                    $this->applyPuskesmasToWilayah(
                        $q,
                        (int) $puskesmasId,
                        $mappingType
                    );
                }
            })
            ->where(function ($q) use ($stuntingColumn) {
                $q->whereRaw(
                    "LOWER(COALESCE(tingkat_risiko, '')) LIKE ?",
                    ['%tinggi%']
                );

                if ($stuntingColumn) {
                    $q->orWhere(function ($stunting) use ($stuntingColumn) {
                        $this->applyStuntingCondition(
                            $stunting,
                            $stuntingColumn
                        );
                    });
                }
            })
            ->get();

        $dataRisiko = collect();

        foreach ($risikoIbu as $pemeriksaan) {
            $wilayah = $pemeriksaan->ibu?->wilayahKerja;
            $idPuskesmas = $wilayah
                ? $this->getPuskesmasIdForWilayah(
                    (int) $wilayah->id,
                    $mappingType
                )
                : null;

            $puskesmasItem = $idPuskesmas
                ? $puskesmas->firstWhere('id', $idPuskesmas)
                : null;

            $dataRisiko->push((object) [
                'nama' => $pemeriksaan->ibu?->user?->name ?? '-',
                'jenis' => 'Ibu Hamil',
                'nama_puskesmas' => $puskesmasItem?->nama_puskesmas ?? '-',
                'nama_kecamatan' => $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-',
                'kelurahan_desa' => $this->getNamaKelurahanDesa($wilayah),
                'risiko' => 'Tinggi',
                'stunting' => '-',
                'tanggal' => $pemeriksaan->tgl_pemeriksaan,
            ]);
        }

        foreach ($risikoAnak as $pemeriksaan) {
            $wilayah = $pemeriksaan->anak?->ibu?->wilayahKerja;
            $idPuskesmas = $wilayah
                ? $this->getPuskesmasIdForWilayah(
                    (int) $wilayah->id,
                    $mappingType
                )
                : null;

            $puskesmasItem = $idPuskesmas
                ? $puskesmas->firstWhere('id', $idPuskesmas)
                : null;

            $dataRisiko->push((object) [
                'nama' => $pemeriksaan->anak?->nama_anak ?? '-',
                'jenis' => 'Anak',
                'nama_puskesmas' => $puskesmasItem?->nama_puskesmas ?? '-',
                'nama_kecamatan' => $puskesmasItem?->kecamatan?->nama_kecamatan ?? '-',
                'kelurahan_desa' => $this->getNamaKelurahanDesa($wilayah),
                'risiko' => $pemeriksaan->tingkat_risiko ?? '-',
                'stunting' => $this->getStuntingLabel(
                    $pemeriksaan,
                    $stuntingColumn
                ),
                'tanggal' => $pemeriksaan->kegiatan?->tanggal,
            ]);
        }

        $dataRisiko = $dataRisiko
            ->sortByDesc('tanggal')
            ->values();

        /*
         * 5. REKAP KEGIATAN
         */
        $jumlahPemeriksaanIbu = PemeriksaanIbu::query()
            ->when($periode, function ($q) use ($tanggalMulai, $tanggalAkhir) {
                $q->whereBetween('tgl_pemeriksaan', [
                    $tanggalMulai->toDateString(),
                    $tanggalAkhir->toDateString(),
                ]);
            })
            ->whereHas('ibu.wilayahKerja', function ($q) use (
                $puskesmasId,
                $mappingType
            ) {
                if ($puskesmasId) {
                    $this->applyPuskesmasToWilayah(
                        $q,
                        (int) $puskesmasId,
                        $mappingType
                    );
                }
            })
            ->count();

        $jumlahPemeriksaanAnak = PemeriksaanPosyandu::query()
            ->whereHas('kegiatan', function ($q) use (
                $periode,
                $tanggalMulai,
                $tanggalAkhir,
                $puskesmasId,
                $mappingType
            ) {
                $q->when($periode, function ($kegiatan) use (
                    $tanggalMulai,
                    $tanggalAkhir
                ) {
                    $kegiatan->whereBetween('tanggal', [
                        $tanggalMulai->toDateString(),
                        $tanggalAkhir->toDateString(),
                    ]);
                });

                if ($puskesmasId) {
                    $q->whereHas('wilayah', function ($wilayah) use (
                        $puskesmasId,
                        $mappingType
                    ) {
                        $this->applyPuskesmasToWilayah(
                            $wilayah,
                            (int) $puskesmasId,
                            $mappingType
                        );
                    });
                }
            })
            ->count();

        $rekapKegiatan = collect([
            (object) [
                'bulan' => $periode
                    ? $tanggalMulai->translatedFormat('F Y')
                    : 'Semua Periode',
                'pemeriksaan_ibu' => $jumlahPemeriksaanIbu,
                'pemeriksaan_anak' => $jumlahPemeriksaanAnak,
                'kegiatan_posyandu' => $kegiatanPosyandu->count(),
            ],
        ]);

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

            'laporan-kegiatan' => $kegiatanPosyandu->isEmpty(),

            'data-risiko' => $dataRisiko->isEmpty(),

            'rekap-kegiatan' => (
                $jumlahPemeriksaanIbu
                + $jumlahPemeriksaanAnak
                + $kegiatanPosyandu->count()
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
            'kegiatanPosyandu',
            'ringkasanKegiatan',
            'dataRisiko',
            'rekapKegiatan',
            'ringkasan',
            'kosong',
            'pesanKosong'
        );
    }

    /**
     * Mengenali letak foreign key Puskesmas.
     */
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
            'Hubungan wilayah kerja dengan Puskesmas belum ditemukan. '
            .'Pastikan tersedia wilayah_kerja.puskesmas_id atau hubungan '
            .'melalui kelurahan_desa.'
        );
    }

    /**
     * Menerapkan filter Puskesmas pada query WilayahKerja.
     */
    private function applyPuskesmasToWilayah(
        $query,
        int $puskesmasId,
        string $mappingType
    ): void {
        if ($mappingType === 'wilayah') {
            $query->where('puskesmas_id', $puskesmasId);

            return;
        }

        if ($mappingType === 'kelurahan') {
            $query->whereHas('kelurahanDesa', function ($kelurahan) use (
                $puskesmasId
            ) {
                $kelurahan->where('puskesmas_id', $puskesmasId);
            });

            return;
        }

        $kecamatanId = DB::table('puskesmas')
            ->where('id', $puskesmasId)
            ->value('kecamatan_id');

        $query->whereHas('kelurahanDesa', function ($kelurahan) use (
            $kecamatanId
        ) {
            $kelurahan->where('kecamatan_id', $kecamatanId);
        });
    }

    /**
     * Mendapatkan ID Puskesmas dari ID WilayahKerja.
     */
    private function getPuskesmasIdForWilayah(
        int $wilayahId,
        string $mappingType
    ): ?int {
        if ($mappingType === 'wilayah') {
            $id = DB::table('wilayah_kerja')
                ->where('id', $wilayahId)
                ->value('puskesmas_id');

            return $id ? (int) $id : null;
        }

        if ($mappingType === 'kelurahan') {
            $id = DB::table('wilayah_kerja as wk')
                ->join(
                    'kelurahan_desa as kd',
                    'kd.id',
                    '=',
                    'wk.kelurahan_desa_id'
                )
                ->where('wk.id', $wilayahId)
                ->value('kd.puskesmas_id');

            return $id ? (int) $id : null;
        }

        $id = DB::table('wilayah_kerja as wk')
            ->join(
                'kelurahan_desa as kd',
                'kd.id',
                '=',
                'wk.kelurahan_desa_id'
            )
            ->join(
                'puskesmas as p',
                'p.kecamatan_id',
                '=',
                'kd.kecamatan_id'
            )
            ->where('wk.id', $wilayahId)
            ->value('p.id');

        return $id ? (int) $id : null;
    }

    /**
     * Mendeteksi kolom stunting yang benar-benar tersedia.
     */
    private function stuntingColumn(): ?string
    {
        foreach ([
            'status_stunting',
            'is_stunting',
            'stunting',
        ] as $column) {
            if (Schema::hasColumn('pemeriksaan_posyandu', $column)) {
                return $column;
            }
        }

        return null;
    }

    /**
     * Filter pemeriksaan anak yang berstatus stunting.
     */
    private function applyStuntingCondition($query, string $column): void
    {
        if (in_array($column, ['is_stunting', 'stunting'], true)) {
            $query->where($column, 1);

            return;
        }

        $query->whereRaw(
            "LOWER(TRIM(CAST(`{$column}` AS CHAR))) IN (?, ?, ?, ?)",
            ['stunting', 'ya', 'true', '1']
        );
    }

    /**
     * Label status stunting untuk tabel.
     */
    private function getStuntingLabel(
        $pemeriksaan,
        ?string $column
    ): string {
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

        $normalisasi = strtolower(trim((string) $value));

        if (in_array($normalisasi, ['stunting', 'ya', 'true', '1'], true)) {
            return 'Stunting';
        }

        if (in_array(
            $normalisasi,
            ['tidak stunting', 'tidak', 'normal', 'false', '0'],
            true
        )) {
            return 'Tidak Stunting';
        }

        return (string) $value;
    }

    /**
     * Nama Kelurahan/Desa dari relasi WilayahKerja.
     */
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
            $value = $kelurahan->{$column} ?? null;

            if ($value) {
                return (string) $value;
            }
        }

        return '-';
    }

    /**
     * Nama Posyandu. Jika belum ada nama Posyandu khusus,
     * gunakan informasi RW dari kegiatan.
     */
    private function getNamaPosyandu($kegiatan): string
    {
        foreach ([
            'nama_posyandu',
            'posyandu',
        ] as $column) {
            $value = $kegiatan->{$column} ?? null;

            if ($value) {
                return (string) $value;
            }
        }

        if (!$kegiatan->rw_id || !Schema::hasTable('rw')) {
            return '-';
        }

        $rw = DB::table('rw')
            ->where('id', $kegiatan->rw_id)
            ->first();

        if (!$rw) {
            return 'RW '.$kegiatan->rw_id;
        }

        foreach ([
            'nama_posyandu',
            'nama_rw',
            'nomor_rw',
            'kode_rw',
        ] as $column) {
            $value = $rw->{$column} ?? null;

            if ($value) {
                $value = (string) $value;

                return stripos($value, 'rw') === 0
                    ? $value
                    : 'RW '.$value;
            }
        }

        return 'RW '.$kegiatan->rw_id;
    }
}
