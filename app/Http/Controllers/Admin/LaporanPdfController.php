<?php

namespace App\Http\Controllers\Admin;

use App\Models\Rw;
use App\Http\Controllers\Controller;
use App\Enums\StatusKehamilanEnum;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use App\Models\Puskesmas;
use App\Models\WilayahKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanPdfController extends Controller
{
    public function download(Request $request)
    {
        $request->validate([
            'tab' => [
                'required',
                'in:rekap-kesehatan,kegiatan-posyandu,data-risiko,rekap-pemeriksaan',
            ],
            'periode' => ['nullable', 'date_format:Y-m'],
            'wilayah_id' => ['nullable', 'integer', 'exists:wilayah_kerja,id'],
            'rw_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $isBidan = $user->hasRole('bidan');

        /*
        |--------------------------------------------------------------------------
        | Menentukan cakupan data berdasarkan role
        |--------------------------------------------------------------------------
        | Admin : seluruh wilayah kerja di Puskesmas miliknya.
        | Bidan : hanya wilayah kerja miliknya.
        */

if ($isBidan) {
    $user->loadMissing('bidan.wilayahKerja.kelurahanDesa');

    $bidan = $user->bidan;
    $wilayahKerjaBidan = $bidan?->wilayahKerja;

    abort_unless(
        $wilayahKerjaBidan && $wilayahKerjaBidan->kelurahan_desa_id,
        403,
        'Akun Bidan belum memiliki wilayah kerja yang lengkap.'
    );

    $wilayahIdBidan = $bidan->wilayah_kerja_id;
    $kelurahanDesaId = $wilayahKerjaBidan->kelurahan_desa_id;

    $daftarRw = Rw::query()
        ->where('kelurahan_desa_id', $kelurahanDesaId)
        ->orderBy('nomor_rw')
        ->get();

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

    $rwIds = $rwTerpilih !== null
        ? [$rwTerpilih]
        : $daftarRw->pluck('id')->all();

    $wilayahIds = collect([$wilayahIdBidan]);
    $wilayahTerpilih = $wilayahIdBidan;

    $namaDesa = $wilayahKerjaBidan->kelurahanDesa?->nama_kelurahan_desa
        ?? $wilayahKerjaBidan->nama_wilayah;

    $namaWilayah = ($rwTerpilih !== null
        ? 'Posyandu RW ' . $daftarRw->firstWhere('id', $rwTerpilih)->nomor_rw
        : 'Semua Posyandu') . ' — ' . $namaDesa;

} else {
    $user->loadMissing('admin');

    $puskesmasId = $user->admin?->puskesmas_id;

    abort_unless(
        $puskesmasId,
        403,
        'Akun Admin belum terhubung dengan Puskesmas.'
    );

    $wilayahIds = WilayahKerja::query()
        ->where('puskesmas_id', $puskesmasId)
        ->pluck('id');

    abort_if(
        $wilayahIds->isEmpty(),
        403,
        'Puskesmas ini belum memiliki data wilayah kerja.'
    );

    $wilayahTerpilih = $request->input('wilayah_id');

    if ($wilayahTerpilih) {
        abort_unless(
            $wilayahIds->contains((int) $wilayahTerpilih),
            403,
            'Wilayah yang dipilih bukan bagian dari Puskesmas Anda.'
        );

        $wilayahIds = collect([(int) $wilayahTerpilih]);
    }

    $rwIds = [];

    if ($wilayahTerpilih) {
        $namaWilayah = WilayahKerja::whereIn('id', $wilayahIds)
            ->value('nama_wilayah') ?? 'Wilayah Kerja';
    } else {
        $namaWilayah = Puskesmas::where(
            'id',
            $puskesmasId
<<<<<<< Updated upstream
        )->value('nama_puskesmas') ?? 'Puskesmas';
    }
}

        $judul = match ($tab) {
            'rekap-kesehatan' => 'Rekap Kesehatan',
            'kegiatan-posyandu' => 'Kegiatan Posyandu',
            'data-risiko' => 'Data Risiko',
            'rekap-pemeriksaan' => 'Rekap Pemeriksaan',
        };

        $data = collect();
        $grafikStatus = null;
=======
        ) {
            if ($isBidan) {
                $query->whereIn('rw_id', $rwIds);
            } else {
                $query->where(function ($scope) use ($wilayahIds, $puskesmasId) {
                    $scope->whereIn('id_wilayah', $wilayahIds);

                    if ($puskesmasId) {
                        $scope->orWhereHas(
                            'rw.kelurahanDesa',
                            fn ($kelurahan) => $kelurahan->where(
                                'puskesmas_id',
                                $puskesmasId
                            )
                        );
                    }
                });
            }

            $query->whereBetween('tanggal', [$awal, $akhirStr]);
                    };

                    /*
                    |--------------------------------------------------------------------------
                    | JUDUL DAN DATA AWAL
                    |--------------------------------------------------------------------------
                    */

                    $judul = match ($tab) {
                        'rekap-kesehatan' => 'Rekap Kesehatan',
                        'kegiatan-posyandu' => 'Laporan Kegiatan Posyandu',
                        'data-risiko' => 'Data Risiko',
                        'rekap-pemeriksaan' => 'Rekap Kegiatan',
                    };

                    $data = collect();
                    $jadwalPemeriksaan = collect();
                    $grafikStatus = null;
>>>>>>> Stashed changes

                    /*
                    |--------------------------------------------------------------------------
                    | TAB 1: REKAP KESEHATAN
                    |--------------------------------------------------------------------------
                    */

<<<<<<< Updated upstream
        if ($tab === 'rekap-kesehatan') {
            $data = WilayahKerja::query()
                ->whereIn('id', $wilayahIds)
                ->orderBy('nama_wilayah')
                ->get()
                ->map(function ($wilayah) use ($mulai, $akhir) {
=======
                    if ($tab === 'rekap-kesehatan') {
                        $data = WilayahKerja::query()
                            ->whereIn('id', $wilayahIds)
                            ->orderBy('nama_wilayah')
                            ->get()
                            ->map(function ($wilayah) use (
                                $awal,
                                $akhirStr,
                                $isBidan,
                                $rwIds,
                                $puskesmasId
                            ) {
                                // Filter Ibu khusus wilayah ini.
                                $filterIbuWilayah = function ($query) use (
                                    $wilayah,
                                    $isBidan,
                                    $rwIds
                                ) {
                                    $query->where('wilayah_kerja_id', $wilayah->id);

                                    if ($isBidan) {
                                        $query->whereHas(
                                            'rt',
                                            fn ($rt) => $rt->whereIn('rw_id', $rwIds)
                                        );
                                    }
                                };

                            // Filter kegiatan khusus wilayah ini (sama dengan index).
            $filterKegiatanWilayah = function ($query) use (
                $wilayah,
                $isBidan,
                $rwIds,
                $awal,
                $akhirStr,
                $puskesmasId
            ) {
                if ($isBidan) {
                    $query->whereIn('rw_id', $rwIds);
                } else {
                    $query->where(function ($scope) use ($wilayah, $puskesmasId) {
                        $scope->where('id_wilayah', $wilayah->id);

                        if ($wilayah->kelurahan_desa_id) {
                            $scope->orWhereHas(
                                'rw.kelurahanDesa',
                                fn ($kelurahan) => $kelurahan
                                    ->where('id', $wilayah->kelurahan_desa_id)
                                    ->where('puskesmas_id', $puskesmasId)
                            );
                        }
                    });
                }

                $query->whereBetween('tanggal', [$awal, $akhirStr]);
            };

                    // Jumlah Ibu yang masih berstatus hamil.
>>>>>>> Stashed changes
                    $ibuHamil = Ibu::query()
                        ->where('wilayah_kerja_id', $wilayah->id)
                        ->where(
                            'status_kehamilan',
                            StatusKehamilanEnum::Hamil->value
                        )
                        ->count();

                    $anak = Anak::query()
                        ->whereHas('ibu', function ($query) use ($wilayah) {
                            $query->where(
                                'wilayah_kerja_id',
                                $wilayah->id
                            );
                        })
                        ->count();

                    $ibuDiperiksa = PemeriksaanIbu::query()
                        ->whereBetween('tgl_pemeriksaan', [
                            $mulai->toDateString(),
                            $akhir->toDateString(),
                        ])
                        ->whereHas('ibu', function ($query) use ($wilayah) {
                            $query->where(
                                'wilayah_kerja_id',
                                $wilayah->id
                            );
                        })
                        ->distinct()
                        ->count('ibu_id');

                    $anakDiperiksa = PemeriksaanPosyandu::query()
                        ->whereHas('kegiatan', function ($query) use ($mulai, $akhir, $wilayah) {
                            $query->where('id_wilayah', $wilayah->id)
                                ->whereBetween('tanggal', [
                                    $mulai->toDateString(),
                                    $akhir->toDateString(),
                                ]);
                        })
                        ->distinct()
                        ->count('anak_id');

                    $ibuRisiko = PemeriksaanIbu::query()
                        ->whereBetween('tgl_pemeriksaan', [
                            $mulai->toDateString(),
                            $akhir->toDateString(),
                        ])
                        ->where(
                            'status_kesehatan',
                            PemeriksaanIbu::PERLU_PERHATIAN
                        )
                        ->whereHas('ibu', function ($query) use ($wilayah) {
                            $query->where(
                                'wilayah_kerja_id',
                                $wilayah->id
                            );
                        })
                        ->distinct()
                        ->count('ibu_id');

                    $anakRisiko = PemeriksaanPosyandu::query()
                        ->where(
                            'tingkat_risiko',
                            PemeriksaanPosyandu::RISIKO_TINGGI
                        )
                        ->whereHas('kegiatan', function ($query) use ($mulai, $akhir, $wilayah) {
                            $query->where('id_wilayah', $wilayah->id)
                                ->whereBetween('tanggal', [
                                    $mulai->toDateString(),
                                    $akhir->toDateString(),
                                ]);
                        })
                        ->distinct()
                        ->count('anak_id');

                    $diperiksa = $ibuDiperiksa + $anakDiperiksa;
                    $risiko = $ibuRisiko + $anakRisiko;

                    return (object) [
                        'wilayah' => $wilayah->nama_wilayah,
                        'ibu_hamil' => $ibuHamil,
                        'anak' => $anak,
                        'diperiksa' => $diperiksa,
                        'risiko' => $risiko,
                        'persentase' => $diperiksa > 0
                            ? round(($risiko / $diperiksa) * 100, 1)
                            : 0,
                        'ibu_diperiksa' => $ibuDiperiksa,
                        'ibu_risiko' => $ibuRisiko,
                        'anak_diperiksa' => $anakDiperiksa,
                        'anak_risiko' => $anakRisiko,
                    ];
                });

                

            $grafikStatus = [
                'ibu_normal' => max(
                    $data->sum('ibu_diperiksa') - $data->sum('ibu_risiko'),
                    0
                ),
                'ibu_perhatian' => $data->sum('ibu_risiko'),
                'anak_normal' => max(
                    $data->sum('anak_diperiksa') - $data->sum('anak_risiko'),
                    0
                ),
                'anak_perhatian' => $data->sum('anak_risiko'),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | TAB 2: KEGIATAN POSYANDU
        |--------------------------------------------------------------------------
        */

        if ($tab === 'kegiatan-posyandu') {
            $data = KegiatanPosyandu::query()
                ->with('wilayah')
                ->withCount('pemeriksaan')
                ->whereIn('id_wilayah', $wilayahIds)
                ->whereBetween('tanggal', [
                    $mulai->toDateString(),
                    $akhir->toDateString(),
                ])
                ->orderBy('tanggal')
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | TAB 3: DATA RISIKO
        |--------------------------------------------------------------------------
        */

        if ($tab === 'data-risiko') {
            // Risiko ibu: pemeriksaan terakhir dengan status perlu perhatian.
            $ibu = PemeriksaanIbu::query()
                ->with(['ibu.user', 'ibu.wilayahKerja'])
                ->terakhirPerIbu()
                ->where(
                    'status_kesehatan',
                    PemeriksaanIbu::PERLU_PERHATIAN
                )
                ->whereBetween('tgl_pemeriksaan', [
                    $mulai->toDateString(),
                    $akhir->toDateString(),
                ])
->whereHas('ibu', $filterIbu)
                ->get();

            foreach ($ibu as $item) {
                $data->push((object) [
                    'nama' => $item->ibu?->user?->name ?? '-',
                    'jenis' => 'Ibu',
                    'wilayah' => $item->ibu?->wilayahKerja?->nama_wilayah ?? '-',
                    'tanggal' => $item->tgl_pemeriksaan,
                    'indikator' => 'Status pemeriksaan: Perlu Perhatian',
                    'penanda' => ['Perlu Perhatian'],
                ]);
            }

            // Anak: pemeriksaan terakhir dengan risiko tinggi atau stunting.
            $anak = PemeriksaanPosyandu::query()
                ->with(['anak.ibu.wilayahKerja', 'kegiatan'])
                ->terakhirPerAnak()
->whereHas('kegiatan', $filterKegiatan)
->whereHas('anak.ibu', $filterIbu)
                ->where(function ($query) {
                    $query->where(
                        'tingkat_risiko',
                        PemeriksaanPosyandu::RISIKO_TINGGI
                    )->orWhereIn('status_stunting', [
                        PemeriksaanPosyandu::STUNTING_PENDEK,
                        PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                    ]);
                })
                ->get();

            foreach ($anak as $item) {
                $penanda = [];

                if ($item->tingkat_risiko === PemeriksaanPosyandu::RISIKO_TINGGI) {
                    $penanda[] = 'Risiko Tinggi';
                }

                if ($item->status_stunting === PemeriksaanPosyandu::STUNTING_PENDEK) {
                    $penanda[] = 'Pendek';
                }

                if ($item->status_stunting === PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK) {
                    $penanda[] = 'Sangat Pendek';
                }

                $data->push((object) [
                    'nama' => $item->anak?->nama_anak ?? '-',
                    'jenis' => 'Anak',
                    'wilayah' => $item->anak?->ibu?->wilayahKerja?->nama_wilayah ?? '-',
                    'tanggal' => $item->tgl_pemeriksaan
                        ?? $item->kegiatan?->tanggal,
                    'indikator' => 'BB: '
                        . ($item->berat_badan ?? '-')
                        . ' kg, TB: '
                        . ($item->tinggi_badan ?? '-')
                        . ' cm',
                    'penanda' => $penanda,
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | TAB 4: REKAP PEMERIKSAAN
        |--------------------------------------------------------------------------
        */

        if ($tab === 'rekap-pemeriksaan') {
            $ibu = PemeriksaanIbu::query()
                ->whereBetween('tgl_pemeriksaan', [
                    $mulai->toDateString(),
                    $akhir->toDateString(),
                ])
                ->whereHas('ibu', function ($query) use ($wilayahIds) {
                    $query->whereIn('wilayah_kerja_id', $wilayahIds);
                })
                ->count();

            $anak = PemeriksaanPosyandu::query()
                ->whereHas('kegiatan', function ($query) use ($mulai, $akhir, $wilayahIds) {
                    $query->whereIn('id_wilayah', $wilayahIds)
                        ->whereBetween('tanggal', [
                            $mulai->toDateString(),
                            $akhir->toDateString(),
                        ]);
                })
                ->count();

            $kegiatan = KegiatanPosyandu::query()
->where($filterKegiatan)
                ->count();

            $data->push((object) [
                'bulan' => $mulai->translatedFormat('F Y'),
                'ibu' => $ibu,
                'anak' => $anak,
                'kegiatan' => $kegiatan,
                'total' => $ibu + $anak,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Periksa apakah laporan memiliki data
        |--------------------------------------------------------------------------
        */

        $kosong = match ($tab) {
            'rekap-kesehatan' => (
                $data->sum('ibu_hamil')
                + $data->sum('anak')
                + $data->sum('diperiksa')
                + $data->sum('risiko')
            ) <= 0,

            'kegiatan-posyandu' => $data->isEmpty(),

            'data-risiko' => $data->isEmpty(),

            'rekap-pemeriksaan' => (
                $data->sum('ibu')
                + $data->sum('anak')
                + $data->sum('kegiatan')
            ) <= 0,

            default => true,
        };

        if ($kosong) {
            $routePrefix = $isBidan ? 'bidan' : 'admin';

            return redirect()
                ->route($routePrefix . '.laporan.index', [
[
    'tab' => $tab,
    'periode' => $periode,
    'wilayah_id' => $wilayahTerpilih,
    'rw_id' => $isBidan ? $rwTerpilih : null,
]
                ])
                ->with(
                    'error',
                    'Belum ada data untuk laporan ini. Silakan pilih periode atau wilayah lain.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Generate PDF
        |--------------------------------------------------------------------------
        */

        $pdf = Pdf::loadView('admin.laporan.pdf', [
            'data' => $data,
            'judul' => $judul,
            'periode' => $periode,
            'namaWilayah' => $namaWilayah,
            'tab' => $tab,
            'grafikStatus' => $grafikStatus,
        ])->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-' . $tab . '-' . $periode . '.pdf'
        );
    }
}