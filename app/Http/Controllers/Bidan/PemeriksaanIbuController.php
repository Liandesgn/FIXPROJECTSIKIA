<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Ibu;
use App\Models\JadwalPemeriksaan;
use App\Models\LogPerubahanPemeriksaan;
use App\Models\PemeriksaanIbu;
use App\Services\NotifikasiRisikoService;
use App\Services\PemeriksaanIbuService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PemeriksaanIbuController extends Controller
{
    private const KOLOM_LOG = [
        'tgl_pemeriksaan',
        'usia_kehamilan',
        'berat_badan',
        'tinggi_badan',
        'lila',
        'hb',
        'tekanan_sistolik',
        'tekanan_diastolik',
        'proteinuria',
        'gejala_berat',
        'skor_risiko',
        'tingkat_risiko',
        'faktor_risiko',
        'status_kesehatan',
    ];

    public function __construct(
        protected PemeriksaanIbuService $pemeriksaanIbuService,
        protected NotifikasiRisikoService $notifikasiRisikoService
    ) {}

    /**
     * Daftar ibu hamil berdasarkan tanggal yang dipilih.
     */
    public function index(Request $request)
    {
        $bidan = Auth::user()->bidan;

        abort_unless($bidan, 403, 'Akun bidan tidak ditemukan.');

        // Validasi tanggal dari kalender.
        $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        // Ambil tanggal yang dipilih.
        $tanggalDipilih = $request->filled('tanggal')
            ? Carbon::parse($request->query('tanggal'))->startOfDay()
            : Carbon::today();

        // Ambil jadwal yang dipilih jika ada.
        $jadwalTerpilih = null;

        if ($request->filled('jadwal_pemeriksaan')) {
            $jadwalTerpilih = JadwalPemeriksaan::with('jadwal')
                ->where('id_bidan', $bidan->id)
                ->findOrFail($request->query('jadwal_pemeriksaan'));

            // Jika tanggal tidak dipilih secara manual,
            // tanggal jadwal menjadi tanggal acuan.
            if (!$request->filled('tanggal')) {
                $tanggalDipilih = Carbon::parse(
                    $jadwalTerpilih->jadwal->tanggal
                )->startOfDay();
            } else {
                // Jika tanggal kalender berbeda dengan tanggal jadwal,
                // jangan gunakan jadwal lama.
                $tanggalJadwal = Carbon::parse(
                    $jadwalTerpilih->jadwal->tanggal
                )->startOfDay();

                if (!$tanggalJadwal->isSameDay($tanggalDipilih)) {
                    $jadwalTerpilih = null;
                }
            }
        }

        // Ambil semua jadwal Bidan pada tanggal terpilih.
        $jadwalHariIni = $this->jadwalPadaTanggal(
            $tanggalDipilih,
            $bidan->id
        );

        // Jadwal aktif mengikuti jadwal yang dipilih.
        // Jika tidak cocok, gunakan jadwal pertama pada tanggal tersebut.
        $jadwalAktif = $jadwalTerpilih
            ?? $jadwalHariIni->first();

        // Ambil seluruh ibu hamil dalam wilayah Bidan.
        $ibuTerdaftar = Ibu::query()
            ->with('user')
            ->where('wilayah_kerja_id', $bidan->wilayah_kerja_id)
            ->where('status_kehamilan', 'hamil')
            ->get();

        // Query pemeriksaan berdasarkan tanggal terpilih.
        $pemeriksaanTanggal = PemeriksaanIbu::query()
            ->whereIn('ibu_id', $ibuTerdaftar->pluck('id'))
            ->whereDate(
                'tgl_pemeriksaan',
                $tanggalDipilih->toDateString()
            );

        // Jika ada jadwal aktif, hitung pemeriksaan pada jadwal tersebut.
        // Data lama tanpa ID jadwal tetap diperhitungkan pada tanggal yang sama.
        if ($jadwalAktif) {
            $pemeriksaanTanggal->where(function ($q) use ($jadwalAktif) {
                $q->where(
                    'id_jadwal_pemeriksaan',
                    $jadwalAktif->id_jadwal_pemeriksaan
                )->orWhereNull('id_jadwal_pemeriksaan');
            });
        }

        // Ibu yang sudah diperiksa pada tanggal terpilih.
        $ibuSudahDiperiksaIds = $pemeriksaanTanggal
            ->distinct()
            ->pluck('ibu_id');

        $jumlahKedatangan = $ibuSudahDiperiksaIds->count();

        // Ibu yang belum diperiksa pada tanggal terpilih.
        $ibuBelumDiperiksa = $ibuTerdaftar
            ->whereNotIn('id', $ibuSudahDiperiksaIds)
            ->values();

        $jumlahBelumDiperiksa = $ibuBelumDiperiksa->count();

        // Daftar ibu beserta pemeriksaan pada tanggal terpilih.
        $query = Ibu::query()
            ->with([
                'user',
                'wilayahKerja',
                'pemeriksaanIbu' => function ($q) use (
                    $tanggalDipilih,
                    $jadwalAktif
                ) {
                    $q->whereDate(
                        'tgl_pemeriksaan',
                        $tanggalDipilih->toDateString()
                    );

                    if ($jadwalAktif) {
                        $q->where(function ($sub) use ($jadwalAktif) {
                            $sub->where(
                                'id_jadwal_pemeriksaan',
                                $jadwalAktif->id_jadwal_pemeriksaan
                            )->orWhereNull('id_jadwal_pemeriksaan');
                        });
                    }

                    $q->orderByDesc('id');
                },
            ])
            ->where('wilayah_kerja_id', $bidan->wilayah_kerja_id)
            ->where('status_kehamilan', 'hamil');

        // Filter pencarian nama dan NIK.
        if ($request->filled('search')) {
            $search = trim($request->query('search'));

            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // Filter tingkat risiko berdasarkan pemeriksaan tanggal terpilih.
        if ($request->filled('risiko')) {
            $risiko = $request->query('risiko');

            $query->whereHas('pemeriksaanIbu', function ($q) use (
                $risiko,
                $tanggalDipilih,
                $jadwalAktif
            ) {
                $q->whereDate(
                    'tgl_pemeriksaan',
                    $tanggalDipilih->toDateString()
                )->where('tingkat_risiko', $risiko);

                if ($jadwalAktif) {
                    $q->where(function ($sub) use ($jadwalAktif) {
                        $sub->where(
                            'id_jadwal_pemeriksaan',
                            $jadwalAktif->id_jadwal_pemeriksaan
                        )->orWhereNull('id_jadwal_pemeriksaan');
                    });
                }
            });
        }

        // Daftar periode pemeriksaan yang tersedia.
        $periodes = PemeriksaanIbu::whereHas('ibu', function ($q) use ($bidan) {
                $q->where(
                    'wilayah_kerja_id',
                    $bidan->wilayah_kerja_id
                );
            })
            ->pluck('tgl_pemeriksaan')
            ->map(fn ($tanggal) => Carbon::parse($tanggal)->format('Y-m'))
            ->unique()
            ->sortDesc()
            ->values();

        $ibu = $query
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('bidan.pemeriksaan-ibu.index', compact(
            'ibu',
            'periodes',
            'jadwalHariIni',
            'jadwalAktif',
            'jumlahKedatangan',
            'jumlahBelumDiperiksa',
            'ibuBelumDiperiksa',
            'tanggalDipilih'
        ));
    }

    /**
     * Detail ibu hamil.
     */
    public function show(Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        $ibu->load(['user', 'wilayahKerja', 'anak']);

        $riwayatPemeriksaanIbu = PemeriksaanIbu::with([
                'jadwalPemeriksaan.jadwal',
                'jadwalPemeriksaan.bidan.user',
            ])
            ->where('ibu_id', $ibu->id)
            ->orderByDesc('tgl_pemeriksaan')
            ->orderByDesc('id')
            ->get();

        $pemeriksaanTerakhir = $riwayatPemeriksaanIbu->first();

        return view('bidan.pemeriksaan-ibu.show', compact(
            'ibu',
            'pemeriksaanTerakhir',
            'riwayatPemeriksaanIbu'
        ));
    }

    /**
     * Detail status risiko kehamilan.
     */
    public function status(Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        $ibu->load('user');

        $pemeriksaan = PemeriksaanIbu::where('ibu_id', $ibu->id)
            ->orderByDesc('tgl_pemeriksaan')
            ->orderByDesc('id')
            ->first();

        return view('bidan.pemeriksaan-ibu.status', compact(
            'ibu',
            'pemeriksaan'
        ));
    }

    /**
     * Form pemeriksaan baru.
     */
    public function create(Request $request, Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        abort_unless(
            $ibu->sedangHamil(),
            422,
            'Ibu tidak sedang hamil.'
        );

        $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        $jadwal = null;

        // Ambil jadwal jika ID jadwal dikirim.
        if ($request->filled('jadwal_pemeriksaan')) {
            $jadwal = JadwalPemeriksaan::with('jadwal')
                ->where('id_bidan', Auth::user()->bidan->id)
                ->findOrFail($request->query('jadwal_pemeriksaan'));
        }

        // Tentukan tanggal pemeriksaan.
        if ($request->filled('tanggal')) {
            $tanggal = Carbon::parse(
                $request->query('tanggal')
            )->startOfDay();
        } elseif ($jadwal) {
            $tanggal = Carbon::parse(
                $jadwal->jadwal->tanggal
            )->startOfDay();
        } else {
            $tanggal = Carbon::today();
        }

        // Pastikan jadwal sesuai dengan tanggal yang dipilih.
        if ($jadwal) {
            abort_unless(
                Carbon::parse($jadwal->jadwal->tanggal)->isSameDay($tanggal),
                422,
                'Jadwal tidak sesuai dengan tanggal yang dipilih.'
            );
        }

        // Tanggal lampau hanya dapat dilihat sebagai riwayat.
        $this->pastikanTanggalBukanLampau($tanggal);

        // Cegah pemeriksaan ganda pada tanggal yang sama.
        $pemeriksaanPadaTanggal = $this->pemeriksaanPadaTanggalUntukIbu($ibu, $tanggal);

        if ($pemeriksaanPadaTanggal) {
            return redirect()
                ->route('bidan.pemeriksaan-ibu.edit', [
                    $ibu->id,
                    $pemeriksaanPadaTanggal->id,
                ])
                ->with('warning', 'Pemeriksaan pada tanggal tersebut sudah ada. Silakan edit data.');
        }

        if ($ibu->usia_kehamilan === null || !$ibu->tanggal_pemeriksaan_awal) {
            return redirect()
                ->route('bidan.pemeriksaan-ibu.index')
                ->with('warning', 'Data awal kehamilan ibu belum lengkap. Hubungi Admin.');
        }

        return $this->tampilkanForm(
            $ibu,
            null,
            $jadwal,
            $tanggal
        );
    }

    /**
     * Simpan pemeriksaan baru.
     */
    public function store(Request $request, Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        abort_unless(
            $ibu->sedangHamil(),
            422,
            'Ibu tidak sedang hamil.'
        );

        $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        $idJadwal = $request->input(
            'id_jadwal_pemeriksaan',
            $request->input('jadwal_pemeriksaan')
        );

        $jadwal = null;

        if ($idJadwal) {
            $jadwal = JadwalPemeriksaan::with('jadwal')
                ->where('id_bidan', Auth::user()->bidan->id)
                ->findOrFail($idJadwal);
        }

        // Tanggal dari formulir menjadi acuan.
        if ($request->filled('tanggal')) {
            $tanggal = Carbon::parse(
                $request->input('tanggal')
            )->startOfDay();
        } elseif ($jadwal) {
            $tanggal = Carbon::parse(
                $jadwal->jadwal->tanggal
            )->startOfDay();
        } else {
            $tanggal = Carbon::today();
        }

        if ($jadwal) {
            abort_unless(
                Carbon::parse($jadwal->jadwal->tanggal)->isSameDay($tanggal),
                422,
                'Jadwal tidak sesuai dengan tanggal pemeriksaan.'
            );
        }

        // Tidak boleh menyimpan pemeriksaan pada tanggal lampau.
        $this->pastikanTanggalBukanLampau($tanggal);

        $data = $this->validasi($request);

        $data['tgl_pemeriksaan'] = $tanggal->toDateString();
        $data['id_jadwal_pemeriksaan'] = $jadwal?->id_jadwal_pemeriksaan;

        [$data, $risiko, $hpl] = $this->hitungHasil(
            $ibu,
            $data,
            $tanggal
        );

        $pemeriksaan = DB::transaction(function () use (
            $ibu,
            $data,
            $hpl,
            $tanggal
        ) {
            $ada = $this->pemeriksaanPadaTanggalUntukIbu(
                $ibu,
                $tanggal,
                true
            );

            abort_if(
                $ada,
                409,
                'Ibu sudah diperiksa pada tanggal tersebut. Gunakan tombol Edit.'
            );

            $pemeriksaan = PemeriksaanIbu::create([
                ...$data,
                'ibu_id' => $ibu->id,
                'id_bidan' => Auth::user()->bidan->id,
            ]);

            $this->catatLog(
                $pemeriksaan,
                'buat',
                null,
                $pemeriksaan->only(self::KOLOM_LOG)
            );

            $this->perbaruiHpl($ibu, $hpl);

            return $pemeriksaan;
        });

        if ($risiko['tingkat_risiko'] === 'tinggi') {
            $this->notifikasiRisikoService->kirimRisikoIbu(
                $ibu,
                $risiko,
                $pemeriksaan->id
            );
        }

        return redirect()
            ->route('bidan.pemeriksaan-ibu.index', array_filter([
                'jadwal_pemeriksaan' => $jadwal?->id_jadwal_pemeriksaan,
                'tanggal' => $tanggal->toDateString(),
            ]))
            ->with('success', 'Pemeriksaan ibu hamil berhasil disimpan.');
    }

    /**
     * Form edit pemeriksaan.
     */
    public function edit(Ibu $ibu, PemeriksaanIbu $pemeriksaan)
    {
        $this->pastikanWilayahBidan($ibu);
        $this->pastikanPemeriksaanMilikIbu($ibu, $pemeriksaan);

        // Pemeriksaan tanggal lampau tidak boleh diedit.
        $this->pastikanPemeriksaanBukanLampau($pemeriksaan);

        $pemeriksaan->load('jadwalPemeriksaan.jadwal');

        return $this->tampilkanForm(
            $ibu,
            $pemeriksaan,
            $pemeriksaan->jadwalPemeriksaan,
            Carbon::parse($pemeriksaan->tgl_pemeriksaan)->startOfDay()
        );
    }

    /**
     * Update pemeriksaan dan simpan log perubahan.
     */
    public function update(
        Request $request,
        Ibu $ibu,
        PemeriksaanIbu $pemeriksaan
    ) {
        $this->pastikanWilayahBidan($ibu);
        $this->pastikanPemeriksaanMilikIbu($ibu, $pemeriksaan);

        // Pemeriksaan tanggal lampau tidak boleh diubah.
        $this->pastikanPemeriksaanBukanLampau($pemeriksaan);

        $data = $this->validasi($request);

        // Tanggal pemeriksaan tetap menggunakan tanggal aslinya.
        $tanggal = Carbon::parse(
            $pemeriksaan->tgl_pemeriksaan
        )->startOfDay();

        $data['tgl_pemeriksaan'] = $tanggal->toDateString();

        [$data, $risiko, $hpl] = $this->hitungHasil(
            $ibu,
            $data,
            $tanggal
        );

        $risikoSebelumnya = $pemeriksaan->tingkat_risiko;

        DB::transaction(function () use (
            $pemeriksaan,
            $ibu,
            $data,
            $hpl
        ) {
            $dataLama = $pemeriksaan->only(self::KOLOM_LOG);

            $pemeriksaan->update($data);

            $this->perbaruiHpl($ibu, $hpl);

            $this->catatLog(
                $pemeriksaan,
                'ubah',
                $dataLama,
                $pemeriksaan->fresh()->only(self::KOLOM_LOG)
            );
        });

        // Notifikasi hanya dikirim jika risiko berubah menjadi tinggi.
        if (
            $risikoSebelumnya !== 'tinggi'
            && $risiko['tingkat_risiko'] === 'tinggi'
        ) {
            $this->notifikasiRisikoService->kirimRisikoIbu(
                $ibu,
                $risiko,
                $pemeriksaan->id
            );
        }

        return redirect()
            ->route('bidan.pemeriksaan-ibu.index', array_filter([
                'jadwal_pemeriksaan' => $pemeriksaan->id_jadwal_pemeriksaan,
                'tanggal' => $tanggal->toDateString(),
            ]))
            ->with('success', 'Pemeriksaan ibu hamil berhasil diperbarui.');
    }

    /**
     * Menampilkan formulir pemeriksaan.
     */
    private function tampilkanForm(
        Ibu $ibu,
        ?PemeriksaanIbu $pemeriksaan,
        ?JadwalPemeriksaan $jadwal,
        Carbon $tanggal
    ) {
        $totalHari = $this->pemeriksaanIbuService
            ->hitungUsiaKehamilanDalamHari($ibu, $tanggal);

        return view('bidan.pemeriksaan-ibu.form', [
            'ibu' => $ibu->load('user'),
            'pemeriksaan' => $pemeriksaan,
            'tanggalPemeriksaan' => $tanggal,
            'usiaKehamilan' => intdiv($totalHari, 7),
            'usiaKehamilanTampilan' => $this->pemeriksaanIbuService
                ->formatUsiaKehamilan($totalHari),
            'jadwalPemeriksaanId' => $jadwal?->id_jadwal_pemeriksaan,
            'jenisKegiatan' => $jadwal?->jadwal?->jenis_kegiatan,
        ]);
    }

    /**
     * Mengambil jadwal Bidan berdasarkan tanggal.
     */
    private function jadwalPadaTanggal(
        Carbon $tanggal,
        int $idBidan
    ): Collection {
        return JadwalPemeriksaan::with('jadwal')
            ->where('id_bidan', $idBidan)
            ->whereHas('jadwal', function ($q) use ($tanggal) {
                $q->whereDate(
                    'tanggal',
                    $tanggal->toDateString()
                );
            })
            ->get()
            ->sortBy(fn ($item) => $item->jadwal->waktu)
            ->values();
    }

    /**
     * Pemeriksaan ibu pada tanggal tertentu.
     */
    private function pemeriksaanPadaTanggalUntukIbu(
        Ibu $ibu,
        Carbon $tanggal,
        bool $lock = false
    ): ?PemeriksaanIbu {
        $query = PemeriksaanIbu::where('ibu_id', $ibu->id)
            ->whereDate(
                'tgl_pemeriksaan',
                $tanggal->toDateString()
            )
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Menghitung usia kehamilan, risiko, dan HPL.
     */
    private function hitungHasil(
        Ibu $ibu,
        array $data,
        Carbon $tanggal
    ): array {
        $usia = intdiv(
            $this->pemeriksaanIbuService
                ->hitungUsiaKehamilanDalamHari($ibu, $tanggal),
            7
        );

        $data['usia_kehamilan'] = $usia;

        $risiko = $this->pemeriksaanIbuService
            ->hitungRisiko($ibu, $data);

        $hpl = $this->pemeriksaanIbuService
            ->hitungHpl($usia, $tanggal);

        $data['skor_risiko'] = $risiko['skor_risiko'];
        $data['tingkat_risiko'] = $risiko['tingkat_risiko'];
        $data['faktor_risiko'] = implode(
            '; ',
            $risiko['kode_faktor']
        );

        $data['status_kesehatan'] =
            $risiko['tingkat_risiko'] === 'tinggi'
                ? PemeriksaanIbu::PERLU_PERHATIAN
                : PemeriksaanIbu::NORMAL;

        return [$data, $risiko, $hpl];
    }

    /**
     * Memperbarui HPL ibu.
     */
    private function perbaruiHpl(Ibu $ibu, Carbon $hpl): void
    {
        DB::table('ibu')
            ->where('id', $ibu->id)
            ->update([
                'hpl' => $hpl->toDateString(),
                'updated_at' => now(),
            ]);
    }

    /**
     * Validasi data pemeriksaan.
     */
    private function validasi(Request $request): array
    {
        return $request->validate(
            [
                'berat_badan' => ['required', 'numeric', 'between:20,250'],
                'tinggi_badan' => ['required', 'numeric', 'between:100,220'],
                'lila' => ['required', 'numeric', 'between:10,60'],
                'hb' => ['required', 'numeric', 'between:3,25'],
                'tekanan_sistolik' => ['required', 'integer', 'between:50,250'],
                'tekanan_diastolik' => ['required', 'integer', 'between:30,160'],
                'proteinuria' => ['required', 'in:negatif,+,+1,+2,+3,+4,1+,2+,3+,4+'],
                'gejala_berat' => ['required', 'boolean'],
            ],
            [
                'berat_badan.between' => 'Berat badan harus antara 20 sampai 250 kg.',
            ]
        );
    }

    /**
     * Memastikan ibu berada di wilayah kerja Bidan.
     */
    private function pastikanWilayahBidan(Ibu $ibu): void
    {
        $bidan = Auth::user()->bidan;

        abort_unless(
            $bidan
            && (int) $ibu->wilayah_kerja_id === (int) $bidan->wilayah_kerja_id,
            403,
            'Ibu tidak berada dalam wilayah kerja Anda.'
        );
    }

    /**
     * Memastikan pemeriksaan memang milik ibu tersebut.
     */
    private function pastikanPemeriksaanMilikIbu(
        Ibu $ibu,
        PemeriksaanIbu $pemeriksaan
    ): void {
        abort_unless(
            (int) $pemeriksaan->ibu_id === (int) $ibu->id,
            404
        );
    }

    /**
     * Memastikan tanggal pemeriksaan bukan tanggal lampau.
     */
    private function pastikanTanggalBukanLampau(Carbon $tanggal): void
    {
        abort_if(
            $tanggal->copy()->startOfDay()->lt(today()),
            403,
            'Pemeriksaan tanggal sebelumnya hanya dapat dilihat sebagai riwayat.'
        );
    }

    /**
     * Memastikan pemeriksaan tidak berasal dari tanggal lampau.
     */
    private function pastikanPemeriksaanBukanLampau(
        PemeriksaanIbu $pemeriksaan
    ): void {
        $tanggalPemeriksaan = Carbon::parse(
            $pemeriksaan->tgl_pemeriksaan
        )->startOfDay();

        $this->pastikanTanggalBukanLampau($tanggalPemeriksaan);
    }

    /**
     * Mencatat perubahan pemeriksaan.
     */
    private function catatLog(
        PemeriksaanIbu $pemeriksaan,
        string $aksi,
        ?array $dataLama,
        ?array $dataBaru
    ): void {
        LogPerubahanPemeriksaan::create([
            'pemeriksaan_ibu_id' => $pemeriksaan->id,
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
        ]);
    }
}
