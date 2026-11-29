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
        $request->validate([
            'periode' => ['nullable', 'date_format:Y-m'],
            'rw_id' => ['nullable', 'integer'],
        ]);

        /*
        |--------------------------------------------------------------------------
        | 1. Ambil wilayah Bidan
        |--------------------------------------------------------------------------
        */

        $bidan = Bidan::with('wilayahKerja.kelurahanDesa')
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

        /*
        |--------------------------------------------------------------------------
        | 2. Daftar RW di desa Bidan
        |--------------------------------------------------------------------------
        */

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

        /*
        |--------------------------------------------------------------------------
        | 3. Periode laporan
        |--------------------------------------------------------------------------
        */

        $periode = $request->input('periode') ?: now()->format('Y-m');

        $tanggalMulai = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
        $tanggalAkhir = $tanggalMulai->copy()->endOfMonth();

        $tanggalAwalString = $tanggalMulai->toDateString();
        $tanggalAkhirString = $tanggalAkhir->toDateString();

        /*
        |--------------------------------------------------------------------------
        | 4. Helper cakupan data
        |--------------------------------------------------------------------------
        | Ibu dan Anak terdaftar dikelompokkan berdasarkan RW tempat tinggal.
        | Pemeriksaan Anak dikelompokkan berdasarkan RW kegiatan Posyandu.
        */

        $filterIbu = function ($query) use ($rwIds) {
            $query->whereHas('rt', function ($rtQuery) use ($rwIds) {
                $rtQuery->whereIn('rw_id', $rwIds);
            });
        };

        $filterIbuDesa = function ($query) use ($kelurahanDesaId) {
            $query->whereHas('rt.rw', function ($rwQuery) use ($kelurahanDesaId) {
                $rwQuery->where('kelurahan_desa_id', $kelurahanDesaId);
            });
        };

        $filterKegiatan = function ($query) use (
            $rwIds,
            $tanggalAwalString,
            $tanggalAkhirString
        ) {
            $query->whereIn('rw_id', $rwIds)
                ->whereBetween('tanggal', [
                    $tanggalAwalString,
                    $tanggalAkhirString,
                ]);
        };

        $filterAnakDesa = function ($query) use ($filterIbuDesa) {
            $query->whereHas('ibu', $filterIbuDesa);
        };

        /*
        |--------------------------------------------------------------------------
        | 5. Rekap per Posyandu/RW
        |--------------------------------------------------------------------------
        */

        $rekapWilayah = $rwUntukLaporan->map(function ($rw) use (
            $tanggalAwalString,
            $tanggalAkhirString,
            $kelurahanDesaId
        ) {
            // Jumlah Ibu hamil yang tinggal di RW ini.
            $ibuHamil = Ibu::query()
                ->where('status_kehamilan', StatusKehamilanEnum::Hamil->value)
                ->whereHas('rt', function ($query) use ($rw) {
                    $query->where('rw_id', $rw->id);
                })
                ->count();

            // Jumlah Anak yang ibunya tinggal di RW ini.
            $jumlahAnak = Anak::query()
                ->whereHas('ibu.rt', function ($query) use ($rw) {
                    $query->where('rw_id', $rw->id);
                })
                ->count();

            // Ibu yang memiliki pemeriksaan pada periode laporan.
            $ibuDiperiksa = PemeriksaanIbu::query()
                ->whereBetween('tgl_pemeriksaan', [
                    $tanggalAwalString,
                    $tanggalAkhirString,
                ])
                ->whereHas('ibu.rt', function ($query) use ($rw) {
                    $query->where('rw_id', $rw->id);
                })
                ->distinct()
                ->count('ibu_id');

            // Ibu dengan status perlu perhatian pada periode laporan.
            $ibuRisiko = PemeriksaanIbu::query()
                ->terakhirPerIbu()
                ->where('status_kesehatan', PemeriksaanIbu::PERLU_PERHATIAN)
                ->whereBetween('tgl_pemeriksaan', [
                    $tanggalAwalString,
                    $tanggalAkhirString,
                ])
                ->whereHas('ibu.rt', function ($query) use ($rw) {
                    $query->where('rw_id', $rw->id);
                })
                ->distinct()
                ->count('ibu_id');

            // Pemeriksaan Anak berdasarkan RW tempat kegiatan berlangsung.
            $queryPemeriksaanAnak = function () use (
                $rw,
                $tanggalAwalString,
                $tanggalAkhirString,
                $kelurahanDesaId
            ) {
                return PemeriksaanPosyandu::query()
                    ->terakhirPerAnak()
                    ->whereHas('kegiatan', function ($query) use (
                        $rw,
                        $tanggalAwalString,
                        $tanggalAkhirString
                    ) {
                        $query->where('rw_id', $rw->id)
                            ->whereBetween('tanggal', [
                                $tanggalAwalString,
                                $tanggalAkhirString,
                            ]);
                    })
                    ->whereHas('anak.ibu.rt.rw', function ($query) use ($kelurahanDesaId) {
                        $query->where('kelurahan_desa_id', $kelurahanDesaId);
                    });
            };

            $risikoRendah = $queryPemeriksaanAnak()
                ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_RENDAH)
                ->distinct()
                ->count('anak_id');

            $risikoSedang = $queryPemeriksaanAnak()
                ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_SEDANG)
                ->distinct()
                ->count('anak_id');

            $risikoTinggi = $queryPemeriksaanAnak()
                ->where('tingkat_risiko', PemeriksaanPosyandu::RISIKO_TINGGI)
                ->distinct()
                ->count('anak_id');

            $stunting = $queryPemeriksaanAnak()
                ->whereIn('status_stunting', [
                    PemeriksaanPosyandu::STUNTING_PENDEK,
                    PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK,
                ])
                ->distinct()
                ->count('anak_id');

            return (object) [
                'rw_id' => $rw->id,
                'nama_wilayah' => 'Posyandu RW ' . $rw->nomor_rw,
                'nomor_rw' => $rw->nomor_rw,
                'ibu_hamil' => $ibuHamil,
                'anak' => $jumlahAnak,
                'ibu_diperiksa' => $ibuDiperiksa,
                'ibu_risiko' => $ibuRisiko,
                'risiko_rendah' => $risikoRendah,
                'risiko_sedang' => $risikoSedang,
                'risiko_tinggi' => $risikoTinggi,
                'stunting' => $stunting,
            ];
        })->values();

        /*
        |--------------------------------------------------------------------------
        | 6. Ringkasan kartu
        |--------------------------------------------------------------------------
        */

        $jumlahIbuHamil = $rekapWilayah->sum('ibu_hamil');
        $jumlahAnak = $rekapWilayah->sum('anak');
        $ibuPerhatian = $rekapWilayah->sum('ibu_risiko');
        $jumlahStunting = $rekapWilayah->sum('stunting');

        $jumlahPemeriksaanIbu = PemeriksaanIbu::query()
            ->whereBetween('tgl_pemeriksaan', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->whereHas('ibu', $filterIbu)
            ->count();

        $jumlahPemeriksaanAnak = PemeriksaanPosyandu::query()
            ->whereHas('kegiatan', $filterKegiatan)
            ->whereHas('anak', $filterAnakDesa)
            ->count();

        $jumlahKegiatan = KegiatanPosyandu::query()
            ->whereIn('rw_id', $rwIds)
            ->whereBetween('tanggal', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->count();

        $ringkasan = [
            'ibu_hamil' => $jumlahIbuHamil,
            'anak' => $jumlahAnak,
            'ibu_risiko_tinggi' => $ibuPerhatian,
            'anak_stunting' => $jumlahStunting,
            'total_data' => $jumlahPemeriksaanIbu + $jumlahPemeriksaanAnak,
            'perlu_perhatian' => $ibuPerhatian
                + $rekapWilayah->sum('risiko_tinggi'),
        ];

        /*
        |--------------------------------------------------------------------------
        | 7. Grafik status pemeriksaan
        |--------------------------------------------------------------------------
        */

        $grafikStatus = [
            'ibu_normal' => PemeriksaanIbu::query()
                ->whereBetween('tgl_pemeriksaan', [
                    $tanggalAwalString,
                    $tanggalAkhirString,
                ])
                ->where('status_kesehatan', PemeriksaanIbu::NORMAL)
                ->whereHas('ibu', $filterIbu)
                ->count(),

            'ibu_perhatian' => PemeriksaanIbu::query()
                ->whereBetween('tgl_pemeriksaan', [
                    $tanggalAwalString,
                    $tanggalAkhirString,
                ])
                ->where('status_kesehatan', PemeriksaanIbu::PERLU_PERHATIAN)
                ->whereHas('ibu', $filterIbu)
                ->count(),

            'anak_normal' => $rekapWilayah->sum('risiko_rendah'),
            'anak_perhatian' => $rekapWilayah->sum('risiko_tinggi'),
        ];

        /*
        |--------------------------------------------------------------------------
        | 8. Laporan kegiatan Posyandu
        |--------------------------------------------------------------------------
        */

        $kegiatanPosyandu = KegiatanPosyandu::query()
            ->with(['wilayah', 'rw.kelurahanDesa'])
            ->withCount(['pemeriksaan as anak_diperiksa'])
            ->whereIn('rw_id', $rwIds)
            ->whereBetween('tanggal', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->orderBy('tanggal')
            ->get()
            ->map(function ($item) {
                $item->kelurahan = $item->rw?->kelurahanDesa?->nama_kelurahan_desa
                    ?? $item->wilayah?->nama_wilayah
                    ?? '-';

                $item->posyandu = $item->rw
                    ? 'Posyandu RW ' . $item->rw->nomor_rw
                    : '-';

                return $item;
            });

        /*
        |--------------------------------------------------------------------------
        | 9. Data risiko Ibu
        |--------------------------------------------------------------------------
        */

        $risikoIbu = PemeriksaanIbu::query()
            ->with(['ibu.user', 'ibu.wilayahKerja', 'ibu.rt.rw'])
            ->terakhirPerIbu()
            ->where('status_kesehatan', PemeriksaanIbu::PERLU_PERHATIAN)
            ->whereBetween('tgl_pemeriksaan', [
                $tanggalAwalString,
                $tanggalAkhirString,
            ])
            ->whereHas('ibu', $filterIbu)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 10. Data risiko Anak
        |--------------------------------------------------------------------------
        */

        $risikoAnak = PemeriksaanPosyandu::query()
            ->terakhirPerAnak()
            ->with([
                'anak.ibu.user',
                'anak.ibu.wilayahKerja',
                'anak.ibu.rt.rw',
                'kegiatan.rw.kelurahanDesa',
            ])
            ->whereHas('kegiatan', $filterKegiatan)
            ->whereHas('anak', $filterAnakDesa)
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

        $dataRisiko = collect();

        foreach ($risikoIbu as $item) {
            $dataRisiko->push((object) [
                'nama' => $item->ibu?->user?->name ?? '-',
                'jenis' => 'Ibu',
                'wilayah' => $namaDesa,
                'posyandu' => $item->ibu?->rt?->rw
                    ? 'Posyandu RW ' . $item->ibu->rt->rw->nomor_rw
                    : '-',
                'risiko' => 'Perlu Perhatian',
                'stunting' => null,
                'tanggal' => $item->tgl_pemeriksaan,
                'indikator' => 'Status pemeriksaan: Perlu Perhatian',
                'penanda' => 'Perlu Perhatian',
            ]);
        }

        foreach ($risikoAnak as $item) {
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

            $dataRisiko->push((object) [
                'nama' => $item->anak?->nama_anak ?? '-',
                'jenis' => 'Anak',
                'wilayah' => $namaDesa,
                'posyandu' => $item->kegiatan?->rw
                    ? 'Posyandu RW ' . $item->kegiatan->rw->nomor_rw
                    : '-',
                'risiko' => $item->tingkat_risiko === PemeriksaanPosyandu::RISIKO_TINGGI
                    ? 'Tinggi'
                    : '-',
                'stunting' => match ($item->status_stunting) {
                    PemeriksaanPosyandu::STUNTING_SANGAT_PENDEK => 'Sangat pendek',
                    PemeriksaanPosyandu::STUNTING_PENDEK => 'Pendek',
                    default => null,
                },
                'tanggal' => $item->tgl_pemeriksaan
                    ?? $item->kegiatan?->tanggal,
                'indikator' => 'BB: ' . ($item->berat_badan ?? '-')
                    . ' kg, TB: ' . ($item->tinggi_badan ?? '-') . ' cm',
                'penanda' => implode(', ', $penanda),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 11. Rekap pemeriksaan
        |--------------------------------------------------------------------------
        */

        $rekapPemeriksaan = collect([
            (object) [
                'bulan' => $tanggalMulai->translatedFormat('F Y'),
                'pemeriksaan_ibu' => $jumlahPemeriksaanIbu,
                'pemeriksaan_anak' => $jumlahPemeriksaanAnak,
                'kegiatan_posyandu' => $jumlahKegiatan,
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | 12. Data wilayah untuk kompatibilitas Blade
        |--------------------------------------------------------------------------
        */

        $wilayah = collect([$wilayahKerja]);

        return view('admin.laporan.index', compact(
            'wilayah',
            'rekapWilayah',
            'ringkasan',
            'periode',
            'grafikStatus',
            'kegiatanPosyandu',
            'dataRisiko',
            'rekapPemeriksaan',
            'daftarRw',
            'rwTerpilih',
            'rwIds',
            'namaDesa',
            'namaPosyandu'
        ))->with('base', 'bidan');
    }
}
