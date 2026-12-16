<?php

namespace App\Http\Controllers\Bidan;

use App\Models\PemberianVitaminAnak;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\ImunisasiAnak;
use App\Models\JadwalImunisasi;
use App\Models\JadwalVitamin;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanPosyandu;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemeriksaanAnakController extends Controller
{
    /**
     * Bidan tidak membuat data pengukuran. Jika Kader sudah input,
     * Bidan diarahkan untuk melengkapi vaksin dan vitamin.
     */
    public function create(
        Request $request,
        KegiatanPosyandu $kegiatan,
        Anak $anak
    ): RedirectResponse {
        return $this->arahkanBidan($kegiatan, $anak);
    }

    public function store(
        Request $request,
        KegiatanPosyandu $kegiatan,
        Anak $anak
    ): RedirectResponse {
        return $this->arahkanBidan($kegiatan, $anak);
    }

    private function arahkanBidan(
        KegiatanPosyandu $kegiatan,
        Anak $anak
    ): RedirectResponse {
        // Wilayah dan kepemilikan data diperiksa lagi di edit().
        $pemeriksaan = PemeriksaanPosyandu::query()
            ->where('anak_id', $anak->id)
            ->where('kegiatan_posyandu_id', $kegiatan->id)
            ->first();

        if (! $pemeriksaan) {
            return redirect()
                ->route('bidan.data-posyandu.index', ['kegiatan' => $kegiatan->id])
                ->with('warning', 'Menunggu Kader menginput pengukuran anak ini.');
        }

        return redirect()->route('bidan.data-posyandu.pemeriksaan.edit', [
            $kegiatan->id,
            $anak->id,
            $pemeriksaan->id,
        ]);
    }

    /**
     * Form edit pemeriksaan hari ini.
     */
   public function edit(
    Request $request,
    KegiatanPosyandu $kegiatan,
    Anak $anak,
    PemeriksaanPosyandu $pemeriksaan
): View {
    $user = $request->user()->loadMissing('bidan');

    $wilayahId = $user->bidan?->wilayah_kerja_id;

    $kelurahanDesaId = $wilayahId
        ? DB::table('wilayah_kerja')
            ->where('id', $wilayahId)
            ->value('kelurahan_desa_id')
        : null;

    abort_unless($kelurahanDesaId, 403, 'Wilayah kerja Bidan belum tersedia.');

    $this->pastikanAnakDalamWilayah($anak, (int) $kelurahanDesaId);

    abort_unless((int) $pemeriksaan->anak_id === (int) $anak->id, 404);

    abort_unless(
        Carbon::parse($pemeriksaan->tgl_pemeriksaan)->isToday(),
        403,
        'Pemeriksaan yang dapat diedit hanya pemeriksaan hari ini.'
    );

    abort_unless(
        (int) $pemeriksaan->kegiatan_posyandu_id === (int) $kegiatan->id,
        404,
        'Pemeriksaan bukan milik kegiatan Posyandu ini.'
    );

    $anak->loadMissing('ibu');

   $pemeriksaan->load([
    'imunisasiAnak.jadwalImunisasi',
    'jadwalVitamin',
]);

$kegiatan->load('rw');

    abort_unless($anak->tgl_lahir, 422, 'Tanggal lahir anak belum tersedia.');

    $tanggalPemeriksaan = Carbon::parse($pemeriksaan->tgl_pemeriksaan);
    $tanggalLahir = Carbon::parse($anak->tgl_lahir);

    abort_if(
        $tanggalPemeriksaan->lt($tanggalLahir),
        422,
        'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.'
    );

    $umurBulan = (int) $tanggalLahir->diffInMonths($tanggalPemeriksaan);

    // Ambil semua riwayat imunisasi anak.
    $riwayatImunisasi = ImunisasiAnak::query()
        ->with('pemeriksaan')
        ->whereHas('pemeriksaan', function ($query) use ($anak) {
            $query->where('anak_id', $anak->id);
        })
        ->get()
        ->groupBy('id_jadwal_imunisasi');

    $jadwalImunisasi = $this->jadwalImunisasiTersedia(
        $anak,
        $umurBulan,
        $pemeriksaan,
        $riwayatImunisasi,
        $tanggalLahir,
        $tanggalPemeriksaan
    );

    // Periode vitamin mengikuti bulan pemeriksaan.
    $bulan = $tanggalPemeriksaan->month;
    $tahun = $tanggalPemeriksaan->year;

    $periodeVitamin = in_array($bulan, [2, 8], true)
        ? sprintf('%04d-%02d', $tahun, $bulan)
        : null;

    $jadwalVitamin = $this->jadwalVitaminTersedia(
        $anak,
        $umurBulan,
        $periodeVitamin
    );

    return view('bidan.pemeriksaan-anak.edit', [
        'kegiatan' => $kegiatan,
        'anak' => $anak,
        'pemeriksaan' => $pemeriksaan,
        'umurBulan' => $umurBulan,
        'jadwalImunisasi' => $jadwalImunisasi,
        'jadwalVitamin' => $jadwalVitamin,
        'vaksinTerpilih' => [],
        'vitaminTerpilih' => null,
    ]);
}

    /**
     * Memperbarui pemeriksaan, imunisasi, dan vitamin.
     */
  public function update(
    Request $request,
    KegiatanPosyandu $kegiatan,
    Anak $anak,
    PemeriksaanPosyandu $pemeriksaan
): RedirectResponse {
    $user = $request->user()->loadMissing('bidan');

    $wilayahId = $user->bidan?->wilayah_kerja_id;

    $kelurahanDesaId = $wilayahId
        ? DB::table('wilayah_kerja')
            ->where('id', $wilayahId)
            ->value('kelurahan_desa_id')
        : null;

    abort_unless($kelurahanDesaId, 403, 'Wilayah kerja Bidan belum tersedia.');

    $this->pastikanAnakDalamWilayah($anak, (int) $kelurahanDesaId);

    abort_unless((int) $pemeriksaan->anak_id === (int) $anak->id, 404);

    abort_unless(
        (int) $pemeriksaan->kegiatan_posyandu_id === (int) $kegiatan->id,
        404
    );

    abort_unless(
        Carbon::parse($pemeriksaan->tgl_pemeriksaan)->isToday(),
        403,
        'Pemeriksaan yang dapat diperbarui hanya pemeriksaan hari ini.'
    );

    $data = $request->validate([
        'vaksin' => ['nullable', 'array'],
        'vaksin.*' => [
            'required',
            'integer',
            'distinct',
            'exists:jadwal_imunisasi,id_jadwal_imunisasi',
        ],
        'id_jadwal_vitamin' => [
            'nullable',
            'integer',
            'exists:jadwal_vitamin,id_jadwal_vitamin',
        ],
    ]);

    abort_unless($anak->tgl_lahir, 422, 'Tanggal lahir anak belum tersedia.');

    $tanggalPemeriksaan = Carbon::parse($pemeriksaan->tgl_pemeriksaan);
    $tanggalLahir = Carbon::parse($anak->tgl_lahir);
    $umurBulan = (int) $tanggalLahir->diffInMonths($tanggalPemeriksaan);

    $vaksinIds = collect($data['vaksin'] ?? [])
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values();

    // Ambil imunisasi yang sudah pernah diberikan kepada anak.
    $vaksinSudahDiberikan = ImunisasiAnak::query()
        ->whereHas('pemeriksaan', function ($query) use ($anak) {
            $query->where('anak_id', $anak->id);
        })
        ->pluck('id_jadwal_imunisasi')
        ->map(fn ($id) => (int) $id)
        ->all();

    // Jadwal yang memang sudah boleh diterima berdasarkan umur dan ketentuan.
    $jadwalBolehDiberikan = $this->jadwalImunisasiTersedia(
            $anak,
            $umurBulan,
            $pemeriksaan,
            collect(),
            $tanggalLahir,
            $tanggalPemeriksaan
    )->pluck('id_jadwal_imunisasi')->map(fn ($id) => (int) $id)->all();

    if (
        $vaksinIds->diff($jadwalBolehDiberikan)->isNotEmpty()
        || $vaksinIds->intersect($vaksinSudahDiberikan)->isNotEmpty()
    ) {
        throw ValidationException::withMessages([
            'vaksin' => 'Vaksin tidak sesuai jadwal atau sudah pernah diberikan.',
        ]);
    }

    $vitaminId = $data['id_jadwal_vitamin'] ?? null;
    $vitamin = null;
    $periodeVitamin = null;

    if ($vitaminId) {
        $bulan = $tanggalPemeriksaan->month;

        if (! in_array($bulan, [2, 8], true)) {
            throw ValidationException::withMessages([
                'id_jadwal_vitamin' => 'Vitamin A hanya diberikan pada bulan Februari atau Agustus.',
            ]);
        }

        $vitamin = JadwalVitamin::findOrFail($vitaminId);

        $vitaminBolehDiberikan = JadwalVitamin::query()
            ->where('id_jadwal_vitamin', $vitaminId)
            ->where('usia_min_bulan', '<=', $umurBulan)
            ->where(function ($query) use ($umurBulan) {
                $query->whereNull('usia_maks_bulan')
                    ->orWhere('usia_maks_bulan', '>=', $umurBulan);
            })
            ->exists();

        if (! $vitaminBolehDiberikan) {
            throw ValidationException::withMessages([
                'id_jadwal_vitamin' => 'Vitamin tidak sesuai dengan umur anak.',
            ]);
        }

        $periodeVitamin = sprintf(
            '%04d-%02d',
            $tanggalPemeriksaan->year,
            $bulan
        );

        // Vitamin biru diberikan sekali dalam setahun, baik Februari maupun Agustus.
        if (Str::contains(Str::lower($vitamin->jenis_vitamin), 'biru')) {
            $periodeVitamin = $tanggalPemeriksaan->year . '-tahunan';
        }

        $sudahAda = PemberianVitaminAnak::query()
            ->where('anak_id', $anak->id)
            ->where('id_jadwal_vitamin', $vitaminId)
            ->where('periode', $periodeVitamin)
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'id_jadwal_vitamin' => 'Vitamin untuk periode ini sudah pernah diberikan.',
            ]);
        }
    }

  
DB::transaction(function () use (
    $pemeriksaan,
    $user,
    $anak,
    $kegiatan,
    $vaksinIds,
    $vitaminId,
    $vitamin,
    $periodeVitamin,
    $tanggalPemeriksaan
) {
    // Catat Bidan yang melengkapi pemeriksaan.
    $pemeriksaan->update([
        'bidan_id' => $user->bidan->id,
        'pengubah_user_id' => $user->id,
    ]);

    // Simpan vaksin yang baru diberikan.
    foreach ($vaksinIds as $vaksinId) {
        $pemeriksaan->imunisasiAnak()->create([
            'id_jadwal_imunisasi' => $vaksinId,
            'tanggal_pemberian' => $tanggalPemeriksaan->toDateString(),
            'tempat_pemberian' => 'Posyandu RW ' . (
                $kegiatan->rw?->nama_rw
                ?? str_pad((string) $kegiatan->rw_id, 3, '0', STR_PAD_LEFT)
            ),
        ]);
    }

    // Simpan vitamin sebagai riwayat tersendiri.
    if ($vitaminId && $vitamin && $periodeVitamin) {
        PemberianVitaminAnak::create([
            'anak_id' => $anak->id,
            'id_jadwal_vitamin' => $vitaminId,
            'id_pemeriksaan' => $pemeriksaan->id,
            'periode' => $periodeVitamin,
            'tanggal_pemberian' => $tanggalPemeriksaan->toDateString(),
            'tempat_pemberian' => 'Posyandu RW ' . (
                $kegiatan->rw?->nama_rw
                ?? str_pad((string) $kegiatan->rw_id, 3, '0', STR_PAD_LEFT)
            ),
        ]);

        // Tetap isi kolom lama untuk kompatibilitas data pemeriksaan.
        $pemeriksaan->update([
            'id_jadwal_vitamin' => $vitaminId,
            'jadwal_vitamin' => $vitamin->jenis_vitamin,
        ]);
    }
});


    return redirect()
        ->route('bidan.data-posyandu.index', ['kegiatan' => $kegiatan->id])
        ->with('success', 'Vaksin dan vitamin berhasil disimpan.');
}


    /**
     * Mengambil jadwal imunisasi yang sesuai umur dan belum pernah diberikan.
     */
  private function jadwalImunisasiTersedia(
    Anak $anak,
    int $umurBulan,
    ?PemeriksaanPosyandu $pemeriksaan,
    $riwayatImunisasi,
    Carbon $tanggalLahir,
    Carbon $tanggalPemeriksaan
): Collection {
    $jadwal = JadwalImunisasi::query()
        ->where('usia_min_bulan', '<=', $umurBulan)
        ->orderBy('usia_min_bulan')
        ->get();

    // HPV hanya untuk anak perempuan.
    $jadwal = $jadwal->reject(function ($item) use ($anak) {
        return Str::contains(Str::lower($item->jenis_vaksin), 'hpv')
            && strtoupper($anak->jenis_kelamin) !== 'P';
    });

    // JE hanya untuk anak di Kecamatan Gresik.
    $kecamatanAnak = DB::table('anak as a')
        ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
        ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
        ->join('kelurahan_desa as kd', 'kd.id', '=', 'wk.kelurahan_desa_id')
        ->join('kecamatan as k', 'k.id', '=', 'kd.kecamatan_id')
        ->where('a.id', $anak->id)
        ->value('k.nama_kecamatan');

    if (mb_strtolower((string) $kecamatanAnak) !== 'gresik') {
        $jadwal = $jadwal->reject(
            fn ($item) => Str::lower($item->jenis_vaksin) === 'je'
        );
    }

    return $jadwal->filter(function ($item) use (
        $riwayatImunisasi,
        $tanggalLahir,
        $tanggalPemeriksaan
    ) {
        $riwayat = $riwayatImunisasi->get($item->id_jadwal_imunisasi)?->first();

        $sudahDiberikan = $riwayat !== null;

        // Hepatitis B-0 ditampilkan sampai anak berusia 7 hari.
        // Jika sudah pernah diberikan, riwayatnya tetap ditampilkan.
        if (Str::contains(Str::lower($item->jenis_vaksin), 'hepatitis b-0')) {
            $umurHari = $tanggalLahir->copy()
                ->startOfDay()
                ->diffInDays($tanggalPemeriksaan->copy()->startOfDay());

            if ($umurHari > 7 && ! $sudahDiberikan) {
                return false;
            }
        }

        $item->sudah_diberikan = $sudahDiberikan;
        $item->tanggal_pemberian_tampil = $sudahDiberikan
            ? Carbon::parse(
                $riwayat->tanggal_pemberian
                    ?? $riwayat->pemeriksaan?->tgl_pemeriksaan
            )->format('d/m/Y')
            : null;
        $item->tempat_pemberian_tampil = $sudahDiberikan
            ? ($riwayat->tempat_pemberian ?: 'Posyandu')
            : null;

        return true;
    })->values();
}

private function jadwalVitaminTersedia(
    Anak $anak,
    int $umurBulan,
    ?string $periodeVitamin
): Collection {
    return JadwalVitamin::query()
        ->where('usia_min_bulan', '<=', $umurBulan)
        ->where(function ($query) use ($umurBulan) {
            $query->whereNull('usia_maks_bulan')
                ->orWhere('usia_maks_bulan', '>=', $umurBulan);
        })
        ->orderBy('usia_min_bulan')
        ->get()
        ->map(function ($vitamin) use ($anak, $periodeVitamin) {
            $periode = $periodeVitamin;

            if (
                $periode
                && Str::contains(Str::lower($vitamin->jenis_vitamin), 'biru')
            ) {
                $periode = substr($periode, 0, 4) . '-tahunan';
            }

            $riwayat = $periode
                ? PemberianVitaminAnak::query()
                    ->where('anak_id', $anak->id)
                    ->where('id_jadwal_vitamin', $vitamin->id_jadwal_vitamin)
                    ->where('periode', $periode)
                    ->first()
                : null;

            $vitamin->sudah_diberikan = $riwayat !== null;
            $vitamin->dapat_diberikan = $periode !== null && $riwayat === null;
            $vitamin->tanggal_pemberian_tampil = $riwayat?->tanggal_pemberian
                ? Carbon::parse($riwayat->tanggal_pemberian)->format('d/m/Y')
                : null;
            $vitamin->tempat_pemberian_tampil = $riwayat?->tempat_pemberian;

            return $vitamin;
        });
}

    /**
     * Memastikan anak berada di kelurahan/desa wilayah kerja Bidan.
     */
    private function pastikanAnakDalamWilayah(
        Anak $anak,
        int $kelurahanDesaId
    ): void {
        $terdaftar = DB::table('anak as a')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
            ->join(
                'wilayah_kerja as wk',
                'wk.id',
                '=',
                'i.wilayah_kerja_id'
            )
            ->where('a.id', $anak->getKey())
            ->where('wk.kelurahan_desa_id', $kelurahanDesaId)
            ->exists();

        abort_unless(
            $terdaftar,
            403,
            'Anak berada di luar wilayah kerja Anda.'
        );
    }
}