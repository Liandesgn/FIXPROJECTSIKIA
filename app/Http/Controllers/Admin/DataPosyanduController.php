<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Jadwal;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanPosyandu;
use App\Models\WilayahKerja;
use App\Services\NotifikasiRisikoService;
use App\Services\StuntingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DataPosyanduController extends Controller
{
    /**
     * Halaman daftar anak untuk Admin, Bidan, dan Kader.
     */

public function index(Request $request): View
{
    $base = $this->base($request);
    $wilayahId = $this->wilayahId($request);

    /*
    |--------------------------------------------------------------------------
    | BIDAN DAN KADER
    |--------------------------------------------------------------------------
    */
    if (in_array($base, ['kader', 'bidan'], true)) {
        $user = $request->user()->loadMissing([
            'kader.wilayahKerja',
            'bidan.wilayahKerja',
        ]);

        $kelurahanDesaId = $base === 'kader'
            ? $user->kader?->wilayahKerja?->kelurahan_desa_id
            : $user->bidan?->wilayahKerja?->kelurahan_desa_id;

        $periodeFilter = $this->periode($request->input('periode'));

        $jadwalHariIni = null;
        $jadwalPosyanduBanner = null;

        // Daftar kegiatan tetap mengikuti bulan yang dipilih.
        $jadwalPosyanduHariIni = collect();

        if ($kelurahanDesaId) {
            $jadwalPosyanduHariIni = \App\Models\JadwalPosyandu::query()
                ->with([
                    'jadwal',
                    'kegiatan.rw',
                ])
                ->whereHas('jadwal', function ($q) use ($periodeFilter) {
                    if ($periodeFilter) {
                        $q->whereYear('tanggal', $periodeFilter[0])
                            ->whereMonth('tanggal', $periodeFilter[1]);
                    } else {
                        $q->whereDate('tanggal', today());
                    }
                })
                ->whereHas('kegiatan.rw', function ($q) use ($kelurahanDesaId) {
                    $q->where('kelurahan_desa_id', $kelurahanDesaId);
                })
                ->get()
                ->sortByDesc(fn ($item) => $item->jadwal?->tanggal)
                ->values();

            // Pertahankan aturan Kader sebelumnya.
            if ($base === 'kader' && ! $periodeFilter) {
                $jadwalPosyanduHariIni = $jadwalPosyanduHariIni
                    ->filter(function ($item) {
                        if (
                            ! $item->jadwal?->tanggal ||
                            ! $item->jadwal?->waktu
                        ) {
                            return false;
                        }

                        $waktuMulai = Carbon::parse($item->jadwal->tanggal)
                            ->setTimeFromTimeString($item->jadwal->waktu);

                        return $waktuMulai->between(
                            now()->copy()->subHours(24),
                            now()
                        );
                    })
                    ->values();
            }

            // Banner mengikuti bulan kalender dan hanya menampilkan
            // kegiatan yang waktu mulainya sudah tiba.
            $jadwalPosyanduBanner = \App\Models\JadwalPosyandu::query()
                ->with([
                    'jadwal',
                    'kegiatan.rw',
                ])
                ->whereHas('jadwal', function ($q) use ($periodeFilter) {
                    if ($periodeFilter) {
                        $q->whereYear('tanggal', $periodeFilter[0])
                            ->whereMonth('tanggal', $periodeFilter[1]);
                    } else {
                        $q->whereDate('tanggal', today());
                    }

                    $q->where(function ($tanggalQuery) {
                        $tanggalQuery
                            ->whereDate('tanggal', '<', today())
                            ->orWhere(function ($hariIniQuery) {
                                $hariIniQuery
                                    ->whereDate('tanggal', today())
                                    ->whereTime(
                                        'waktu',
                                        '<=',
                                        now()->format('H:i:s')
                                    );
                            });
                    });
                })
                ->whereHas('kegiatan.rw', function ($q) use ($kelurahanDesaId) {
                    $q->where('kelurahan_desa_id', $kelurahanDesaId);
                })
                ->get()
                ->sortByDesc(function ($item) {
                    if (
                        ! $item->jadwal?->tanggal ||
                        ! $item->jadwal?->waktu
                    ) {
                        return 0;
                    }

                  return Carbon::parse($item->jadwal->tanggal)
    ->setTimeFromTimeString($item->jadwal->waktu)
    ->timestamp;
                })
                ->first();

            $jadwalHariIni = $jadwalPosyanduBanner?->jadwal;
        }

        // Dropdown tetap mengikuti filter kalender.
        $kegiatanHariIni = $jadwalPosyanduHariIni
            ->pluck('kegiatan')
            ->filter()
            ->unique('id')
            ->values();

        $selectedKegiatanId = $request->filled('kegiatan')
            ? $request->integer('kegiatan')
            : null;

        if (
            ! $selectedKegiatanId ||
            ! $kegiatanHariIni->contains(
                fn ($kegiatan) => (int) $kegiatan->id === (int) $selectedKegiatanId
            )
        ) {
            $selectedKegiatanId = $kegiatanHariIni->first()?->id;
        }

        $jadwalPosyanduTerpilih = $selectedKegiatanId
            ? $jadwalPosyanduHariIni->first(
                fn ($item) => (int) $item->kegiatan?->id === (int) $selectedKegiatanId
            )
            : null;

        // Ambil pemeriksaan berdasarkan kegiatan terpilih.
        $pemeriksaanTerpilih = DB::table('pemeriksaan_posyandu')
            ->selectRaw('
                anak_id,
                kegiatan_posyandu_id,
                MAX(id) as pemeriksaan_id
            ')
            ->when(
                $selectedKegiatanId,
                fn ($q) => $q->where(
                    'kegiatan_posyandu_id',
                    $selectedKegiatanId
                ),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->groupBy('anak_id', 'kegiatan_posyandu_id');

        $query = DB::table('anak as a')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
            ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
            ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
            ->when(
                ! $kelurahanDesaId,
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->leftJoinSub(
                $pemeriksaanTerpilih,
                'today_pp',
                function ($join) use ($selectedKegiatanId) {
                    $join->on('today_pp.anak_id', '=', 'a.id')
                        ->where(
                            'today_pp.kegiatan_posyandu_id',
                            '=',
                            $selectedKegiatanId ?? 0
                        );
                }
            )
            ->leftJoin(
                'pemeriksaan_posyandu as pp',
                'pp.id',
                '=',
                'today_pp.pemeriksaan_id'
            )
            ->select([
                'a.id as anak_id',
                'a.nama_anak',
                'a.nik_anak',
                'a.tgl_lahir',
                'a.jenis_kelamin',
                'pp.id as pemeriksaan_id',
                'pp.kegiatan_posyandu_id',
                'pp.kader_id',
                'pp.bidan_id',
                'pp.tgl_pemeriksaan',
                'pp.berat_badan',
                'pp.tinggi_badan',
                'pp.status_stunting',
                'pp.tingkat_risiko',
                'pp.jadwal_vitamin',
            ]);

        // Pencarian nama anak atau NIK.
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = '%' . trim($request->input('search')) . '%';

            $q->where(function ($sub) use ($search) {
                $sub->where('a.nama_anak', 'like', $search)
                    ->orWhere('a.nik_anak', 'like', $search);
            });
        });

        // Filter status.
        $query->when($request->filled('status'), function ($q) use ($request) {
            $status = $request->input('status');

            if ($status === 'belum_diperiksa') {
                $q->whereNull('pp.id');
            } elseif ($status === 'waspada') {
                $q->where('pp.status_stunting', 'normal')
                    ->where('pp.tingkat_risiko', 'sedang');
            } elseif ($status === 'normal') {
                $q->where('pp.status_stunting', 'normal')
                    ->where('pp.tingkat_risiko', 'rendah');
            } else {
                $q->where('pp.status_stunting', $status);
            }
        });

        $anakList = $query
            ->orderByDesc('a.created_at')
            ->orderByDesc('a.id')
            ->paginate(10)
            ->withQueryString();

        // Jumlah seluruh anak dalam kelurahan/desa tugas.
        $jumlahAnak = DB::table('anak as a')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
            ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
            ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
            ->when(
                ! $kelurahanDesaId,
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->count();

        // Jumlah anak yang diperiksa pada kegiatan terpilih.
        $jumlahSudahDiperiksa = 0;

        if ($selectedKegiatanId) {
            $jumlahSudahDiperiksa = DB::table('pemeriksaan_posyandu')
                ->where('kegiatan_posyandu_id', $selectedKegiatanId)
                ->distinct()
                ->count('anak_id');
        }

        $jumlahBelumDiperiksa = max(
            0,
            $jumlahAnak - $jumlahSudahDiperiksa
        );

        return view('kader.data-posyandu.index', [
            'anakList' => $anakList,
            'jumlahAnak' => $jumlahAnak,
            'jumlahSudahDiperiksa' => $jumlahSudahDiperiksa,
            'jumlahBelumDiperiksa' => $jumlahBelumDiperiksa,
            'jadwalHariIni' => $jadwalHariIni,
            'kegiatanHariIni' => $kegiatanHariIni,
            'selectedKegiatanId' => $selectedKegiatanId,
            'base' => $base,
            'jadwalPosyanduTerpilih' => $jadwalPosyanduTerpilih,
            'jadwalPosyanduBanner' => $jadwalPosyanduBanner,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN - ALUR LAMA DIPERTAHANKAN
    |--------------------------------------------------------------------------
    */

    $periode = $this->periode($request->input('periode'));

    $queryDasar = KegiatanPosyandu::query()
        ->with('wilayah')
        ->when(
            $wilayahId,
            fn ($q) => $q->where('id_wilayah', $wilayahId)
        )
        ->when(
            ! $wilayahId,
            fn ($q) => $q->whereRaw('1 = 0')
        )
        ->when(
            $periode,
            fn ($q, $p) => $q
                ->whereYear('tanggal', $p[0])
                ->whereMonth('tanggal', $p[1])
        );

    $periodes = $this->daftarPeriode($wilayahId);

    $jumlahAnak = DB::table('anak as a')
        ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
        ->where('i.wilayah_kerja_id', $wilayahId)
        ->count();

    $jumlahKegiatan = (clone $queryDasar)->count();

    $idsKegiatan = (clone $queryDasar)->pluck('id');

    $jumlahAnakDiperiksa = $this->jumlahAnakDiperiksa($idsKegiatan);

    $posyanduAktif = (clone $queryDasar)
        ->whereNotNull('lokasi')
        ->where('lokasi', '<>', '')
        ->distinct()
        ->count('lokasi');

    $kegiatans = (clone $queryDasar)
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = '%' . $request->input('search') . '%';

            $q->where(function ($sub) use ($search) {
                $sub->where('jenis_kegiatan', 'like', $search)
                    ->orWhere('lokasi', 'like', $search);
            });
        })
        ->orderByDesc('tanggal')
        ->orderByDesc('waktu')
        ->paginate(10)
        ->withQueryString();

    return view('admin.data-posyandu.index', [
        'kegiatans' => $kegiatans,
        'periodes' => $periodes,
        'jumlahAnak' => $jumlahAnak,
        'jumlahKegiatan' => $jumlahKegiatan,
        'jumlahAnakDiperiksa' => $jumlahAnakDiperiksa,
        'posyanduAktif' => $posyanduAktif,
        'base' => $base,
    ]);
}
    /**
     * Detail kegiatan Posyandu.
     * Alur Admin dan halaman detail kegiatan lama tetap dipertahankan.
     */
    public function show(
        Request $request,
        KegiatanPosyandu $kegiatan
    ): View {
        $wilayahId = $this->wilayahId($request);
        $base = $this->base($request);

        $this->pastikanKegiatanDalamWilayah($request, $kegiatan);

        if ($base === 'kader') {
            abort_unless($this->kegiatanMasihAktif($kegiatan), 403);
        }

        $kegiatan->load('wilayah');

        $tersedia = $this->tabelPemeriksaanAda();

        $query = DB::table('anak as a')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id');

        if ($base === 'kader') {
            $kader = $request->user()
                ->loadMissing('kader.wilayahKerja')
                ->kader;

            $kelurahanDesaId = $kader?->wilayahKerja?->kelurahan_desa_id;

            $query->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                ->where('wk.kelurahan_desa_id', $kelurahanDesaId);
        } else {
            $query->where('i.wilayah_kerja_id', $wilayahId);
        }

        if ($tersedia) {
            $query->leftJoin('pemeriksaan_posyandu as pp', function ($join) use ($kegiatan) {
                $join->on('pp.anak_id', '=', 'a.id')
                    ->where('pp.kegiatan_posyandu_id', '=', $kegiatan->id);
            });

            $pemeriksaan = $query
                ->select([
                    'a.id as anak_id',
                    'a.nama_anak',
                    'a.nik_anak',
                    'a.tgl_lahir',
                    'a.jenis_kelamin',
                    'pp.id as pemeriksaan_id',
                    'pp.tgl_pemeriksaan',
                    'pp.berat_badan',
                    'pp.tinggi_badan',
                    'pp.lingkar_kepala',
                    'pp.lila',
                    'pp.umur_bulan',
                    'pp.z_score_tbu',
                    'pp.median_tbu',
                    'pp.sd_minus_1_tbu',
                    'pp.sd_plus_1_tbu',
                    'pp.status_stunting',
                    'pp.tingkat_risiko',
                    'pp.jadwal_vitamin',
                    'pp.catatan',
                    'pp.kader_id',
                    'pp.bidan_id',
                    'pp.pencatat_user_id',
                    'pp.pengubah_user_id',
                ])
                ->orderBy('a.nama_anak')
                ->get();
        } else {
            $pemeriksaan = $query
                ->select([
                    'a.id as anak_id',
                    'a.nama_anak',
                    'a.nik_anak',
                    'a.tgl_lahir',
                    'a.jenis_kelamin',
                ])
                ->orderBy('a.nama_anak')
                ->get();
        }

        return view('admin.data-posyandu.show', [
            'kegiatan' => $kegiatan,
            'pemeriksaan' => $pemeriksaan,
            'tersedia' => $tersedia,
            'base' => $base,
        ]);
    }

    /**
     * Form input pemeriksaan anak.
     * Tidak membutuhkan kegiatan Posyandu.
     */

/**
 * Form input pemeriksaan anak.
 * Wajib memiliki jadwal Posyandu pada hari pemeriksaan.
 */
public function createPemeriksaan(
    Request $request,
    KegiatanPosyandu $kegiatan,
    Anak $anak
): View {
    $base = $this->base($request);

    abort_unless($base === 'kader', 403);

    $this->pastikanAnakDalamWilayah($request, $anak);
    $this->pastikanKegiatanDalamWilayah($request, $kegiatan);

    $jadwalTersedia = $this->kegiatanTerjadwalUntukAnak(
        $anak,
        $kegiatan,
        today()->toDateString()
    );

    abort_unless(
        $jadwalTersedia,
        403,
        'Kegiatan Posyandu ini tidak memiliki jadwal untuk anak pada hari ini.'
    );

    $sudahAda = PemeriksaanPosyandu::query()
        ->where('anak_id', $anak->id)
        ->where('kegiatan_posyandu_id', $kegiatan->id)
        ->exists();

    abort_if(
        $sudahAda,
        409,
        'Anak sudah diperiksa pada kegiatan Posyandu ini. Silakan gunakan Edit.'
    );

    return view('kader.data-posyandu.create-pemeriksaan', [
        'kegiatan' => $kegiatan,
        'anak' => $anak,
        'base' => $base,
    ]);
}


    /**
     * Menyimpan pemeriksaan baru.
     */
  
/**
 * Menyimpan pemeriksaan baru.
 * Jadwal Posyandu wajib tersedia.
 */
public function storePemeriksaan(
    Request $request,
    KegiatanPosyandu $kegiatan,
    Anak $anak
) {
    $base = $this->base($request);

    abort_unless($base === 'kader', 403);

    $this->pastikanAnakDalamWilayah($request, $anak);
    $this->pastikanKegiatanDalamWilayah($request, $kegiatan);

    $data = $request->validate([
        'tgl_pemeriksaan' => ['required', 'date'],
        'berat_badan' => ['required', 'numeric', 'min:0.1', 'max:100'],
        'tinggi_badan' => ['required', 'numeric', 'min:1', 'max:200'],
        'lingkar_kepala' => ['nullable', 'numeric', 'min:1', 'max:100'],
        'lila' => ['nullable', 'numeric', 'min:1', 'max:100'],
        'catatan' => ['nullable', 'string', 'max:5000'],
    ]);

    abort_unless(
        Carbon::parse($data['tgl_pemeriksaan'])->isToday(),
        422,
        'Pemeriksaan baru hanya dapat dicatat untuk tanggal hari ini.'
    );

    if (! $anak->tgl_lahir) {
        throw ValidationException::withMessages([
            'tgl_pemeriksaan' => 'Tanggal lahir anak belum tersedia.',
        ]);
    }

    if (
        Carbon::parse($data['tgl_pemeriksaan'])
            ->lt(Carbon::parse($anak->tgl_lahir))
    ) {
        throw ValidationException::withMessages([
            'tgl_pemeriksaan' => 'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.',
        ]);
    }

    $jadwalTersedia = $this->kegiatanTerjadwalUntukAnak(
        $anak,
        $kegiatan,
        $data['tgl_pemeriksaan']
    );

    if (! $jadwalTersedia) {
        throw ValidationException::withMessages([
            'tgl_pemeriksaan' => 'Tidak ada jadwal untuk kegiatan Posyandu ini pada tanggal pemeriksaan.',
        ]);
    }

    $user = $request->user()->loadMissing('kader');

    if (! $user->kader) {
        abort(403, 'Profil Kader tidak ditemukan.');
    }

    $hasil = $this->hitungStunting($anak, $data);

    $pemeriksaan = DB::transaction(function () use (
        $data,
        $hasil,
        $anak,
        $kegiatan,
        $user
    ) {
        $anakTerkunci = Anak::query()
            ->lockForUpdate()
            ->findOrFail($anak->id);

        $sudahAda = PemeriksaanPosyandu::query()
            ->where('anak_id', $anakTerkunci->id)
            ->where('kegiatan_posyandu_id', $kegiatan->id)
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Anak sudah memiliki pemeriksaan pada kegiatan Posyandu ini.',
            ]);
        }

        return PemeriksaanPosyandu::create([
            'anak_id' => $anakTerkunci->id,
            'kegiatan_posyandu_id' => $kegiatan->id,

            'kader_id' => $user->kader->id,
            'bidan_id' => null,

            'tgl_pemeriksaan' => $data['tgl_pemeriksaan'],
            'berat_badan' => $data['berat_badan'],
            'tinggi_badan' => $data['tinggi_badan'],
            'lingkar_kepala' => $data['lingkar_kepala'] ?? null,
            'lila' => $data['lila'] ?? null,
            'catatan' => $data['catatan'] ?? null,

            'umur_bulan' => $hasil['umur_bulan'],
            'z_score_tbu' => $hasil['z_score_tbu'],
            'median_tbu' => $hasil['median_tbu'],
            'sd_minus_1_tbu' => $hasil['sd_minus_1_tbu'],
            'sd_plus_1_tbu' => $hasil['sd_plus_1_tbu'],
            'status_stunting' => $hasil['status_stunting'],
            'tingkat_risiko' => $hasil['tingkat_risiko'],

            'pencatat_user_id' => $user->id,
            'pengubah_user_id' => null,
        ]);
    });

    if ($hasil['tingkat_risiko'] === 'tinggi') {
        app(NotifikasiRisikoService::class)
            ->kirimRisikoAnak($anak, $hasil, $pemeriksaan->id);
    }

    return redirect()
        ->route('kader.data-posyandu.index', ['kegiatan' => $kegiatan->id])
        ->with('success', 'Pemeriksaan anak berhasil disimpan.');
}


    /**
     * Form edit pemeriksaan hari ini untuk Kader.
     * Pemeriksaan lama tetap tersimpan dan tidak diedit melalui tombol ini.
     */
  public function editPemeriksaan(
    Request $request,
    KegiatanPosyandu $kegiatan,
    Anak $anak,
    PemeriksaanPosyandu $pemeriksaan
): View {
    $base = $this->base($request);

    abort_unless($base === 'kader', 403);

    $this->pastikanAnakDalamWilayah($request, $anak);
    $this->pastikanKegiatanDalamWilayah($request, $kegiatan);

    abort_unless(
        (int) $pemeriksaan->anak_id === (int) $anak->id
        && (int) $pemeriksaan->kegiatan_posyandu_id === (int) $kegiatan->id,
        404
    );

    abort_unless(
        Carbon::parse($pemeriksaan->tgl_pemeriksaan)->isToday(),
        403,
        'Pemeriksaan yang dapat diedit hanya pemeriksaan hari ini.'
    );

    $this->pastikanBolehMengubahPemeriksaan(
        $request,
        $pemeriksaan,
        $base
    );

    return view('kader.data-posyandu.edit-pemeriksaan', [
        'kegiatan' => $kegiatan,
        'anak' => $anak,
        'pemeriksaan' => $pemeriksaan,
        'base' => $base,
    ]);
}

    /**
     * Memperbarui pemeriksaan hari ini.
     */
  public function updatePemeriksaan(
    Request $request,
    KegiatanPosyandu $kegiatan,
    Anak $anak,
    PemeriksaanPosyandu $pemeriksaan
) {
    $base = $this->base($request);

    abort_unless($base === 'kader', 403);

    $this->pastikanAnakDalamWilayah($request, $anak);
    $this->pastikanKegiatanDalamWilayah($request, $kegiatan);

    abort_unless(
        (int) $pemeriksaan->anak_id === (int) $anak->id
        && (int) $pemeriksaan->kegiatan_posyandu_id === (int) $kegiatan->id,
        404
    );

    abort_unless(
        Carbon::parse($pemeriksaan->tgl_pemeriksaan)->isToday(),
        403,
        'Pemeriksaan yang dapat diedit hanya pemeriksaan hari ini.'
    );

    $this->pastikanBolehMengubahPemeriksaan(
        $request,
        $pemeriksaan,
        $base
    );

    $data = $request->validate([
        'tgl_pemeriksaan' => ['required', 'date'],
        'berat_badan' => ['required', 'numeric', 'min:0.1', 'max:100'],
        'tinggi_badan' => ['required', 'numeric', 'min:1', 'max:200'],
        'lingkar_kepala' => ['nullable', 'numeric', 'min:1', 'max:100'],
        'lila' => ['nullable', 'numeric', 'min:1', 'max:100'],
        'catatan' => ['nullable', 'string', 'max:5000'],
    ]);

    abort_unless(
        Carbon::parse($data['tgl_pemeriksaan'])->isToday(),
        422,
        'Tanggal pemeriksaan harus tetap hari ini.'
    );

    if (! $anak->tgl_lahir) {
        throw ValidationException::withMessages([
            'tgl_pemeriksaan' => 'Tanggal lahir anak belum tersedia.',
        ]);
    }

    if (
        Carbon::parse($data['tgl_pemeriksaan'])
            ->lt(Carbon::parse($anak->tgl_lahir))
    ) {
        throw ValidationException::withMessages([
            'tgl_pemeriksaan' => 'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.',
        ]);
    }

    $hasil = $this->hitungStunting($anak, $data);

    $user = $request->user()->loadMissing('kader');

    if (! $user->kader) {
        abort(403, 'Profil Kader tidak ditemukan.');
    }

    $risikoSebelumnya = $pemeriksaan->tingkat_risiko;

    DB::transaction(function () use (
        $pemeriksaan,
        $data,
        $hasil,
        $user
    ) {
        $pemeriksaan->update([
            'tgl_pemeriksaan' => $data['tgl_pemeriksaan'],
            'berat_badan' => $data['berat_badan'],
            'tinggi_badan' => $data['tinggi_badan'],
            'lingkar_kepala' => $data['lingkar_kepala'] ?? null,
            'lila' => $data['lila'] ?? null,
            'catatan' => $data['catatan'] ?? null,

            'umur_bulan' => $hasil['umur_bulan'],
            'z_score_tbu' => $hasil['z_score_tbu'],
            'median_tbu' => $hasil['median_tbu'],
            'sd_minus_1_tbu' => $hasil['sd_minus_1_tbu'],
            'sd_plus_1_tbu' => $hasil['sd_plus_1_tbu'],
            'status_stunting' => $hasil['status_stunting'],
            'tingkat_risiko' => $hasil['tingkat_risiko'],

            'pengubah_user_id' => $user->id,
        ]);
    });

    if ($risikoSebelumnya !== 'tinggi' && $hasil['tingkat_risiko'] === 'tinggi') {
        app(NotifikasiRisikoService::class)
            ->kirimRisikoAnak($anak, $hasil, $pemeriksaan->id);
    }

    return redirect()
        ->route('kader.data-posyandu.index', ['kegiatan' => $kegiatan->id])
        ->with('success', 'Pemeriksaan anak berhasil diperbarui.');
}

    /**
     * Rekap kegiatan Posyandu untuk Admin.
     */
    public function rekap(Request $request): View
    {
        $wilayahId = $this->wilayahId($request);

        $periode = $this->periode($request->input('periode'))
            ?? [now()->year, now()->month];

        $kegiatans = KegiatanPosyandu::query()
            ->with('wilayah')
            ->when(
                $wilayahId,
                fn ($q) => $q->where('id_wilayah', $wilayahId)
            )
            ->when(
                ! $wilayahId,
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->whereYear('tanggal', $periode[0])
            ->whereMonth('tanggal', $periode[1])
            ->when(
                $request->filled('id_wilayah'),
                fn ($q) => $q->where(
                    'id_wilayah',
                    $request->integer('id_wilayah')
                )
            )
            ->get();

        $jumlahAnak = $this->anakPerKegiatan($kegiatans->pluck('id'));

        $rekap = $kegiatans->groupBy('id_wilayah')
            ->map(fn ($grup) => [
                'wilayah' => $grup->first()->wilayah,
                'kegiatan' => $grup->count(),
                'anak' => $grup->sum(
                    fn ($k) => $jumlahAnak[$k->id] ?? 0
                ),
            ])
            ->sortBy(fn ($baris) => $baris['wilayah']?->nama_wilayah)
            ->values();

        return view('admin.data-posyandu.rekap', [
            'rekap' => $rekap,
            'ringkasan' => [
                'kegiatan' => $kegiatans->count(),
                'anak' => $rekap->sum('anak'),
                'wilayah' => $rekap->count(),
            ],
            'periodeValue' => sprintf(
                '%04d-%02d',
                $periode[0],
                $periode[1]
            ),
            'wilayahs' => WilayahKerja::query()
                ->when(
                    $wilayahId,
                    fn ($q) => $q->where('id', $wilayahId)
                )
                ->orderBy('nama_wilayah')
                ->get(),
            'base' => $this->base($request),
        ]);
    }

    /**
     * Memastikan kegiatan berada dalam cakupan wilayah pengguna.
     */
    private function pastikanKegiatanDalamWilayah(
        Request $request,
        KegiatanPosyandu $kegiatan
    ): void {
        $base = $this->base($request);

        if ($base === 'kader') {
            $kader = $request->user()
                ->loadMissing('kader.wilayahKerja')
                ->kader;

            $kelurahanDesaId = $kader?->wilayahKerja?->kelurahan_desa_id;

            $kegiatan->loadMissing('rw');

            $kelurahanKegiatanId = $kegiatan->rw?->kelurahan_desa_id;

            abort_unless(
                $kelurahanDesaId
                && $kelurahanKegiatanId
                && (int) $kelurahanDesaId === (int) $kelurahanKegiatanId,
                403,
                'Kegiatan berada di luar kelurahan/desa wilayah kerja Kader.'
            );

            return;
        }

        if ($base === 'bidan') {
            $bidan = $request->user()
                ->loadMissing('bidan.wilayahKerja')
                ->bidan;

            $kelurahanDesaId = $bidan?->wilayahKerja?->kelurahan_desa_id;

            $kegiatan->loadMissing('rw');

            $kelurahanKegiatanId = $kegiatan->rw?->kelurahan_desa_id;

            abort_unless(
                $kelurahanDesaId
                && $kelurahanKegiatanId
                && (int) $kelurahanDesaId === (int) $kelurahanKegiatanId,
                403,
                'Kegiatan berada di luar wilayah kerja.'
            );

            return;
        }

        $wilayahId = $this->wilayahId($request);

        abort_unless(
            $wilayahId
            && (int) $kegiatan->id_wilayah === (int) $wilayahId,
            403,
            'Kegiatan berada di luar wilayah kerja.'
        );
    }

    /**
     * Memastikan anak berasal dari wilayah yang boleh diakses pengguna.
     */
    private function pastikanAnakDalamWilayah(
        Request $request,
        Anak $anak
    ): void {
        $base = $this->base($request);
        $wilayahId = $this->wilayahId($request);

        $query = DB::table('anak as a')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
            ->where('a.id', $anak->id);

        if ($base === 'kader') {
            $kader = $request->user()
                ->loadMissing('kader.wilayahKerja')
                ->kader;

            $kelurahanDesaId = $kader?->wilayahKerja?->kelurahan_desa_id;

            $terdaftar = $kelurahanDesaId
                ? $query
                    ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                    ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
                    ->exists()
                : false;
        } elseif ($base === 'bidan') {
            $bidan = $request->user()
                ->loadMissing('bidan.wilayahKerja')
                ->bidan;

            $kelurahanDesaId = $bidan?->wilayahKerja?->kelurahan_desa_id;

            $terdaftar = $kelurahanDesaId
                ? $query
                    ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
                    ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
                    ->exists()
                : false;
        } else {
            $terdaftar = $wilayahId
                ? $query
                    ->where('i.wilayah_kerja_id', $wilayahId)
                    ->exists()
                : false;
        }

        abort_unless(
            $terdaftar,
            403,
            'Anak berada di luar wilayah kerja Anda.'
        );
    }

    /**
     * Memastikan pemeriksaan hanya dapat diubah oleh Bidan/Kader.
     */
    private function pastikanBolehMengubahPemeriksaan(
        Request $request,
        PemeriksaanPosyandu $pemeriksaan,
        string $base
    ): void {
        if (! in_array($base, ['kader', 'bidan'], true)) {
            abort(403);
        }

        // Modul 3 R3.10: Kader hanya mengedit data yang ia input sendiri.
        if ($base === 'kader') {
            abort_unless(
                (int) $pemeriksaan->kader_id === (int) $request->user()->kader?->id,
                403,
                'Data ini diinput oleh Kader lain.'
            );
        }
    }

   
/**
 * Mencari kegiatan Posyandu yang benar-benar sudah memiliki jadwal
 * pada tanggal pemeriksaan dan sesuai kelurahan/desa anak.
 */
private function cariKegiatanTerjadwalUntukAnak(
    Anak $anak,
    ?string $tanggal = null
): ?KegiatanPosyandu {
    $ibu = DB::table('ibu')
        ->where('id', $anak->ibu_id)
        ->first();

    if (! $ibu || ! $ibu->wilayah_kerja_id) {
        return null;
    }

    $wilayahKerja = WilayahKerja::find($ibu->wilayah_kerja_id);

    if (! $wilayahKerja?->kelurahan_desa_id) {
        return null;
    }

    $tanggal = $tanggal ?? today()->toDateString();

    $jadwalPosyandu = \App\Models\JadwalPosyandu::query()
        ->with(['jadwal', 'kegiatan'])
        ->whereHas('jadwal', function ($query) use ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
        })
        ->whereHas('kegiatan.rw', function ($query) use ($wilayahKerja) {
            $query->where(
                'kelurahan_desa_id',
                $wilayahKerja->kelurahan_desa_id
            );
        })
        ->orderBy('id_jadwal_posyandu')
        ->first();

    return $jadwalPosyandu?->kegiatan;
}

private function kegiatanTerjadwalUntukAnak(
    Anak $anak,
    KegiatanPosyandu $kegiatan,
    string $tanggal
): bool {
    $ibu = DB::table('ibu')
        ->where('id', $anak->ibu_id)
        ->first();

    if (! $ibu || ! $ibu->wilayah_kerja_id) {
        return false;
    }

    $wilayahKerja = WilayahKerja::find($ibu->wilayah_kerja_id);

    if (! $wilayahKerja?->kelurahan_desa_id) {
        return false;
    }

    return \App\Models\JadwalPosyandu::query()
        ->whereHas('jadwal', function ($query) use ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
        })
        ->whereHas('kegiatan', function ($query) use ($kegiatan) {
            $query->whereKey($kegiatan->id);
        })
        ->whereHas('kegiatan.rw', function ($query) use ($wilayahKerja) {
            $query->where(
                'kelurahan_desa_id',
                $wilayahKerja->kelurahan_desa_id
            );
        })
        ->exists();
}


    /**
     * Z-score TB/U ditambah aturan Modul 3: TB tidak bertambah = Sedang.
     */
    private function hitungStunting(Anak $anak, array $data): array
    {
        $hasil = (new StuntingCalculator())->hitung(
            $anak->jenis_kelamin,
            $anak->tgl_lahir,
            $data['tgl_pemeriksaan'],
            (float) $data['tinggi_badan']
        );

        $sebelumnya = PemeriksaanPosyandu::query()
            ->where('anak_id', $anak->id)
            ->whereDate('tgl_pemeriksaan', '<', $data['tgl_pemeriksaan'])
            ->orderByDesc('tgl_pemeriksaan')
            ->orderByDesc('id')
            ->first();

        if (
            $hasil['tingkat_risiko'] === 'rendah'
            && $sebelumnya
            && (float) $data['tinggi_badan'] <= (float) $sebelumnya->tinggi_badan
        ) {
            $hasil['tingkat_risiko'] = 'sedang';
        }

        return $hasil;
    }

    private function base(Request $request): string
    {
        return $request->route()?->getName()
            ? Str::before($request->route()->getName(), '.')
            : 'admin';
    }

    private function wilayahId(Request $request): ?int
    {
        $user = $request->user()->loadMissing([
            'admin',
            'bidan',
            'kader',
        ]);

        return $user->managedWilayahId()
            ?? $user->bidan?->wilayah_kerja_id
            ?? $user->kader?->wilayah_kerja_id;
    }

    /**
     * "2026-10" menjadi [2026, 10].
     *
     * @return array{0:int,1:int}|null
     */
    private function periode(?string $nilai): ?array
    {
        return preg_match(
            '/^(\d{4})-(0[1-9]|1[0-2])$/',
            (string) $nilai,
            $m
        )
            ? [(int) $m[1], (int) $m[2]]
            : null;
    }

    private function daftarPeriode(?int $wilayahId)
    {
        return KegiatanPosyandu::query()
            ->when(
                $wilayahId,
                fn ($q) => $q->where('id_wilayah', $wilayahId)
            )
            ->when(
                ! $wilayahId,
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->pluck('tanggal')
            ->map(
                fn ($tanggal) => Carbon::parse($tanggal)->format('Y-m')
            )
            ->unique()
            ->sortDesc()
            ->values();
    }

    private function kegiatanMasihAktif(KegiatanPosyandu $kegiatan): bool
    {
        if (! $kegiatan->tanggal || ! $kegiatan->waktu) {
            return false;
        }

        $tanggal = Carbon::parse($kegiatan->tanggal)->format('Y-m-d');
        $waktu = Carbon::parse($kegiatan->waktu)->format('H:i:s');

        $waktuMulai = Carbon::parse($tanggal . ' ' . $waktu);

        return $waktuMulai->between(
            now()->subHours(24),
            now()
        );
    }

    private function tabelPemeriksaanAda(): bool
    {
        return Schema::hasTable('pemeriksaan_posyandu')
            && Schema::hasColumn(
                'pemeriksaan_posyandu',
                'kegiatan_posyandu_id'
            )
            && Schema::hasColumn(
                'pemeriksaan_posyandu',
                'anak_id'
            );
    }

    private function jumlahAnakDiperiksa($ids): int
    {
        if (! $this->tabelPemeriksaanAda() || $ids->isEmpty()) {
            return 0;
        }

        return (int) DB::table('pemeriksaan_posyandu')
            ->whereIn('kegiatan_posyandu_id', $ids)
            ->distinct('anak_id')
            ->count('anak_id');
    }

    /**
     * @return array<int, int>
     */
    private function anakPerKegiatan($ids): array
    {
        if (! $this->tabelPemeriksaanAda() || $ids->isEmpty()) {
            return [];
        }

        return DB::table('pemeriksaan_posyandu')
            ->whereIn('kegiatan_posyandu_id', $ids)
            ->selectRaw('kegiatan_posyandu_id, count(*) as n')
            ->groupBy('kegiatan_posyandu_id')
            ->pluck('n', 'kegiatan_posyandu_id')
            ->all();
    }
}