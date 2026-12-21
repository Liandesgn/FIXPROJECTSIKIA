<?php

namespace App\Http\Controllers;

use App\Models\JadwalImunisasi;
use App\Models\JadwalVitamin;
use App\Enums\StatusKehamilanEnum;
use App\Http\Requests\Admin\UpdateIbuRequest;
use App\Models\Ibu;
use App\Models\KelurahanDesa;
use App\Models\PemeriksaanIbu;
use App\Models\Puskesmas;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use App\Models\WilayahKerja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DataIbuController extends Controller
{
    /**
     * Menampilkan daftar data Ibu sesuai hak akses pengguna.
     */
    
public function index(Request $request): View
{
    $user = $request->user();

    if ($user->isOrangTua()) {
        $ibu = Ibu::where('user_id', $user->id)->firstOrFail();

        return $this->show($request, $ibu);
    }

    $ibus = Ibu::query()
        ->visibleTo($user)
        ->with(['user', 'wilayahKerja'])
        ->when($request->filled('search'), function ($query) use ($request) {
            $search = '%' . $request->string('search') . '%';

            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', $search)
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', $search);
                    });
            });
        })
        ->when(
            ($user->hasRole('bidan') || $user->hasRole('kader'))
                && ($request->filled('rw_id') || $request->filled('wilayah_kerja_id')),
            function ($query) use ($request, $user) {
                $user->loadMissing(['bidan', 'kader']);

                $wilayahTugasId = $user->bidan?->wilayah_kerja_id
                    ?? $user->kader?->wilayah_kerja_id
                    ?? $user->wilayah_kerja_id;

                $kelurahanId = $wilayahTugasId
                    ? WilayahKerja::whereKey($wilayahTugasId)
                        ->value('kelurahan_desa_id')
                    : null;

                $rwId = null;

                if ($request->filled('rw_id')) {
                    $rwId = (int) $request->integer('rw_id');

                  $rw = $kelurahanId
                        ? Rw::whereKey($rwId)
                            ->where('kelurahan_desa_id', $kelurahanId)
                            ->first()
                        : null;

                    $valid = $rw
                        && (int) $rw->nomor_rw >= 1
                        && (int) $rw->nomor_rw <= 5;

                    if (! $valid) {
                        $rwId = null;
                    }
                } else {
                    $wilayah = $kelurahanId
                        ? WilayahKerja::where('kelurahan_desa_id', $kelurahanId)
                            ->whereKey($request->integer('wilayah_kerja_id'))
                            ->first()
                        : null;

                    $rwId = $wilayah?->rw_id;
                }

                return $rwId
                    ? $query->whereHas('rt', fn ($q) => $q->where('rw_id', $rwId))
                    : $query->whereRaw('1 = 0');
            }
        )
        ->when(
            ! ($user->hasRole('bidan') || $user->hasRole('kader'))
                && $request->filled('wilayah_kerja_id'),
            function ($query) use ($request, $user) {
                $wilayah = $this->wilayahFilterQuery($user)
                    ->whereKey($request->integer('wilayah_kerja_id'))
                    ->first();

                $wilayahIds = $wilayah
                    ? WilayahKerja::where(
                        'kelurahan_desa_id',
                        $wilayah->kelurahan_desa_id
                    )->whereIn(
                        'id',
                        $this->wilayahQuery($user)->pluck('id')
                    )->pluck('id')
                    : collect();

                $query->whereIn('wilayah_kerja_id', $wilayahIds);
            }
        )
        ->when(
            $request->filled('status_kehamilan'),
            fn ($query) => $query->where(
                'status_kehamilan',
                $request->string('status_kehamilan')
            )
        )
        ->latest()
        ->paginate(10)
        ->withQueryString();

    // Mengambil pemeriksaan ibu yang paling terbaru pada halaman saat ini.
    $pemeriksaanTerakhirIbu = PemeriksaanIbu::query()
        ->whereIn('ibu_id', $ibus->getCollection()->modelKeys())
        ->orderByDesc('tgl_pemeriksaan')
        ->orderByDesc('id')
        ->get()
        ->unique('ibu_id')
        ->keyBy('ibu_id');

    foreach ($ibus as $ibu) {
        $risiko = strtolower(trim(
            (string) $pemeriksaanTerakhirIbu->get($ibu->id)?->tingkat_risiko
        ));

        $statusPerhatian = match ($risiko) {
            'rendah', 'normal' => 'Tidak Perlu Perhatian',
            'sedang', 'tinggi' => 'Perlu Perhatian',
            default => 'Belum Ada Pemeriksaan',
        };

        $alasanPerhatian = match ($risiko) {
            'rendah', 'normal' => '-',
            'sedang' => 'Tekanan darah meningkat',
            'tinggi' => 'Indikasi preeklamsia',
            default => '-',
        };

        $ibu->setAttribute('status_perhatian', $statusPerhatian);
        $ibu->setAttribute('alasan_perhatian', $alasanPerhatian);
    }

    $jadwalImunisasi = JadwalImunisasi::query()
        ->orderBy('usia_min_bulan')
        ->get();

    $jadwalVitamin = JadwalVitamin::query()
        ->orderBy('usia_min_bulan')
        ->get();

    return view('data-ibu.index', [
        'ibus' => $ibus,
        'wilayahs' => $this->wilayahs($user),
        'statuses' => StatusKehamilanEnum::cases(),
        'base' => $this->base($request),
        'jadwalImunisasi' => $jadwalImunisasi,
        'jadwalVitamin' => $jadwalVitamin,
    ]);
}

    /**
     * Menampilkan detail Ibu.
     */
    public function show(Request $request, Ibu $ibu): View
    {
        $user = $request->user();

        if ($user->isOrangTua()) {
            abort_unless(
                (int) $ibu->user_id === (int) $user->id,
                403,
                'Akses ditolak.'
            );
        } else {
            abort_unless(
                Ibu::visibleTo($user)
                    ->whereKey($ibu->id)
                    ->exists(),
                403,
                'Akses ditolak.'
            );
        }

        $ibu->load([
            'user',
            'wilayahKerja',
            'rt.rw.kelurahanDesa.kecamatan',

            'anak.pemeriksaanPosyandu.kegiatan.rw',
            'anak.pemeriksaanPosyandu.kegiatan.rt',

            'anak.pemeriksaanPosyandu.kader.user',
            'anak.pemeriksaanPosyandu.bidan.user',
            'anak.pemeriksaanPosyandu.pencatat',

            'anak.pemeriksaanPosyandu.imunisasiAnak.jadwalImunisasi',
            'anak.pemeriksaanPosyandu.pemberianVitaminAnak.jadwalVitamin',
            'anak.imunisasiAnak.jadwalImunisasi',
            'anak.pemberianVitaminAnak.jadwalVitamin',
        ]);

        $riwayatPemeriksaanIbu = PemeriksaanIbu::query()
            ->where('ibu_id', $ibu->id)
            ->orderByDesc('tgl_pemeriksaan')
            ->get();

        return view('data-ibu.show', [
            'ibu' => $ibu,
            'base' => $this->base($request),
            'riwayatPemeriksaanIbu' => $riwayatPemeriksaanIbu,
            'pemeriksaanIbuTerakhir' => $riwayatPemeriksaanIbu->first(),
            'jadwalImunisasi' => JadwalImunisasi::orderBy('usia_min_bulan')->get(),
            'jadwalVitamin' => JadwalVitamin::orderBy('usia_min_bulan')->get(),
        ]);
    }



    /**
 * Menampilkan detail status risiko kehamilan.
 */
public function statusKehamilan(Request $request, Ibu $ibu): View
{
    $user = $request->user();

    if ($user->isOrangTua()) {
        abort_unless(
            (int) $ibu->user_id === (int) $user->id,
            403,
            'Akses ditolak.'
        );
    } else {
        abort_unless(
            Ibu::visibleTo($user)
                ->whereKey($ibu->id)
                ->exists(),
            403,
            'Akses ditolak.'
        );
    }

    abort_unless(
        $ibu->sedangHamil(),
        403,
        'Detail status risiko hanya tersedia untuk ibu yang sedang hamil.'
    );

    $ibu->load('user');

    $pemeriksaan = PemeriksaanIbu::where('ibu_id', $ibu->id)
        ->orderByDesc('tgl_pemeriksaan')
        ->orderByDesc('id')
        ->first();

    if (!$pemeriksaan) {
        return redirect()
            ->route($this->base($request) . '.data-ibu.show', $ibu->id)
            ->with('warning', 'Belum ada data pemeriksaan ibu hamil.');
    }

    return view('bidan.pemeriksaan-ibu.status', [
        'ibu' => $ibu,
        'pemeriksaan' => $pemeriksaan,
        'base' => $this->base($request),
    ]);
}

    /**
     * Menampilkan form edit data Ibu.
     */
    public function edit(Request $request, Ibu $ibu): View
    {
        $user = $request->user();

        abort_unless(
            Ibu::visibleTo($user)
                ->whereKey($ibu->id)
                ->exists(),
            403,
            'Akses ditolak.'
        );

        $ibu->load([
            'user',
            'wilayahKerja',
            'rt.rw.kelurahanDesa',
        ]);

        /*
         * Admin menggunakan Puskesmas miliknya.
         * SuperAdmin, Bidan, dan Kader mengikuti Puskesmas
         * dari wilayah kerja Ibu yang sedang diedit.
         */
        if ($user->isAdmin()) {
            $user->loadMissing('admin');
            $puskesmasId = $user->admin?->puskesmas_id;
        } else {
            $puskesmasId = $ibu->wilayahKerja?->puskesmas_id;
        }

        abort_unless(
            $puskesmasId,
            403,
            'Puskesmas untuk data Ibu tidak ditemukan.'
        );

        $puskesmas = Puskesmas::with('kecamatan')
            ->findOrFail($puskesmasId);

        $kelurahanQuery = KelurahanDesa::query()
            ->where('puskesmas_id', $puskesmasId);

        /*
         * Bidan dan Kader hanya boleh memilih Kelurahan/Desa
         * yang sesuai dengan wilayah tugasnya.
         */
        if (!$user->isAdmin() && !$user->isSuperAdmin()) {
            $wilayahTugas = $this->wilayahQuery($user)->first();

            $kelurahanQuery->where(
                'id',
                $wilayahTugas?->kelurahan_desa_id ?? 0
            );
        }

        $kelurahans = $kelurahanQuery
            ->orderBy('nama_kelurahan_desa')
            ->get();

        return view('data-ibu.edit', [
            'ibu' => $ibu,
            'puskesmas' => $puskesmas,
            'kecamatan' => $puskesmas->kecamatan,
            'kelurahans' => $kelurahans,
            'selectedKelurahanId' => old(
                'kelurahan_desa_id',
                $ibu->rt?->rw?->kelurahan_desa_id
            ),
            'selectedRwId' => old(
                'rw_id',
                $ibu->rt?->rw_id
            ),
            'selectedRtId' => old(
                'rt_id',
                $ibu->rt_id
            ),
            'statuses' => StatusKehamilanEnum::cases(),
        ]);
    }

    /**
     * Memperbarui data Ibu.
     */
    public function update(
        UpdateIbuRequest $request,
        Ibu $ibu
    ): RedirectResponse {
        $user = $request->user();

        abort_unless(
            Ibu::visibleTo($user)
                ->whereKey($ibu->id)
                ->exists(),
            403,
            'Akses ditolak.'
        );

        $data = $request->validated();

        /*
         * Ambil RT beserta RW dan Kelurahan/Desa.
         */
        $rt = Rt::with('rw.kelurahanDesa')
            ->find($data['rt_id']);

        $kelurahan = $rt?->rw?->kelurahanDesa;

        /*
         * Cari WilayahKerja berdasarkan Kelurahan/Desa,
         * sekaligus memastikan wilayah tersebut boleh dikelola
         * oleh pengguna yang sedang login.
         */
        $wilayah = $kelurahan
            ? $this->wilayahQuery($user)
                ->where('kelurahan_desa_id', $kelurahan->id)
                ->first()
            : null;

        abort_unless(
            $rt && $kelurahan && $wilayah,
            403,
            'Alamat yang dipilih bukan wilayah yang dapat dikelola.'
        );

        abort_unless(
            (int) $kelurahan->puskesmas_id === (int) $wilayah->puskesmas_id,
            403,
            'RT yang dipilih tidak sesuai dengan Puskesmas.'
        );

        $hamil = $data['status_kehamilan']
            === StatusKehamilanEnum::Hamil->value;

        $hpl = $hamil
            ? now()
                ->startOfDay()
                ->addDays((40 - (int) $data['usia_kehamilan']) * 7)
                ->toDateString()
            : null;

        DB::transaction(function () use (
            $ibu,
            $data,
            $wilayah,
            $rt,
            $hamil,
            $hpl
        ) {
            $ibu->user()->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            $ibu->update([
                'wilayah_kerja_id' => $wilayah->id,
                'rt_id' => $rt->id,
                'alamat_lengkap' => $data['alamat_lengkap'] ?? null,
                'nik' => $data['nik'],
                'tempat_lahir' => $data['tempat_lahir'],
                'tgl_lahir' => $ibu->tgl_lahir?->format('Y-m-d'),
                'status_kehamilan' => $data['status_kehamilan'],
                'usia_kehamilan' => $hamil
                    ? (int) $data['usia_kehamilan']
                    : null,
                'hpl' => $hpl,
            ]);
        });

        return redirect()
            ->route($this->base($request) . '.data-ibu.show', $ibu)
            ->with('success', 'Data ibu berhasil diperbarui.');
    }

    
/**
 * Mengambil wilayah kerja sesuai hak akses pengguna.
 */
private function wilayahQuery(User $user): Builder
{
    $query = WilayahKerja::query();

    // Super Admin dapat mengakses semua wilayah.
    if ($user->isSuperAdmin()) {
        return $query;
    }

    // Admin hanya dapat mengakses wilayah di Puskesmas miliknya.
    if ($user->isAdmin()) {
        return $query->where(
            'puskesmas_id',
            $user->managedPuskesmasId() ?? 0
        );
    }

    // Bidan hanya dapat mengakses wilayah tugasnya.
    if ($user->hasRole('bidan')) {
        $user->loadMissing('bidan');

        $wilayahId = $user->bidan?->wilayah_kerja_id
            ?? $user->wilayah_kerja_id;

        return $query->whereKey($wilayahId ?? 0);
    }

    // Kader menggunakan wilayah tugas yang terdaftar.
    if ($user->hasRole('kader')) {
        $user->loadMissing('kader');

        $wilayahId = $user->kader?->wilayah_kerja_id
            ?? $user->wilayah_kerja_id;

        return $query->whereKey($wilayahId ?? 0);
    }

    return $query->whereRaw('1 = 0');
}


/**
 * Mengambil wilayah yang boleh diakses pengguna.
 */
private function wilayahFilterQuery(User $user): Builder
{
    if (!$user->hasRole('kader')) {
        return $this->wilayahQuery($user);
    }

    $user->loadMissing('kader');

    $wilayahId = $user->kader?->wilayah_kerja_id
        ?? $user->wilayah_kerja_id;

    $kelurahanId = $wilayahId
        ? WilayahKerja::whereKey($wilayahId)->value('kelurahan_desa_id')
        : null;

    return $kelurahanId
        ? WilayahKerja::where('kelurahan_desa_id', $kelurahanId)
        : WilayahKerja::whereRaw('1 = 0');
}

/**
 * Mengambil daftar RW untuk filter.
 */

/**
 * Mengambil daftar Posyandu atau wilayah untuk filter.
 */
private function wilayahs(User $user)
{
    // Bidan dan Kader mendapatkan Posyandu RW 001 sampai RW 005
    // hanya dari Kelurahan/Desa tempat mereka bertugas.
    if ($user->hasRole('kader') || $user->hasRole('bidan')) {
        $user->loadMissing(['kader', 'bidan']);

        $wilayahId = $user->bidan?->wilayah_kerja_id
            ?? $user->kader?->wilayah_kerja_id
            ?? $user->wilayah_kerja_id;

        $kelurahanId = $wilayahId
            ? WilayahKerja::whereKey($wilayahId)
                ->value('kelurahan_desa_id')
            : null;

        return $kelurahanId
            ? Rw::where('kelurahan_desa_id', $kelurahanId)
                ->get()
                ->filter(function ($rw) {
                    return (int) $rw->nomor_rw >= 1
                        && (int) $rw->nomor_rw <= 5;
                })
                ->sortBy(fn ($rw) => (int) $rw->nomor_rw)
                ->values()
            : collect();
    }

    // Admin dan Super Admin tetap mendapatkan daftar Desa/Kelurahan unik.
    return $this->wilayahQuery($user)
        ->with('kelurahanDesa')
        ->whereNotNull('kelurahan_desa_id')
        ->orderBy('kelurahan_desa_id')
        ->get()
        ->unique('kelurahan_desa_id')
        ->values();
}



    /**
     * Mengambil awalan nama route berdasarkan role pengguna.
     */
    private function base(Request $request): string
    {
        return Str::before(
            $request->route()->getName(),
            '.'
        );
    }
}
