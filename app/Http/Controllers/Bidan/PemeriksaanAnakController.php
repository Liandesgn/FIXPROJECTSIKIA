<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use App\Models\JadwalPosyandu;
use App\Models\Anak;
use App\Models\ImunisasiAnak;
use App\Models\JadwalImunisasi;
use App\Models\JadwalVitamin;
use App\Models\KegiatanPosyandu;
use App\Models\PemeriksaanPosyandu;
use App\Services\NotifikasiRisikoService;
use App\Services\StuntingCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemeriksaanAnakController extends Controller
{
    public function __construct(
        protected NotifikasiRisikoService $notifikasiRisikoService
    ) {}

    /**
     * Form input pemeriksaan baru oleh Bidan.
     * Wajib memiliki jadwal Posyandu.
     */
    public function create(Request $request, Anak $anak): View
    {
        $user = $request->user()->loadMissing('bidan');

        $wilayahId = $user->bidan?->wilayah_kerja_id;

        abort_unless(
            $wilayahId,
            403,
            'Profil atau wilayah kerja Bidan belum tersedia.'
        );

        $kelurahanDesaId = DB::table('wilayah_kerja')
            ->where('id', $wilayahId)
            ->value('kelurahan_desa_id');

        abort_unless(
            $kelurahanDesaId,
            403,
            'Kelurahan/desa wilayah kerja Bidan belum tersedia.'
        );

        $this->pastikanAnakDalamWilayah(
            $anak,
            (int) $kelurahanDesaId
        );

        abort_if(
            PemeriksaanPosyandu::query()
                ->where('anak_id', $anak->id)
                ->whereDate('tgl_pemeriksaan', today())
                ->exists(),
            409,
            'Anak sudah memiliki pemeriksaan hari ini. Silakan gunakan Edit.'
        );

        abort_unless(
            $anak->tgl_lahir,
            422,
            'Tanggal lahir anak belum tersedia.'
        );

        $tanggalLahir = Carbon::parse($anak->tgl_lahir);
        $tanggalPemeriksaan = today();

        abort_if(
            $tanggalPemeriksaan->lt($tanggalLahir),
            422,
            'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.'
        );

        $kegiatan = $this->cariKegiatanTerjadwalUntukAnak(
            $anak,
            $tanggalPemeriksaan->toDateString()
        );

        abort_if(
            ! $kegiatan,
            403,
            'Belum ada jadwal Posyandu untuk wilayah anak hari ini.'
        );

        $umurBulan = (int) $tanggalLahir->diffInMonths($tanggalPemeriksaan);

        $anak->loadMissing('ibu');

        $jadwalImunisasi = $this->jadwalImunisasiTersedia(
            $anak,
            $umurBulan
        );

        $jadwalVitamin = $this->jadwalVitaminTersedia($umurBulan)->get();

        return view('kader.data-posyandu.create-pemeriksaan', [
            'kegiatan' => $kegiatan,
            'anak' => $anak,
            'base' => 'bidan',
            'umurBulan' => $umurBulan,
            'jadwalImunisasi' => $jadwalImunisasi,
            'jadwalVitamin' => $jadwalVitamin,
            'vaksinTerpilih' => [],
            'vitaminTerpilih' => null,
            'untukBidan' => true,
        ]);
    }

    /**
     * Menyimpan pemeriksaan baru oleh Bidan.
     * Jadwal Posyandu wajib tersedia.
     */
    public function store(Request $request, Anak $anak)
    {
        $user = $request->user()->loadMissing('bidan');

        $wilayahId = $user->bidan?->wilayah_kerja_id;

        abort_unless(
            $wilayahId,
            403,
            'Profil atau wilayah kerja Bidan belum tersedia.'
        );

        $kelurahanDesaId = DB::table('wilayah_kerja')
            ->where('id', $wilayahId)
            ->value('kelurahan_desa_id');

        abort_unless(
            $kelurahanDesaId,
            403,
            'Kelurahan/desa wilayah kerja Bidan belum tersedia.'
        );

        $this->pastikanAnakDalamWilayah(
            $anak,
            (int) $kelurahanDesaId
        );

        $data = $request->validate([
            'tgl_pemeriksaan' => ['required', 'date'],
            'berat_badan' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'tinggi_badan' => ['required', 'numeric', 'min:1', 'max:200'],
            'lingkar_kepala' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'lila' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:5000'],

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

        $tanggalPemeriksaan = Carbon::parse($data['tgl_pemeriksaan']);

        abort_unless(
            $tanggalPemeriksaan->isToday(),
            422,
            'Pemeriksaan baru hanya dapat dicatat untuk tanggal hari ini.'
        );

        if (! $anak->tgl_lahir) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Tanggal lahir anak belum tersedia.',
            ]);
        }

        $tanggalLahir = Carbon::parse($anak->tgl_lahir);

        if ($tanggalPemeriksaan->lt($tanggalLahir)) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.',
            ]);
        }

        $umurBulan = (int) $tanggalLahir->diffInMonths($tanggalPemeriksaan);

        $kegiatan = $this->cariKegiatanTerjadwalUntukAnak(
            $anak,
            $data['tgl_pemeriksaan']
        );

        if (! $kegiatan) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Tidak dapat menyimpan pemeriksaan karena belum ada jadwal Posyandu untuk wilayah anak pada hari ini.',
            ]);
        }

        $kegiatanId = $kegiatan->id;

        $vaksinIds = collect($data['vaksin'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $vaksinTersedia = $this->jadwalImunisasiTersedia(
            $anak,
            $umurBulan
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
            $vitaminTersedia = $this->jadwalVitaminTersedia($umurBulan)
                ->where('id_jadwal_vitamin', $vitaminId)
                ->exists();

            if (! $vitaminTersedia) {
                throw ValidationException::withMessages([
                    'id_jadwal_vitamin' => 'Vitamin tidak sesuai dengan jadwal umur anak.',
                ]);
            }
        }

        $vitamin = $vitaminId
            ? JadwalVitamin::findOrFail($vitaminId)
            : null;

        $hasil = (new StuntingCalculator())->hitung(
            $anak->jenis_kelamin,
            $anak->tgl_lahir,
            $data['tgl_pemeriksaan'],
            (float) $data['tinggi_badan']
        );

        $bidanId = $user->bidan->id;

        // Simpan pemeriksaan dan seluruh data turunannya dalam transaksi.
        $pemeriksaan = DB::transaction(function () use (
            $anak,
            $data,
            $hasil,
            $user,
            $bidanId,
            $kegiatanId,
            $vaksinIds,
            $vitaminId,
            $vitamin
        ) {
            $anakTerkunci = Anak::query()
                ->lockForUpdate()
                ->findOrFail($anak->id);

            $sudahAda = PemeriksaanPosyandu::query()
                ->where('anak_id', $anakTerkunci->id)
                ->whereDate('tgl_pemeriksaan', $data['tgl_pemeriksaan'])
                ->exists();

            if ($sudahAda) {
                throw ValidationException::withMessages([
                    'tgl_pemeriksaan' => 'Anak sudah memiliki pemeriksaan pada tanggal ini. Silakan gunakan Edit.',
                ]);
            }

            $pemeriksaan = PemeriksaanPosyandu::create([
                'anak_id' => $anakTerkunci->id,
                'kegiatan_posyandu_id' => $kegiatanId,

                'kader_id' => null,
                'bidan_id' => $bidanId,

                'tgl_pemeriksaan' => $data['tgl_pemeriksaan'],
                'berat_badan' => $data['berat_badan'],
                'tinggi_badan' => $data['tinggi_badan'],
                'lingkar_kepala' => $data['lingkar_kepala'] ?? null,
                'lila' => $data['lila'] ?? null,

                'id_jadwal_vitamin' => $vitaminId,
                'jadwal_vitamin' => $vitamin?->jenis_vitamin,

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

            foreach ($vaksinIds as $vaksinId) {
                ImunisasiAnak::create([
                    'id_pemeriksaan' => $pemeriksaan->id,
                    'id_jadwal_imunisasi' => $vaksinId,
                ]);
            }

            return $pemeriksaan;
        });

        // Notifikasi dikirim setelah transaksi berhasil disimpan.
        if ($pemeriksaan->tingkat_risiko === 'tinggi') {
            $this->notifikasiRisikoService->kirimRisikoAnak(
                $anak,
                $hasil,
                $pemeriksaan->id
            );
        }

        return redirect()
            ->route('admin.data-posyandu.index')
            ->with('success', 'Pemeriksaan anak berhasil disimpan.');
    }

    /**
     * Form edit pemeriksaan hari ini.
     */
    public function edit(
        Request $request,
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

        $kegiatan = $pemeriksaan->kegiatan_posyandu_id
            ? KegiatanPosyandu::find($pemeriksaan->kegiatan_posyandu_id)
            : null;

        $anak->loadMissing('ibu');

        $pemeriksaan->load([
            'imunisasiAnak.jadwalImunisasi',
            'jadwalVitamin',
        ]);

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
        Anak $anak,
        PemeriksaanPosyandu $pemeriksaan
    ) {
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
            'Pemeriksaan yang dapat diperbarui hanya pemeriksaan hari ini.'
        );

        $data = $request->validate([
            'tgl_pemeriksaan' => ['required', 'date'],
            'berat_badan' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'tinggi_badan' => ['required', 'numeric', 'min:1', 'max:200'],
            'lingkar_kepala' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'lila' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:5000'],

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

        if (! $anak->tgl_lahir) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Tanggal lahir anak belum tersedia.',
            ]);
        }

        $tanggalLahir = Carbon::parse($anak->tgl_lahir);
        $tanggalPemeriksaan = Carbon::parse($data['tgl_pemeriksaan']);

        if (! $tanggalPemeriksaan->isToday()) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Tanggal pemeriksaan harus hari ini.',
            ]);
        }

        if ($tanggalPemeriksaan->lt($tanggalLahir)) {
            throw ValidationException::withMessages([
                'tgl_pemeriksaan' => 'Tanggal pemeriksaan tidak boleh sebelum tanggal lahir anak.',
            ]);
        }

        $umurBulan = (int) $tanggalLahir->diffInMonths($tanggalPemeriksaan);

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

        $hasil = (new StuntingCalculator())->hitung(
            $anak->jenis_kelamin,
            $anak->tgl_lahir,
            $data['tgl_pemeriksaan'],
            (float) $data['tinggi_badan']
        );

        $vitamin = $vitaminId
            ? JadwalVitamin::findOrFail($vitaminId)
            : null;

        // Ambil tingkat risiko lama sebelum diperbarui.
        $risikoSebelumnya = $pemeriksaan->tingkat_risiko;

        DB::transaction(function () use (
            $pemeriksaan,
            $data,
            $hasil,
            $user,
            $vaksinIds,
            $vitaminId,
            $vitamin
        ) {
            $pemeriksaan->update([
                'tgl_pemeriksaan' => $data['tgl_pemeriksaan'],
                'berat_badan' => $data['berat_badan'],
                'tinggi_badan' => $data['tinggi_badan'],
                'lingkar_kepala' => $data['lingkar_kepala'] ?? null,
                'lila' => $data['lila'] ?? null,

                'id_jadwal_vitamin' => $vitaminId,
                'jadwal_vitamin' => $vitamin?->jenis_vitamin,

                'catatan' => $data['catatan'] ?? null,

                'umur_bulan' => $hasil['umur_bulan'],
                'z_score_tbu' => $hasil['z_score_tbu'],
                'median_tbu' => $hasil['median_tbu'],
                'sd_minus_1_tbu' => $hasil['sd_minus_1_tbu'],
                'sd_plus_1_tbu' => $hasil['sd_plus_1_tbu'],
                'status_stunting' => $hasil['status_stunting'],
                'tingkat_risiko' => $hasil['tingkat_risiko'],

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

        // Kirim hanya jika risiko berubah dari bukan tinggi menjadi tinggi.
        if (
            $risikoSebelumnya !== 'tinggi'
            && $hasil['tingkat_risiko'] === 'tinggi'
        ) {
            $this->notifikasiRisikoService->kirimRisikoAnak(
                $anak,
                $hasil,
                $pemeriksaan->id
            );
        }

        return redirect()
            ->route('bidan.data-posyandu.index')
            ->with('success', 'Pemeriksaan anak berhasil diperbarui.');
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
     * Mencari kegiatan Posyandu yang sudah memiliki jadwal
     * sesuai tanggal pemeriksaan dan kelurahan/desa anak.
     */
    private function cariKegiatanTerjadwalUntukAnak(
        Anak $anak,
        ?string $tanggal = null
    ): ?KegiatanPosyandu {
        $wilayahKerjaId = DB::table('ibu')
            ->where('id', $anak->ibu_id)
            ->value('wilayah_kerja_id');

        if (! $wilayahKerjaId) {
            return null;
        }

        $kelurahanDesaId = DB::table('wilayah_kerja')
            ->where('id', $wilayahKerjaId)
            ->value('kelurahan_desa_id');

        if (! $kelurahanDesaId) {
            return null;
        }

        $tanggal = $tanggal ?? today()->toDateString();

        $jadwalPosyandu = JadwalPosyandu::query()
            ->with(['jadwal', 'kegiatan'])
            ->whereHas('jadwal', function ($query) use ($tanggal) {
                $query->whereDate('tanggal', $tanggal);
            })
            ->whereHas('kegiatan.rw', function ($query) use ($kelurahanDesaId) {
                $query->where('kelurahan_desa_id', $kelurahanDesaId);
            })
            ->orderBy('id_jadwal_posyandu')
            ->first();

        return $jadwalPosyandu?->kegiatan;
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