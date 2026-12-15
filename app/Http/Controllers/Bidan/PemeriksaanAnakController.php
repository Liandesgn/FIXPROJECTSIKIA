<?php

namespace App\Http\Controllers\Bidan;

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

        abort_unless(
            (int) $pemeriksaan->anak_id === (int) $anak->id,
            404
        );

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

        $kegiatan = $pemeriksaan->kegiatan_posyandu_id
            ? KegiatanPosyandu::find($pemeriksaan->kegiatan_posyandu_id)
            : null;

        $anak->loadMissing('ibu');

        $pemeriksaan->load([
            'imunisasiAnak.jadwalImunisasi',
            'jadwalVitamin',
        ]);
        abort_unless(
            $anak->tgl_lahir,
            422,
            'Tanggal lahir anak belum tersedia.'
        );

        $tanggalPemeriksaan = Carbon::parse($pemeriksaan->tgl_pemeriksaan);
        $tanggalLahir = Carbon::parse($anak->tgl_lahir);

        abort_if(
            $tanggalPemeriksaan->lt($tanggalLahir),
            422,
            'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.'
        );

        $umurBulan = (int) $tanggalLahir->diffInMonths($tanggalPemeriksaan);

        $vaksinTerpilih = $pemeriksaan->imunisasiAnak
            ->pluck('id_jadwal_imunisasi')
            ->map(fn ($id) => (int) $id)
            ->all();

        $vitaminTerpilih = $pemeriksaan->id_jadwal_vitamin;

        $jadwalImunisasi = $this->jadwalImunisasiTersedia(
            $anak,
            $umurBulan,
            $pemeriksaan,
            $vaksinTerpilih
        );

        $jadwalVitamin = $this->jadwalVitaminTersedia(
            $umurBulan,
            $vitaminTerpilih
        )->get();

        return view('bidan.pemeriksaan-anak.edit', [
            'kegiatan' => $kegiatan,
            'anak' => $anak,
            'pemeriksaan' => $pemeriksaan,
            'umurBulan' => $umurBulan,
            'jadwalImunisasi' => $jadwalImunisasi,
            'jadwalVitamin' => $jadwalVitamin,
            'vaksinTerpilih' => $vaksinTerpilih,
            'vitaminTerpilih' => $vitaminTerpilih,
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
){
        $user = $request->user()->loadMissing('bidan');

        $wilayahId = $user->bidan?->wilayah_kerja_id;

        $kelurahanDesaId = $wilayahId
            ? DB::table('wilayah_kerja')
                ->where('id', $wilayahId)
                ->value('kelurahan_desa_id')
            : null;

        abort_unless($kelurahanDesaId, 403, 'Wilayah kerja Bidan belum tersedia.');

        $this->pastikanAnakDalamWilayah($anak, (int) $kelurahanDesaId);

        abort_unless(
            (int) $pemeriksaan->anak_id === (int) $anak->id,
            404
        );
        abort_unless(
            (int) $pemeriksaan->kegiatan_posyandu_id === (int) $kegiatan->id,
            404,
            'Pemeriksaan bukan milik kegiatan Posyandu ini.'
        );

        abort_unless(
            Carbon::parse($pemeriksaan->tgl_pemeriksaan)->isToday(),
            403,
            'Pemeriksaan yang dapat diperbarui hanya pemeriksaan hari ini.'
        );

        // Bidan hanya boleh mengisi vaksin dan vitamin.
        // Data pengukuran dari Kader tidak diubah.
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

        $umurBulan = (int) Carbon::parse($anak->tgl_lahir)
            ->diffInMonths(Carbon::parse($pemeriksaan->tgl_pemeriksaan));

        $vaksinIds = collect($data['vaksin'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $vaksinLama = $pemeriksaan->imunisasiAnak()
            ->pluck('id_jadwal_imunisasi')
            ->map(fn ($id) => (int) $id)
            ->all();

        $vaksinTersedia = $this->jadwalImunisasiTersedia(
            $anak,
            $umurBulan,
            $pemeriksaan,
            $vaksinLama
        )->pluck('id_jadwal_imunisasi')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($vaksinIds, $vaksinTersedia)) {
            throw ValidationException::withMessages([
                'vaksin' => 'Ada vaksin yang tidak sesuai jadwal umur atau sudah pernah diberikan.',
            ]);
        }

        $vitaminId = $data['id_jadwal_vitamin'] ?? null;

        if ($vitaminId) {
            $vitaminTersedia = $this->jadwalVitaminTersedia(
                $umurBulan,
                $pemeriksaan->id_jadwal_vitamin
            )->where('id_jadwal_vitamin', $vitaminId)->exists();

            if (! $vitaminTersedia) {
                throw ValidationException::withMessages([
                    'id_jadwal_vitamin' => 'Vitamin tidak sesuai dengan jadwal umur anak.',
                ]);
            }
        }

        $vitamin = $vitaminId
            ? JadwalVitamin::findOrFail($vitaminId)
            : null;

        DB::transaction(function () use (
            $pemeriksaan,
            $user,
            $vaksinIds,
            $vitaminId,
            $vitamin
        ) {
            // bidan_id terisi = Bidan sudah melengkapi data ini.
            $pemeriksaan->update([
                'id_jadwal_vitamin' => $vitaminId,
                'jadwal_vitamin' => $vitamin?->jenis_vitamin,
                'bidan_id' => $user->bidan->id,
                'pengubah_user_id' => $user->id,
            ]);

            $pemeriksaan->imunisasiAnak()->delete();

            foreach ($vaksinIds as $vaksinId) {
                ImunisasiAnak::create([
                    'id_pemeriksaan' => $pemeriksaan->id,
                    'id_jadwal_imunisasi' => $vaksinId,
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
        ?PemeriksaanPosyandu $pemeriksaan = null,
        array $vaksinTerpilih = []
    ): Collection {
        $pemeriksaanId = $pemeriksaan?->getKey();
        $anakId = $anak->getKey();

        $jadwal = JadwalImunisasi::query()
            ->where('usia_min_bulan', '<=', $umurBulan)
            ->where(function ($query) use ($umurBulan) {
                $query->where(function ($q) use ($umurBulan) {
                    $q->whereNull('usia_maks_bulan')
                        ->where('usia_min_bulan', $umurBulan);
                })->orWhere(function ($q) use ($umurBulan) {
                    $q->whereNotNull('usia_maks_bulan')
                        ->where('usia_maks_bulan', '>=', $umurBulan);
                });
            })
            ->where(function ($query) use (
                $anakId,
                $pemeriksaanId,
                $vaksinTerpilih
            ) {
                if (! empty($vaksinTerpilih)) {
                    $query->whereIn(
                        'id_jadwal_imunisasi',
                        $vaksinTerpilih
                    )->orWhereNotExists(function ($subQuery) use (
                        $anakId,
                        $pemeriksaanId
                    ) {
                        $subQuery->select(DB::raw(1))
                            ->from('imunisasi_anak as ia')
                            ->join(
                                'pemeriksaan_posyandu as pp',
                                'pp.id',
                                '=',
                                'ia.id_pemeriksaan'
                            )
                            ->whereColumn(
                                'ia.id_jadwal_imunisasi',
                                'jadwal_imunisasi.id_jadwal_imunisasi'
                            )
                            ->where('pp.anak_id', $anakId)
                            ->when(
                                $pemeriksaanId !== null,
                                fn ($q) => $q->where('pp.id', '!=', $pemeriksaanId)
                            );
                    });
                } else {
                    $query->whereNotExists(function ($subQuery) use (
                        $anakId,
                        $pemeriksaanId
                    ) {
                        $subQuery->select(DB::raw(1))
                            ->from('imunisasi_anak as ia')
                            ->join(
                                'pemeriksaan_posyandu as pp',
                                'pp.id',
                                '=',
                                'ia.id_pemeriksaan'
                            )
                            ->whereColumn(
                                'ia.id_jadwal_imunisasi',
                                'jadwal_imunisasi.id_jadwal_imunisasi'
                            )
                            ->where('pp.anak_id', $anakId)
                            ->when(
                                $pemeriksaanId !== null,
                                fn ($q) => $q->where('pp.id', '!=', $pemeriksaanId)
                            );
                    });
                }
            })
            ->orderBy('usia_min_bulan')
            ->get();

        // HPV hanya untuk anak perempuan.
        $jadwal = $jadwal->reject(function ($item) use ($anak) {
            return Str::contains(
                Str::lower($item->jenis_vaksin),
                'hpv'
            ) && strtoupper($anak->jenis_kelamin) !== 'P';
        });

        // JE hanya untuk anak di Kecamatan Gresik.
        $kecamatanAnak = DB::table('anak as a')
            ->join('ibu as i', 'i.id', '=', 'a.ibu_id')
            ->join('wilayah_kerja as wk', 'wk.id', '=', 'i.wilayah_kerja_id')
            ->join('kelurahan_desa as kd', 'kd.id', '=', 'wk.kelurahan_desa_id')
            ->join('kecamatan as k', 'k.id', '=', 'kd.kecamatan_id')
            ->where('a.id', $anakId)
            ->value('k.nama_kecamatan');

        if (mb_strtolower((string) $kecamatanAnak) !== 'gresik') {
            $jadwal = $jadwal->reject(function ($item) {
                return Str::lower($item->jenis_vaksin) === 'je';
            });
        }

        // Hepatitis B-0: pendekatan berdasarkan waktu pencatatan pemeriksaan.
        $batasHepatitisB0 = Carbon::parse($anak->tgl_lahir)
            ->startOfDay()
            ->addHours(24);

        $waktuPencatatan = $pemeriksaan?->created_at ?? now();

        if (
            $waktuPencatatan
            && $waktuPencatatan->greaterThan($batasHepatitisB0)
        ) {
            $jadwal = $jadwal->reject(function ($item) use ($vaksinTerpilih) {
                $isHepatitisB0 = Str::contains(
                    Str::lower($item->jenis_vaksin),
                    'hepatitis b-0'
                );

                $sudahDipilih = in_array(
                    (int) $item->id_jadwal_imunisasi,
                    $vaksinTerpilih,
                    true
                );

                return $isHepatitisB0 && ! $sudahDipilih;
            });
        }

        return $jadwal->values();
    }

    /**
     * Mengambil jadwal vitamin sesuai umur anak.
     */
    private function jadwalVitaminTersedia(
        int $umurBulan,
        ?int $vitaminTerpilih = null
    ) {
        return JadwalVitamin::query()
            ->where(function ($query) use ($umurBulan, $vitaminTerpilih) {
                $query->where(function ($usia) use ($umurBulan) {
                    $usia->where('usia_min_bulan', '<=', $umurBulan)
                        ->where(function ($maksimal) use ($umurBulan) {
                            $maksimal->whereNull('usia_maks_bulan')
                                ->orWhere('usia_maks_bulan', '>=', $umurBulan);
                        });
                });

                if ($vitaminTerpilih) {
                    $query->orWhere(
                        'id_jadwal_vitamin',
                        $vitaminTerpilih
                    );
                }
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