<?php

namespace App\Http\Controllers\Admin;

use App\Support\DampakRisiko;
use App\Enums\StatusKehamilanEnum;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\JadwalPemeriksaan;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use App\Models\Puskesmas;
use App\Models\Rw;
use App\Models\WilayahKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanPdfController extends Controller
{
    public function download(Request $request)
    {
        $validated = $request->validate([
            'tab' => [
                'required',
                'in:rekap-kesehatan,kegiatan-posyandu,data-risiko,rekap-pemeriksaan',
            ],
            'periode' => ['nullable', 'date_format:Y-m'],
            'wilayah_id' => ['nullable', 'integer', 'exists:wilayah_kerja,id'],
            'rw_id' => ['nullable', 'integer'],
        ]);

        $tab = $validated['tab'];
        $periode = $validated['periode'] ?? null;

        if ($periode) {
            $mulai = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
            $akhir = $mulai->copy()->endOfMonth();
        } else {
            $mulai = Carbon::parse('1900-01-01')->startOfDay();
            $akhir = Carbon::parse('9999-12-31')->endOfDay();
        }

        $awal = $mulai->toDateString();
        $akhirStr = $akhir->toDateString();

        $user = $request->user();
        $isBidan = $user->hasRole('bidan');

        $puskesmasId = null;
        $rwTerpilih = null;
        $wilayahTerpilih = null;

        /*
        |--------------------------------------------------------------------------
        | CAKUPAN DATA BERDASARKAN ROLE
        |--------------------------------------------------------------------------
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

                $namaWilayah = WilayahKerja::whereIn('id', $wilayahIds)
                    ->value('nama_wilayah') ?? 'Wilayah Kerja';
            } else {
                $namaWilayah = Puskesmas::where('id', $puskesmasId)
                    ->value('nama_puskesmas') ?? 'Puskesmas';
            }

            $rwIds = [];
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER
        |--------------------------------------------------------------------------
        */

        // Filter Ibu sesuai role.
        $filterIbu = function ($query) use ($isBidan, $wilayahIds, $rwIds) {
            if ($isBidan) {
                $query->whereHas(
                    'rt',
                    fn ($rt) => $rt->whereIn('rw_id', $rwIds)
                );
            } else {
                $query->whereIn('wilayah_kerja_id', $wilayahIds);
            }
        };

        // Filter kegiatan Posyandu sesuai role dan periode.
        $filterKegiatan = function ($query) use (
            $isBidan,
            $wilayahIds,
            $rwIds,
            $awal,
            $akhirStr,
            $puskesmasId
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

                    /*
                    |--------------------------------------------------------------------------
                    | TAB 1: REKAP KESEHATAN
                    |--------------------------------------------------------------------------
                    */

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
                    $ibuHamil = Ibu::query()
                        ->where(
                            'status_kehamilan',
                            StatusKehamilanEnum::Hamil->value
                        )
                        ->where($filterIbuWilayah)
                        ->count();

                    // Jumlah seluruh Anak terdaftar.
                    $anakTerdaftar = Anak::query()
                        ->whereHas('ibu', $filterIbuWilayah)
                        ->count();

                    // Ibu yang sudah diperiksa pada periode.
                    $ibuDiperiksa = PemeriksaanIbu::query()
                        ->whereBetween('tgl_pemeriksaan', [$awal, $akhirStr])
                        ->whereHas('ibu', $filterIbuWilayah)
                        ->distinct()
                        ->count('ibu_id');

                    // Anak yang sudah diperiksa pada periode.
                    $anakDiperiksa = PemeriksaanPosyandu::query()
                        ->whereHas('kegiatan', $filterKegiatanWilayah)
                        ->whereHas('anak.ibu', $filterIbuWilayah)
                        ->distinct()
                        ->count('anak_id');

                    // Status risiko Ibu.
                    $ibuStatus = PemeriksaanIbu::query()
                        ->terakhirPerIbu()
                        ->whereBetween('tgl_pemeriksaan', [$awal, $akhirStr])
                        ->whereHas('ibu', $filterIbuWilayah)
                        ->get();

                    $ibuRendah = $ibuStatus
                        ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_RENDAH)
                        ->count();

                    $ibuSedang = $ibuStatus
                        ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_SEDANG)
                        ->count();

                    $ibuTinggi = $ibuStatus
                        ->where('tingkat_risiko', PemeriksaanIbu::RISIKO_TINGGI)
                        ->count();

                    // Status risiko dan stunting Anak.
                    $anakStatus = PemeriksaanPosyandu::query()
                        ->terakhirPerAnak()
                        ->whereBetween('tgl_pemeriksaan', [$awal, $akhirStr])
                        ->whereHas('kegiatan', $filterKegiatanWilayah)
                        ->whereHas('anak.ibu', $filterIbuWilayah)
                        ->get();

                    $risikoPerhatian = [
                        PemeriksaanPosyandu::RISIKO_SEDANG,
                        PemeriksaanPosyandu::RISIKO_TINGGI,
                    ];

                    $anakRendah = $anakStatus
                        ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_RENDAH)
                        ->count();

                    $anakSedang = $anakStatus
                        ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_SEDANG)
                        ->count();

                    $anakTinggi = $anakStatus
                        ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_TINGGI)
                        ->count();

                    // Normal dengan risiko sedang/tinggi dihitung sebagai waspada.
                    $stuntingNormalSemua = $anakStatus
                        ->where('status_stunting', 'normal');

                    $stuntingWaspada = $stuntingNormalSemua
                        ->filter(fn ($p) => in_array(
                            $p->tingkat_risiko,
                            $risikoPerhatian,
                            true
                        ))
                        ->count();

                    $stuntingNormal = $stuntingNormalSemua->count()
                        - $stuntingWaspada;

                    $stuntingPendek = $anakStatus
                        ->where(
                            'status_stunting',
                            PemeriksaanPosyandu::STUNTING_PENDEK
                        )
                        ->count();

                    $stuntingSangatPendek = $anakStatus
                        ->where(
                            'status_stunting',
                            PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK
                        )
                        ->count();

                    $ibuPerhatian = $ibuSedang + $ibuTinggi;
                    $anakPerhatian = $anakSedang + $anakTinggi;

                    $jumlahDiperiksa = $ibuDiperiksa + $anakDiperiksa;
                    $jumlahPerhatian = $ibuPerhatian + $anakPerhatian;

                    return (object) [
                        'wilayah' => $wilayah->nama_wilayah,

                        // Ibu hamil.
                        'ibu_hamil' => $ibuHamil,
                        'ibu_diperiksa' => $ibuDiperiksa,
                        'ibu_belum' => max($ibuHamil - $ibuDiperiksa, 0),
                        'ibu_rendah' => $ibuRendah,
                        'ibu_sedang' => $ibuSedang,
                        'ibu_tinggi' => $ibuTinggi,
                        'ibu_perhatian' => $ibuPerhatian,

                        // Anak.
                        'anak' => $anakTerdaftar,
                        'anak_diperiksa' => $anakDiperiksa,
                        'anak_belum' => max($anakTerdaftar - $anakDiperiksa, 0),
                        'anak_rendah' => $anakRendah,
                        'anak_sedang' => $anakSedang,
                        'anak_tinggi' => $anakTinggi,
                        'anak_perhatian' => $anakPerhatian,

                        // Stunting.
                        'stunting_normal' => $stuntingNormal,
                        'stunting_waspada' => $stuntingWaspada,
                        'stunting_pendek' => $stuntingPendek,
                        'stunting_sangat_pendek' => $stuntingSangatPendek,

                        // Total.
                        'diperiksa' => $jumlahDiperiksa,
                        'risiko' => $jumlahPerhatian,
                        'persentase' => $jumlahDiperiksa > 0
                            ? round(
                                ($jumlahPerhatian / $jumlahDiperiksa) * 100,
                                1
                            )
                            : 0,
                    ];
                });

                

            $grafikStatus = [
                'ibu_rendah' => $data->sum('ibu_rendah'),
                'ibu_sedang' => $data->sum('ibu_sedang'),
                'ibu_tinggi' => $data->sum('ibu_tinggi'),

                'anak_rendah' => $data->sum('anak_rendah'),
                'anak_sedang' => $data->sum('anak_sedang'),
                'anak_tinggi' => $data->sum('anak_tinggi'),

                'stunting_normal' => $data->sum('stunting_normal'),
                'stunting_waspada' => $data->sum('stunting_waspada'),
                'stunting_pendek' => $data->sum('stunting_pendek'),
                'stunting_sangat_pendek' => $data->sum('stunting_sangat_pendek'),
            ];
        }

      
/*
|--------------------------------------------------------------------------
| TAB 2: KEGIATAN POSYANDU DAN JADWAL PEMERIKSAAN IBU HAMIL
|--------------------------------------------------------------------------
*/

if ($tab === 'kegiatan-posyandu') {

    // Jadwal pemeriksaan ibu hamil.
    $jadwalPemeriksaan = JadwalPemeriksaan::query()
        ->with(['jadwal', 'wilayahKerja'])
        ->whereIn('id_wilayah_kerja', $wilayahIds)
        ->whereHas('jadwal', function ($query) use ($awal, $akhirStr) {
            $query->whereBetween('tanggal', [$awal, $akhirStr]);
        })
        ->get()
        ->sortBy(fn ($item) => $item->jadwal?->tanggal)
        ->values()
        ->map(function ($item) use ($filterIbu) {

            // Filter ibu sesuai wilayah dan RW berdasarkan role.
            $filterIbuJadwal = function ($query) use ($filterIbu, $item) {
                $filterIbu($query);

                $query->where(
                    'wilayah_kerja_id',
                    $item->id_wilayah_kerja
                );
            };

            // Jumlah ibu hamil terdaftar pada wilayah jadwal.
            $ibuTerdaftar = Ibu::query()
                ->where(
                    'status_kehamilan',
                    StatusKehamilanEnum::Hamil->value
                )
                ->where($filterIbuJadwal)
                ->count();

            // Jumlah ibu yang diperiksa pada jadwal tersebut.
            $ibuDiperiksa = PemeriksaanIbu::query()
                ->where(
                    'id_jadwal_pemeriksaan',
                    $item->id_jadwal_pemeriksaan
                )
                ->whereHas('ibu', function ($query) use ($filterIbuJadwal) {
                    $query->where(
                        'status_kehamilan',
                        StatusKehamilanEnum::Hamil->value
                    );

                    $query->where($filterIbuJadwal);
                })
                ->distinct()
                ->count('ibu_id');

            $item->ibu_terdaftar = $ibuTerdaftar;
            $item->ibu_diperiksa = $ibuDiperiksa;
            $item->ibu_belum = max(
                $ibuTerdaftar - $ibuDiperiksa,
                0
            );

            return $item;
        });

    // Daftar kegiatan Posyandu tetap seperti sebelumnya.
    $data = KegiatanPosyandu::query()
        ->with(['wilayah', 'rw.kelurahanDesa'])
        ->where($filterKegiatan)
        ->orderBy('tanggal')
        ->get()
        ->map(function ($item) use ($filterIbu) {

            // Jumlah anak terdaftar pada wilayah/RW kegiatan.
            $anakTerdaftar = Anak::query()
                ->whereHas('ibu', function ($ibu) use ($filterIbu, $item) {
                    $filterIbu($ibu);

                    if ($item->rw_id) {
                        $ibu->whereHas(
                            'rt',
                            fn ($rt) => $rt->where('rw_id', $item->rw_id)
                        );
                    }
                })
                ->count();

            // Jumlah anak yang diperiksa pada kegiatan tersebut.
            $anakDiperiksa = PemeriksaanPosyandu::query()
                ->where('kegiatan_posyandu_id', $item->id)
                ->distinct()
                ->count('anak_id');

            return (object) [
                'tanggal' => $item->tanggal,
                'jenis_kegiatan' => $item->jenis_kegiatan,
                'lokasi' => $item->lokasi
                    ?? $item->rw?->kelurahanDesa?->nama_kelurahan_desa
                    ?? $item->wilayah?->nama_wilayah
                    ?? '-',
                'wilayah' => $item->rw?->nomor_rw
                    ? 'RW ' . $item->rw->nomor_rw
                    : '-',
                'anak_terdaftar' => $anakTerdaftar,
                'anak_diperiksa' => $anakDiperiksa,
                'anak_belum' => max(
                    $anakTerdaftar - $anakDiperiksa,
                    0
                ),
            ];
        });
}

        /*
        |--------------------------------------------------------------------------
        | TAB 3: DATA RISIKO
        |--------------------------------------------------------------------------
        */

        if ($tab === 'data-risiko') {
            // Data pemeriksaan terakhir Ibu dalam periode.
            // Data risiko rendah juga diambil agar status perhatian
            // dapat menampilkan "Tidak Ada Perlu Perhatian".
            $ibuRisiko = PemeriksaanIbu::query()
                ->with(['ibu.user', 'ibu.wilayahKerja'])
                ->terakhirPerIbu()
                ->whereBetween('tgl_pemeriksaan', [$awal, $akhirStr])
                ->whereHas('ibu', $filterIbu)
                ->get();

            foreach ($ibuRisiko as $item) {
                $detailRisiko = DampakRisiko::ibu($item->tingkat_risiko);

                $perluPerhatian = in_array(
                    $item->tingkat_risiko,
                    [
                        PemeriksaanIbu::RISIKO_SEDANG,
                        PemeriksaanIbu::RISIKO_TINGGI,
                    ],
                    true
                );

                $data->push((object) [
                    'nama' => $item->ibu?->user?->name ?? '-',
                    'jenis' => 'Ibu Hamil',
                    'wilayah' => $item->ibu?->wilayahKerja?->nama_wilayah ?? '-',
                    'tanggal' => $item->tgl_pemeriksaan,
                    'indikator' => 'Skor risiko: ' . ($item->skor_risiko ?? '-'),
                    'penanda' => [
                        ucfirst($item->tingkat_risiko ?? '-'),
                    ],
                    'status' => $detailRisiko['status'],
                    'status_perhatian' => $perluPerhatian
                        ? 'Perlu Perhatian'
                        : 'Tidak Ada Perlu Perhatian',
                    'alasan' => $detailRisiko['alasan'],
                    'dampak' => $detailRisiko['dampak'],
                ]);
            }

            // Data pemeriksaan terakhir Anak dalam periode.
            $anakRisiko = PemeriksaanPosyandu::query()
                ->with([
                    'anak.ibu.wilayahKerja',
                    'anak.ibu.user',
                    'kegiatan',
                ])
                ->terakhirPerAnak()
                ->whereBetween('tgl_pemeriksaan', [$awal, $akhirStr])
                ->whereHas('kegiatan', $filterKegiatan)
                ->whereHas('anak.ibu', $filterIbu)
                ->get();

            foreach ($anakRisiko as $item) {
                $penanda = [];

                if ($item->tingkat_risiko === PemeriksaanPosyandu::RISIKO_SEDANG) {
                    $penanda[] = 'Risiko Sedang';
                }

                if ($item->tingkat_risiko === PemeriksaanPosyandu::RISIKO_TINGGI) {
                    $penanda[] = 'Risiko Tinggi';
                }

                if ($item->status_stunting === PemeriksaanPosyandu::STUNTING_PENDEK) {
                    $penanda[] = 'Pendek';
                }

                if ($item->status_stunting === PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK) {
                    $penanda[] = 'Sangat Pendek';
                }

                $statusStunting = $item->status_stunting ?? 'normal';

                $stuntingPerhatian = in_array(
                    $statusStunting,
                    [
                        PemeriksaanPosyandu::STUNTING_PENDEK,
                        PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                    ],
                    true
                );

                $risikoPerhatian = in_array(
                    $item->tingkat_risiko,
                    [
                        PemeriksaanPosyandu::RISIKO_SEDANG,
                        PemeriksaanPosyandu::RISIKO_TINGGI,
                    ],
                    true
                );

                // Normal dengan risiko sedang/tinggi tetap ditampilkan sebagai waspada.
                $statusUntukDampak = $statusStunting;

                if (! $stuntingPerhatian && $risikoPerhatian) {
                    $statusUntukDampak = 'waspada';
                }

                if (empty($penanda)) {
                    $penanda[] = 'Tidak ada penanda risiko';
                }

                $detailRisiko = DampakRisiko::anak($statusUntukDampak);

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
                    'status' => $detailRisiko['status'],
                    'status_perhatian' => ($stuntingPerhatian || $risikoPerhatian)
                        ? 'Perlu Perhatian'
                        : 'Tidak Ada Perlu Perhatian',
                    'alasan' => $detailRisiko['alasan'],
                    'dampak' => $detailRisiko['dampak'],
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | TAB 4: REKAP KEGIATAN
        |--------------------------------------------------------------------------
        */

        if ($tab === 'rekap-pemeriksaan') {
            $jumlahIbu = PemeriksaanIbu::query()
                ->whereBetween('tgl_pemeriksaan', [$awal, $akhirStr])
                ->whereHas('ibu', $filterIbu)
                ->count();

            $jumlahAnak = PemeriksaanPosyandu::query()
                ->whereHas('kegiatan', $filterKegiatan)
                ->whereHas('anak.ibu', $filterIbu)
                ->count();

            $jumlahKegiatan = KegiatanPosyandu::query()
                ->where($filterKegiatan)
                ->count();

            $data->push((object) [
                'bulan' => $periode
                    ? $mulai->translatedFormat('F Y')
                    : 'Semua Periode',
                'ibu' => $jumlahIbu,
                'anak' => $jumlahAnak,
                'kegiatan' => $jumlahKegiatan,
                'total' => $jumlahIbu + $jumlahAnak,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CEK DATA KOSONG
        |--------------------------------------------------------------------------
        */

        $kosong = match ($tab) {
            'rekap-kesehatan' => (
                $data->sum('ibu_hamil') + $data->sum('anak')
            ) <= 0,

            'kegiatan-posyandu' => (
                $data->isEmpty() && $jadwalPemeriksaan->isEmpty()
            ),

            'data-risiko' => $data->isEmpty(),

            'rekap-pemeriksaan' => $data->isEmpty()
                || (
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
                    'tab' => $tab,
                    'periode' => $periode,
                    'wilayah_id' => $wilayahTerpilih,
                    'rw_id' => $isBidan ? $rwTerpilih : null,
                ])
                ->with(
                    'error',
                    'Belum ada data untuk laporan ini. Silakan pilih periode atau wilayah lain.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | GENERATE PDF
        |--------------------------------------------------------------------------
        */

        $pdf = Pdf::loadView('admin.laporan.pdf', [
            'data' => $data,
            'jadwalPemeriksaan' => $jadwalPemeriksaan,
            'judul' => $judul,
            'periode' => $periode,
            'namaWilayah' => $namaWilayah,
            'tab' => $tab,
            'grafikStatus' => $grafikStatus,
        ])->setPaper('a4', 'portrait');

        return $pdf->download(
            'laporan-' . $tab . '-' . ($periode ?? 'semua-periode') . '.pdf'
        );
    }
}