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
    /** Hepatitis B (HB-0) hanya boleh diberikan sampai 7 hari setelah lahir. */
    private const BATAS_HARI_HEPATITIS_B = 7;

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

    $hariUmur = $this->hariUmur($tanggalLahir, $tanggalPemeriksaan);

    // Ambil semua riwayat imunisasi anak: input Admin dan input Posyandu.
    $riwayatImunisasi = $this->riwayatImunisasiAnak($anak)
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

    $riwayatImunisasiTampil = $jadwalImunisasi
        ->groupBy('jenis_vaksin')
        ->map(function ($items) use ($umurBulan) {
            $belum = $items->where('sudah_diberikan', false)->values();
            $sudah = $items->where('sudah_diberikan', true);

            $pilihan = $belum
                ->filter(fn ($i) => (int) $i->usia_min_bulan <= $umurBulan)
                ->sortByDesc('usia_min_bulan')
                ->first() ?? $belum->sortBy('usia_min_bulan')->first();

            $representatif = $pilihan ?? $items->sortByDesc('usia_min_bulan')->first();

            $labelUsia = $items->map(function ($i) {
                $min = (int) $i->usia_min_bulan;
                $max = $i->usia_maks_bulan !== null ? (int) $i->usia_maks_bulan : null;
                $nama = Str::lower($i->jenis_vaksin ?? '');
                if ($min === 0 && $max === null && Str::contains($nama, 'hepatitis b')) {
                    return '< 24 jam';
                }
                $label = $max !== null && $max !== $min ? $min . '-' . $max : (string) $min;
                return $label . ' bulan';
            })->unique()->implode(', ');

            $terakhirSudah = $sudah
                ->sortByDesc(fn ($i) => $i->tanggal_pemberian ?? $i->pemeriksaan?->tgl_pemeriksaan)
                ->first();

            $representatif->usia_tampil = $labelUsia;
            $representatif->status_tampil = $sudah->isNotEmpty() ? 'Sudah' : 'Belum';
            $representatif->is_hepatitis_b = Str::contains(Str::lower($representatif->jenis_vaksin ?? ''), 'hepatitis b');
            $representatif->riwayat_sudah = $terakhirSudah ? [
                'tanggal' => $terakhirSudah->tanggal_pemberian_tampil ?? '-',
                'tempat' => $terakhirSudah->tempat_pemberian_tampil ?? 'Posyandu',
            ] : null;
            $representatif->pilihan = $pilihan;
            if ($pilihan) {
                $pMin = (int) $pilihan->usia_min_bulan;
                $pMax = $pilihan->usia_maks_bulan !== null ? (int) $pilihan->usia_maks_bulan : null;
                $pNama = Str::lower($pilihan->jenis_vaksin ?? '');
                if ($pMin === 0 && $pMax === null && Str::contains($pNama, 'hepatitis b')) {
                    $pilihan->usia_label = '< 24 jam';
                } else {
                    $pilihan->usia_label = ($pMax !== null && $pMax !== $pMin ? $pMin . '-' . $pMax : (string) $pMin) . ' bulan';
                }
            }

            return $representatif;
        })
        ->values();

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

    $pilihanVaksin = $riwayatImunisasiTampil
        ->map(fn ($r) => $r->pilihan)
        ->filter()
        ->filter(function ($p) use ($umurBulan, $hariUmur) {
            if ($this->adalahHepatitisB($p->jenis_vaksin)) {
                return $hariUmur <= self::BATAS_HARI_HEPATITIS_B;
            }

            return $umurBulan <= 36;
        })
        ->values();

return view('bidan.pemeriksaan-anak.edit', [
    'kegiatan' => $kegiatan,
    'anak' => $anak,
    'pemeriksaan' => $pemeriksaan,
    'umurBulan' => $umurBulan,
    'jadwalImunisasi' => $riwayatImunisasiTampil,
    'pilihanVaksin' => $pilihanVaksin,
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
    'id_jadwal_imunisasi' => ['nullable', 'array'],
    'id_jadwal_imunisasi.*' => [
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

    $vaksinIds = collect($data['id_jadwal_imunisasi'] ?? [])
        ->filter()
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values()
        ->all();

    // Ambil imunisasi yang sudah pernah diberikan kepada anak.
    $vaksinSudahDiberikan = $this->riwayatImunisasiAnak($anak)
        ->pluck('id_jadwal_imunisasi')
        ->map(fn ($id) => (int) $id)
        ->all();

    // Ambil jadwal vaksin yang sesuai umur dan ketentuan.
    $jadwalBoleh = $this->jadwalImunisasiTersedia(
        $anak,
        $umurBulan,
        $pemeriksaan,
        collect(),
        $tanggalLahir,
        $tanggalPemeriksaan
    );
    $jadwalBolehDiberikan = $jadwalBoleh
        ->pluck('id_jadwal_imunisasi')
        ->map(fn ($id) => (int) $id)
        ->all();

    if ($umurBulan > 36 && ! empty($vaksinIds)) {
        $nonHepB = $jadwalBoleh->whereIn('id_jadwal_imunisasi', $vaksinIds)
            ->filter(fn ($j) => ! Str::contains(Str::lower($j->jenis_vaksin), 'hepatitis b'));
        if ($nonHepB->isNotEmpty()) {
            throw ValidationException::withMessages([
                'id_jadwal_imunisasi' => 'Input vaksin melalui Posyandu hanya tersedia untuk anak maksimal 3 tahun (kecuali Hepatitis B).',
            ]);
        }
    }

    $jenisDipilih = $jadwalBoleh->whereIn('id_jadwal_imunisasi', $vaksinIds)
        ->pluck('jenis_vaksin');
    if ($jenisDipilih->count() !== $jenisDipilih->unique()->count()) {
        throw ValidationException::withMessages([
            'id_jadwal_imunisasi' => 'Satu jenis vaksin hanya boleh dipilih satu dosis per kunjungan.',
        ]);
    }

    // Hepatitis B hanya sampai 7 hari setelah lahir.
    if ($this->hariUmur($tanggalLahir, $tanggalPemeriksaan) > self::BATAS_HARI_HEPATITIS_B) {
        $hepBDipilih = JadwalImunisasi::query()
            ->whereIn('id_jadwal_imunisasi', $vaksinIds)
            ->get()
            ->contains(fn ($j) => $this->adalahHepatitisB($j->jenis_vaksin));

        if ($hepBDipilih) {
            throw ValidationException::withMessages([
                'id_jadwal_imunisasi' => 'Hepatitis B hanya dapat diberikan maksimal ' . self::BATAS_HARI_HEPATITIS_B . ' hari setelah lahir.',
            ]);
        }
    }

    foreach ($vaksinIds as $vaksinId) {
        if (
            ! in_array((int) $vaksinId, $jadwalBolehDiberikan, true)
            || in_array((int) $vaksinId, $vaksinSudahDiberikan, true)
        ) {
            throw ValidationException::withMessages([
                'id_jadwal_imunisasi' => 'Vaksin tidak sesuai jadwal atau sudah pernah diberikan.',
            ]);
        }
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

        $sudahAda = $this->vitaminSudahDiberikan($anak, (int) $vitaminId, $periodeVitamin) !== null;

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

    $nomorRw = $kegiatan->rw?->nomor_rw;
    $nomorRwBersih = $nomorRw !== null ? preg_replace('/[^0-9]/', '', (string) $nomorRw) : '';
    $labelRw = $nomorRwBersih !== ''
        ? str_pad($nomorRwBersih, 3, '0', STR_PAD_LEFT)
        : str_pad((string) $kegiatan->rw_id, 3, '0', STR_PAD_LEFT);
    $tempatPosyandu = 'Posyandu RW ' . $labelRw;

    foreach ($vaksinIds as $vaksinId) {
        $pemeriksaan->imunisasiAnak()->create([
            'anak_id' => $anak->id,
            'id_jadwal_imunisasi' => $vaksinId,
            'tanggal_pemberian' => $tanggalPemeriksaan->toDateString(),
            'tempat_pemberian' => $tempatPosyandu,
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
            'tempat_pemberian' => $tempatPosyandu,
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
           fn ($item) => Str::contains(
            Str::lower($item->jenis_vaksin),
            'je'
        )
        );
    }

    $hariUmur = $this->hariUmur($tanggalLahir, $tanggalPemeriksaan);

    return $jadwal->filter(function ($item) use (
        $riwayatImunisasi,
        $hariUmur
    ) {
        $riwayat = $riwayatImunisasi->get($item->id_jadwal_imunisasi)?->first();

        $sudahDiberikan = $riwayat !== null;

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

        // Hepatitis B yang belum tercatat tidak ditampilkan lagi setelah 7 hari.
        // Bila sudah tercatat (misalnya dari Admin), tetap tampil dengan status Sudah.
        if (
            $this->adalahHepatitisB($item->jenis_vaksin)
            && ! $sudahDiberikan
            && $hariUmur > self::BATAS_HARI_HEPATITIS_B
        ) {
            return false;
        }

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
                ? $this->vitaminSudahDiberikan($anak, (int) $vitamin->id_jadwal_vitamin, $periode)
                : null;

            // Pemberian terakhir (periode apa pun), untuk riwayat dari Admin atau Posyandu.
            $terakhir = PemberianVitaminAnak::query()
                ->where('anak_id', $anak->id)
                ->where('id_jadwal_vitamin', $vitamin->id_jadwal_vitamin)
                ->orderByDesc('tanggal_pemberian')
                ->first();

            $vitamin->pernah_diberikan = $terakhir !== null;
            $vitamin->tanggal_terakhir_tampil = $terakhir?->tanggal_pemberian
                ? Carbon::parse($terakhir->tanggal_pemberian)->format('d/m/Y')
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
     * Semua riwayat imunisasi anak: input Admin (anak_id) dan input Posyandu (lewat pemeriksaan).
     */
    private function riwayatImunisasiAnak(Anak $anak)
    {
        return ImunisasiAnak::query()
            ->with('pemeriksaan')
            ->where(function ($query) use ($anak) {
                $query->where('anak_id', $anak->id)
                    ->orWhereHas('pemeriksaan', function ($p) use ($anak) {
                        $p->where('anak_id', $anak->id);
                    });
            });
    }

    /**
     * Mencari pemberian vitamin pada periode tertentu, baik dari Posyandu (periode tersimpan)
     * maupun dari Admin (dicocokkan lewat tanggal pemberian).
     */
    private function vitaminSudahDiberikan(Anak $anak, int $jadwalId, ?string $periode): ?PemberianVitaminAnak
    {
        if (! $periode) {
            return null;
        }

        return PemberianVitaminAnak::query()
            ->where('anak_id', $anak->id)
            ->where('id_jadwal_vitamin', $jadwalId)
            ->get()
            ->first(function ($r) use ($periode) {
                if ($r->periode === $periode) {
                    return true;
                }

                if (! $r->tanggal_pemberian) {
                    return false;
                }

                return str_ends_with($periode, '-tahunan')
                    ? (int) $r->tanggal_pemberian->year === (int) substr($periode, 0, 4)
                    : $r->tanggal_pemberian->format('Y-m') === $periode;
            });
    }

    private function adalahHepatitisB(?string $nama): bool
    {
        return Str::contains(Str::lower((string) $nama), 'hepatitis b');
    }

    private function hariUmur(Carbon $tanggalLahir, Carbon $tanggalPemeriksaan): int
    {
        return (int) $tanggalLahir->copy()->startOfDay()
            ->diffInDays($tanggalPemeriksaan->copy()->startOfDay());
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