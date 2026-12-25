<?php

namespace App\Http\Controllers\Admin;

use App\Models\Rt;
use App\Models\KelurahanDesa;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Bidan;
use App\Models\Jadwal;
use App\Models\JadwalPemeriksaan;
use App\Models\JadwalPosyandu;
use App\Models\Kader;
use App\Models\KegiatanPosyandu;
use App\Models\Notifikasi;
use App\Models\Rw;
use App\Models\WilayahKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    /**
     * Mengambil data Admin yang sedang login.
     */
    private function adminLogin(): Admin
    {
        return Admin::where('user_id', auth()->id())
            ->firstOrFail();
    }

  /**
 * Data pilihan form yang dibatasi berdasarkan Puskesmas Admin.
 */
/**
 * Data pilihan form yang dibatasi berdasarkan Puskesmas Admin.
 */
private function dataForm(Admin $admin): array
{
    $puskesmasId = $admin->puskesmas_id;

    // Wilayah kerja yang sudah terdaftar pada Puskesmas Admin.
    $wilayahs = WilayahKerja::where('puskesmas_id', $puskesmasId)
        ->with('kelurahanDesa')
        ->get();

    // Satu pilihan wilayah kerja untuk setiap Kelurahan/Desa.
$wilayahPemeriksaan = $wilayahs
    ->filter(fn ($wilayah) => $wilayah->kelurahanDesa)
    ->unique('kelurahan_desa_id')
    ->sortBy(
        fn ($wilayah) => $wilayah->kelurahanDesa->nama_kelurahan_desa,
        SORT_NATURAL
    )
    ->values();

    // Hanya RW yang sudah terdaftar di wilayah_kerja.
    $rwTerdaftar = $wilayahs
        ->pluck('rw_id')
        ->filter()
        ->unique()
        ->values();

    $rws = Rw::whereIn('id', $rwTerdaftar)
        ->with('kelurahanDesa')
        ->orderBy('nomor_rw')
        ->get();

    // Kelurahan/Desa hanya dari wilayah kerja yang terdaftar.
  $kelurahanDesas = $wilayahs
    ->pluck('kelurahanDesa')
    ->filter()
    ->unique('id')
    ->sortBy('nama_kelurahan_desa', SORT_NATURAL)
    ->values();

    // Menghitung jumlah RT berdasarkan RW.
    $jumlahRtPerRw = Rt::select('rw_id')
        ->selectRaw('COUNT(*) as jumlah_rt')
        ->groupBy('rw_id')
        ->pluck('jumlah_rt', 'rw_id');

    // Bidan beserta wilayah kerja dan Kelurahan/Desa.
    $bidans = Bidan::whereHas('wilayahKerja', function ($query) use ($puskesmasId) {
        $query->where('puskesmas_id', $puskesmasId);
    })
        ->with(['user', 'wilayahKerja.kelurahanDesa'])
        ->get();

    // Kader beserta wilayah kerja dan Kelurahan/Desa.
    $kaders = Kader::whereHas('wilayahKerja', function ($query) use ($puskesmasId) {
        $query->where('puskesmas_id', $puskesmasId);
    })
        ->with(['user', 'wilayahKerja.kelurahanDesa'])
        ->get();

return compact(
    'kelurahanDesas',
    'rws',
    'bidans',
    'kaders',
    'wilayahs',
    'wilayahPemeriksaan',
    'jumlahRtPerRw'
);
}

  /**
 * Memastikan RW sudah terdaftar di wilayah kerja Puskesmas Admin.
 */
private function rwValid(int $rwId, Admin $admin): bool
{
    return WilayahKerja::where('puskesmas_id', $admin->puskesmas_id)
        ->where('rw_id', $rwId)
        ->exists();
}

    /**
     * Memastikan Bidan berada di wilayah kerja Puskesmas Admin.
     */
    private function bidanValid(int $bidanId, Admin $admin): bool
    {
        return Bidan::where('id', $bidanId)
            ->whereHas('wilayahKerja', function ($query) use ($admin) {
                $query->where('puskesmas_id', $admin->puskesmas_id);
            })
            ->exists();
    }

  /**
 * Memastikan semua Kader berasal dari kelurahan RW yang dipilih.
 */
private function kadersValid(array $kaderIds, Admin $admin, int $rwId): bool
{
    $kelurahanId = Rw::where('id', $rwId)
        ->whereHas('kelurahanDesa', function ($query) use ($admin) {
            $query->where('puskesmas_id', $admin->puskesmas_id);
        })
        ->value('kelurahan_desa_id');

    if (!$kelurahanId || count($kaderIds) !== count(array_unique($kaderIds))) {
        return false;
    }

    return Kader::whereIn('id', $kaderIds)
        ->whereHas('wilayahKerja', function ($query) use ($admin, $kelurahanId) {
            $query->where('puskesmas_id', $admin->puskesmas_id)
                ->where('kelurahan_desa_id', $kelurahanId);
        })
        ->count() === count($kaderIds);
}

    /**
     * Memastikan wilayah berada di Puskesmas Admin.
     */
    private function wilayahValid(int $wilayahId, Admin $admin): bool
    {
        return WilayahKerja::where('id', $wilayahId)
            ->where('puskesmas_id', $admin->puskesmas_id)
            ->exists();
    }

        /**
         * Cek apakah desa sudah memiliki jadwal pemeriksaan pada tanggal tersebut.
         */
        private function pemeriksaanSudahAda(
            int $wilayahId,
            string $tanggal,
            ?int $jadwalSaatIni = null
        ): bool {
            $wilayah = WilayahKerja::find($wilayahId);

            if (!$wilayah) {
                return false;
            }

            $query = DB::table('jadwal_pemeriksaan as jp')
                ->join('jadwal as j', 'j.id_jadwal', '=', 'jp.id_jadwal')
                ->join('wilayah_kerja as wk', 'wk.id', '=', 'jp.id_wilayah_kerja')
                ->where('j.tanggal', $tanggal)
                ->where('wk.kelurahan_desa_id', $wilayah->kelurahan_desa_id);

            if ($jadwalSaatIni) {
                $query->where('jp.id_jadwal', '!=', $jadwalSaatIni);
            }

            return $query->exists();
        }

        /**
         * Cek apakah RW sudah memiliki jadwal Posyandu pada tanggal tersebut.
         */
        private function posyanduSudahAda(
            int $rwId,
            string $tanggal,
            ?int $jadwalSaatIni = null
        ): bool {
            $query = DB::table('jadwal_posyandu as jp')
                ->join('jadwal as j', 'j.id_jadwal', '=', 'jp.id_jadwal')
                ->join('kegiatan_posyandu as kp', 'kp.id', '=', 'jp.id_kegiatan')
                ->where('j.tanggal', $tanggal)
                ->where('kp.rw_id', $rwId);

            if ($jadwalSaatIni) {
                $query->where('jp.id_jadwal', '!=', $jadwalSaatIni);
            }

            return $query->exists();
        }


    /**
     * Memastikan jadwal yang diakses milik Puskesmas Admin.
     */
    private function jadwalMilikAdmin(int $id, Admin $admin): Jadwal
    {
        $puskesmasId = $admin->puskesmas_id;

        $jadwal = Jadwal::where('id_jadwal', $id)
            ->where(function ($query) use ($puskesmasId) {
                $query->whereExists(function ($sub) use ($puskesmasId) {
                    $sub->selectRaw('1')
                        ->from('jadwal_posyandu as jp')
                        ->join('kegiatan_posyandu as kp', 'kp.id', '=', 'jp.id_kegiatan')
                        ->leftJoin('rw as r', 'r.id', '=', 'kp.rw_id')
                        ->leftJoin('kelurahan_desa as kd', 'kd.id', '=', 'r.kelurahan_desa_id')
                        ->leftJoin('wilayah_kerja as wk', 'wk.id', '=', 'kp.id_wilayah')
                        ->whereColumn('jp.id_jadwal', 'jadwal.id_jadwal')
                        ->where(function ($filter) use ($puskesmasId) {
                            $filter->where('kd.puskesmas_id', $puskesmasId)
                                ->orWhere('wk.puskesmas_id', $puskesmasId);
                        });
                })
                ->orWhereExists(function ($sub) use ($puskesmasId) {
                    $sub->selectRaw('1')
                        ->from('jadwal_pemeriksaan as jp')
                        ->join('wilayah_kerja as wk', 'wk.id', '=', 'jp.id_wilayah_kerja')
                        ->whereColumn('jp.id_jadwal', 'jadwal.id_jadwal')
                        ->where('wk.puskesmas_id', $puskesmasId);
                });
            })
            ->firstOrFail();

        return $jadwal;
    }

    /**
     * Daftar jadwal.
     */
    public function index()
    {
        $admin = $this->adminLogin();

        $puskesmasId = $admin->puskesmas_id;

        $jadwals = Jadwal::where(function ($query) use ($puskesmasId) {
            $query->whereExists(function ($sub) use ($puskesmasId) {
                $sub->selectRaw('1')
                    ->from('jadwal_posyandu as jp')
                    ->join('kegiatan_posyandu as kp', 'kp.id', '=', 'jp.id_kegiatan')
                    ->leftJoin('rw as r', 'r.id', '=', 'kp.rw_id')
                    ->leftJoin('kelurahan_desa as kd', 'kd.id', '=', 'r.kelurahan_desa_id')
                    ->leftJoin('wilayah_kerja as wk', 'wk.id', '=', 'kp.id_wilayah')
                    ->whereColumn('jp.id_jadwal', 'jadwal.id_jadwal')
                    ->where(function ($filter) use ($puskesmasId) {
                        $filter->where('kd.puskesmas_id', $puskesmasId)
                            ->orWhere('wk.puskesmas_id', $puskesmasId);
                    });
            })
            ->orWhereExists(function ($sub) use ($puskesmasId) {
                $sub->selectRaw('1')
                    ->from('jadwal_pemeriksaan as jp')
                    ->join('wilayah_kerja as wk', 'wk.id', '=', 'jp.id_wilayah_kerja')
                    ->whereColumn('jp.id_jadwal', 'jadwal.id_jadwal')
                    ->where('wk.puskesmas_id', $puskesmasId);
            });
        })
        ->whereBetween('tanggal', [
    today()->subDays(30)->toDateString(),
    today()->copy()->addDays(3)->toDateString(),
    ])
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu')
            ->get();

        foreach ($jadwals as $jadwal) {
            $posyandu = JadwalPosyandu::where('id_jadwal', $jadwal->id_jadwal)->first();

            if ($posyandu) {
                $kegiatan = KegiatanPosyandu::find($posyandu->id_kegiatan);

                $jadwal->setAttribute('tipe_jadwal', 'posyandu');
                $jadwal->setAttribute('kegiatan', $kegiatan);
                $jadwal->setAttribute(
                    'rw',
                    $kegiatan?->rw_id ? Rw::with('kelurahanDesa')->find($kegiatan->rw_id) : null
                );
                $jadwal->setAttribute('bidan', Bidan::with('user')->find($posyandu->id_bidan));
             $kaders = $posyandu->kaders()
    ->with('user')
    ->get();

$jadwal->setAttribute('kaders', $kaders);

// Kader pertama tetap disediakan untuk kompatibilitas dengan kode lama.
$jadwal->setAttribute(
    'kader',
    $kaders->first() ?? Kader::with('user')->find($posyandu->id_kader)
);
            } else {
                $pemeriksaan = JadwalPemeriksaan::where('id_jadwal', $jadwal->id_jadwal)->first();

                $jadwal->setAttribute('tipe_jadwal', 'pemeriksaan');
                $jadwal->setAttribute('pemeriksaan', $pemeriksaan);
                $jadwal->setAttribute(
                    'wilayah',
                    $pemeriksaan
                        ? WilayahKerja::with('kelurahanDesa')->find($pemeriksaan->id_wilayah_kerja)
                        : null
                );
                $jadwal->setAttribute(
                    'bidan',
                    $pemeriksaan ? Bidan::with('user')->find($pemeriksaan->id_bidan) : null
                );
            }
        }

        return view('admin.jadwal.index', compact('jadwals'));
    }

    /**
     * Form tambah jadwal.
     */
    public function create()
    {
        $admin = $this->adminLogin();

        return view('admin.jadwal.create', $this->dataForm($admin));
    }

   
/**
 * Simpan jadwal baru.
 */
public function store(Request $request)
{
    $admin = $this->adminLogin();

    $tipeJadwal = $request->input('tipe_jadwal');
    
    $data = $request->validate([
        'tipe_jadwal' => ['required', Rule::in(['posyandu', 'pemeriksaan'])],
        'jenis_kegiatan' => ['required', 'string', 'max:100'],
        'tanggal' => ['required', 'date', 'after_or_equal:today'],
        'waktu' => ['required'],
        'lokasi' => ['required', 'string', 'max:255'],

        'rw_id' => ['required_if:tipe_jadwal,posyandu', 'nullable', 'integer'],
        'id_bidan' => ['required', 'integer'],

        'id_kader' => ['required_if:tipe_jadwal,posyandu', 'array', 'min:1', 'max:5'],
        'id_kader.*' => ['required', 'integer', 'distinct', 'exists:kader,id'],

        'id_wilayah_kerja' => [
    Rule::requiredIf($tipeJadwal === 'pemeriksaan'),
    'nullable',
    'integer',
],
        'catatan' => ['nullable', 'string', 'max:255'],
    ]);

    if (!$this->bidanValid((int) $data['id_bidan'], $admin)) {
        return back()->withInput()->withErrors([
            'id_bidan' => 'Bidan tidak berada dalam wilayah Puskesmas Anda.',
        ]);
    }

    if ($data['tipe_jadwal'] === 'posyandu') {
        if (!$this->rwValid((int) $data['rw_id'], $admin)) {
            return back()->withInput()->withErrors([
                'rw_id' => 'RW tidak berada dalam wilayah Puskesmas Anda.',
            ]);
        }

        if (!$this->kadersValid(
            $data['id_kader'],
            $admin,
            (int) $data['rw_id']
        )) {
            return back()->withInput()->withErrors([
                'id_kader' => 'Kader harus berasal dari kelurahan yang sama dengan RW yang dipilih.',
            ]);
        }
    } else {
    if (!$this->wilayahValid((int) $data['id_wilayah_kerja'], $admin)) {
        return back()->withInput()->withErrors([
            'id_wilayah_kerja' => 'Wilayah tidak berada dalam Puskesmas Anda.',
        ]);
    }
}

// Cek jadwal ganda.
if ($data['tipe_jadwal'] === 'posyandu') {
    if ($this->posyanduSudahAda(
        (int) $data['rw_id'],
        $data['tanggal']
    )) {
        return back()->withInput()->withErrors([
            'rw_id' => 'RW tersebut sudah memiliki jadwal Posyandu pada tanggal yang dipilih.',
        ]);
    }
    } else {
        if ($this->pemeriksaanSudahAda(
            (int) $data['id_wilayah_kerja'],
            $data['tanggal']
        )) {
            return back()->withInput()->withErrors([
                'id_wilayah_kerja' => 'Desa tersebut sudah memiliki jadwal Pemeriksaan Ibu Hamil pada tanggal yang dipilih.',
            ]);
        }
    }

        DB::transaction(function () use ($data) {
            $jadwal = Jadwal::create([
                'jenis_kegiatan' => $data['jenis_kegiatan'],
                'tanggal' => $data['tanggal'],
                'waktu' => $data['waktu'],
                'lokasi' => $data['lokasi'],
            ]);

            if ($data['tipe_jadwal'] === 'posyandu') {
                $kegiatan = KegiatanPosyandu::create([
                    'id_wilayah' => null,
                    'rw_id' => $data['rw_id'],
                    'jenis_kegiatan' => $data['jenis_kegiatan'],
                    'tanggal' => $data['tanggal'],
                    'waktu' => $data['waktu'],
                    'lokasi' => $data['lokasi'],
                ]);

                $posyandu = JadwalPosyandu::create([
                    'id_jadwal' => $jadwal->id_jadwal,
                    'id_kegiatan' => $kegiatan->id,
                    'id_bidan' => $data['id_bidan'],

                    // Kolom lama tetap diisi Kader pertama.
                    'id_kader' => $data['id_kader'][0],
                ]);

                // Simpan seluruh Kader ke tabel pivot.
                $posyandu->kaders()->sync($data['id_kader']);
            } else {
                JadwalPemeriksaan::create([
                    'id_jadwal' => $jadwal->id_jadwal,
                    'id_wilayah_kerja' => $data['id_wilayah_kerja'],
                    'id_bidan' => $data['id_bidan'],
                    'catatan' => $data['catatan'] ?? null,
                ]);
            }
        });

    return redirect()
        ->route('admin.jadwal.index', [
            'tab' => $data['tipe_jadwal'],
        ])
        ->with('success', 'Jadwal berhasil ditambahkan.');
}

/**
 * Form edit jadwal.
 */
public function edit($id)
{
    $admin = $this->adminLogin();

    $jadwal = $this->jadwalMilikAdmin($id, $admin);

    if (now()->toDateString() > \Carbon\Carbon::parse($jadwal->tanggal)->toDateString()) {
        return redirect()->route('admin.jadwal.index')->with('warning', 'Jadwal yang sudah lewat tidak dapat diedit.');
    }

    $posyandu = JadwalPosyandu::where('id_jadwal', $jadwal->id_jadwal)->first();
    $pemeriksaan = JadwalPemeriksaan::where('id_jadwal', $jadwal->id_jadwal)->first();

    $kegiatan = $posyandu
        ? KegiatanPosyandu::find($posyandu->id_kegiatan)
        : null;

    // Ambil Kader dari tabel pivot.
    $idKaders = $posyandu
        ? $posyandu->kaders()->pluck('kader.id')->all()
        : [];

    // Jika jadwal lama belum memiliki data pivot, gunakan Kader lama.
    if ($posyandu && empty($idKaders) && $posyandu->id_kader) {
        $idKaders = [$posyandu->id_kader];
    }

    $detail = [
        'tipe_jadwal' => $posyandu ? 'posyandu' : 'pemeriksaan',
        'rw_id' => $kegiatan?->rw_id,
        'id_bidan' => $posyandu?->id_bidan ?? $pemeriksaan?->id_bidan,
        'id_kaders' => $idKaders,
        'id_wilayah_kerja' => $pemeriksaan?->id_wilayah_kerja,
        'catatan' => $pemeriksaan?->catatan,
    ];

    return view('admin.jadwal.edit', array_merge(
        compact('jadwal', 'detail'),
        $this->dataForm($admin)
    ));
}
   
/**
 * Perbarui jadwal.
 */
public function update(Request $request, $id)
{
    $admin = $this->adminLogin();

    $jadwal = $this->jadwalMilikAdmin($id, $admin);

    if (now()->toDateString() > \Carbon\Carbon::parse($jadwal->tanggal)->toDateString()) {
        return redirect()->route('admin.jadwal.index')->with('warning', 'Jadwal yang sudah lewat tidak dapat diedit.');
    }

    $posyandu = JadwalPosyandu::where('id_jadwal', $jadwal->id_jadwal)->first();
    $pemeriksaan = JadwalPemeriksaan::where('id_jadwal', $jadwal->id_jadwal)->first();

    // Tentukan jenis jadwal berdasarkan data relasinya.
    $tipeJadwal = $posyandu ? 'posyandu' : 'pemeriksaan';

    $data = $request->validate([
        'jenis_kegiatan' => ['required', 'string', 'max:100'],
        'tanggal' => ['required', 'date', 'after_or_equal:today'],
        'waktu' => ['required'],
        'lokasi' => ['required', 'string', 'max:255'],

        'rw_id' => [
    Rule::requiredIf($tipeJadwal === 'posyandu'),
    'nullable',
    'integer',
],
        'id_bidan' => ['required', 'integer'],

        'id_kader' => [
            Rule::requiredIf($tipeJadwal === 'posyandu'),
            'array',
            'min:1',
            'max:5',
        ],
        'id_kader.*' => ['required', 'integer', 'distinct', 'exists:kader,id'],

        'id_wilayah_kerja' => ['required_if:tipe_jadwal,pemeriksaan', 'nullable', 'integer'],
        'catatan' => ['nullable', 'string', 'max:255'],
    ]);

    if (!$this->bidanValid((int) $data['id_bidan'], $admin)) {
        return back()->withInput()->withErrors([
            'id_bidan' => 'Bidan tidak berada dalam wilayah Puskesmas Anda.',
        ]);
    }

    if ($tipeJadwal === 'posyandu') {
        if (!$this->rwValid((int) $data['rw_id'], $admin)) {
            return back()->withInput()->withErrors([
                'rw_id' => 'RW tidak berada dalam wilayah Puskesmas Anda.',
            ]);
        }

        if (!$this->kadersValid(
            $data['id_kader'],
            $admin,
            (int) $data['rw_id']
        )) {
            return back()->withInput()->withErrors([
                'id_kader' => 'Kader harus berasal dari kelurahan yang sama dengan RW yang dipilih.',
            ]);
        }
    } else {
        if (!$this->wilayahValid((int) $data['id_wilayah_kerja'], $admin)) {
            return back()->withInput()->withErrors([
                'id_wilayah_kerja' => 'Wilayah tidak berada dalam Puskesmas Anda.',
            ]);
        }
    }

        // Cek jadwal ganda saat edit.
    // Jadwal yang sedang diedit tidak dihitung sebagai duplikat.
    if ($tipeJadwal === 'posyandu') {
        if ($this->posyanduSudahAda(
            (int) $data['rw_id'],
            $data['tanggal'],
            (int) $jadwal->id_jadwal
        )) {
            return back()->withInput()->withErrors([
                'rw_id' => 'RW tersebut sudah memiliki jadwal Posyandu pada tanggal yang dipilih.',
            ]);
        }
    } else {
        if ($this->pemeriksaanSudahAda(
            (int) $data['id_wilayah_kerja'],
            $data['tanggal'],
            (int) $jadwal->id_jadwal
        )) {
            return back()->withInput()->withErrors([
                'id_wilayah_kerja' => 'Desa tersebut sudah memiliki jadwal Pemeriksaan Ibu Hamil pada tanggal yang dipilih.',
            ]);
        }
    }
    DB::transaction(function () use ($data, $jadwal, $posyandu, $pemeriksaan) {
        $jadwal->update([
            'jenis_kegiatan' => $data['jenis_kegiatan'],
            'tanggal' => $data['tanggal'],
            'waktu' => $data['waktu'],
            'lokasi' => $data['lokasi'],
        ]);

        if ($posyandu) {
            $kegiatan = KegiatanPosyandu::findOrFail($posyandu->id_kegiatan);

            $kegiatan->update([
                'id_wilayah' => null,
                'rw_id' => $data['rw_id'],
                'jenis_kegiatan' => $data['jenis_kegiatan'],
                'tanggal' => $data['tanggal'],
                'waktu' => $data['waktu'],
                'lokasi' => $data['lokasi'],
            ]);

            $posyandu->update([
                'id_bidan' => $data['id_bidan'],

                // Kolom lama tetap mengikuti Kader pertama.
                'id_kader' => $data['id_kader'][0],
            ]);

            // Perbarui semua penugasan Kader di tabel pivot.
            $posyandu->kaders()->sync($data['id_kader']);
        } elseif ($pemeriksaan) {
            $pemeriksaan->update([
                'id_wilayah_kerja' => $data['id_wilayah_kerja'],
                'id_bidan' => $data['id_bidan'],
                'catatan' => $data['catatan'] ?? null,
            ]);
        }
    });

    return redirect()
        ->route('admin.jadwal.index', [
            'tab' => $tipeJadwal,
        ])
        ->with('success', 'Jadwal berhasil diperbarui.');
}

    /**
     * Hapus jadwal.
     */
    public function destroy($id)
    {
        $admin = $this->adminLogin();

        $jadwal = $this->jadwalMilikAdmin($id, $admin);

        if (now()->toDateString() > \Carbon\Carbon::parse($jadwal->tanggal)->toDateString()) {
            return redirect()->route('admin.jadwal.index')->with('warning', 'Jadwal yang sudah lewat tidak dapat dihapus.');
        }

        $posyandu = JadwalPosyandu::where('id_jadwal', $jadwal->id_jadwal)->first();

        if ($posyandu) {
            $kegiatan = KegiatanPosyandu::find($posyandu->id_kegiatan);

            if ($kegiatan && DB::table('pemeriksaan_posyandu')
                ->where('kegiatan_posyandu_id', $kegiatan->id)
                ->exists()) {
                return redirect()
                    ->route('admin.jadwal.index')
                    ->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki data pemeriksaan Posyandu.');
            }
        }

        // Jadwal pemeriksaan ibu yang sudah punya data tidak boleh dihapus.
        $sudahDiperiksa = DB::table('pemeriksaan_ibu')
            ->whereIn(
                'id_jadwal_pemeriksaan',
                JadwalPemeriksaan::where('id_jadwal', $jadwal->id_jadwal)
                    ->pluck('id_jadwal_pemeriksaan')
            )
            ->exists();

        if ($sudahDiperiksa) {
            return redirect()
                ->route('admin.jadwal.index')
                ->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki data pemeriksaan ibu hamil.');
        }

        DB::transaction(function () use ($jadwal, $posyandu) {
            Notifikasi::where('id_jadwal', $jadwal->id_jadwal)->delete();

            if ($posyandu) {
                $kegiatan = KegiatanPosyandu::find($posyandu->id_kegiatan);

                $posyandu->delete();

                if ($kegiatan) {
                    $kegiatan->delete();
                }
            } else {
                JadwalPemeriksaan::where('id_jadwal', $jadwal->id_jadwal)->delete();
            }

            $jadwal->delete();
        });

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Jadwal berhasil dihapus.');
    }
}