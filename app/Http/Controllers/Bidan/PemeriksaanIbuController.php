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
use Illuminate\Database\Eloquent\Builder;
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
     * Daftar ibu hamil di wilayah kerja bidan.
     */
    public function index(Request $request)
    {
        $bidan = Auth::user()->bidan;

        abort_unless($bidan, 403, 'Akun bidan tidak ditemukan.');

        // Jadwal yang sedang berlangsung (hari ini), dipilih otomatis.
        $jadwalHariIni = $this->jadwalHariIni();

        $jadwalAktif = $jadwalHariIni->firstWhere(
            'id_jadwal_pemeriksaan',
            (int) $request->query('jadwal_pemeriksaan')
        ) ?? $jadwalHariIni->first();

        // Data seluruh ibu hamil yang terdaftar di wilayah kerja Bidan.
        $ibuTerdaftar = Ibu::query()
            ->with('user')
            ->where('wilayah_kerja_id', $bidan->wilayah_kerja_id)
            ->where('status_kehamilan', 'hamil')
            ->get();

        // Hitung ibu yang sudah dan belum diperiksa pada jadwal aktif.
        $jumlahKedatangan = null;
        $jumlahBelumDiperiksa = null;
        $ibuBelumDiperiksa = collect();

        if ($jadwalAktif) {
            $ibuSudahDiperiksaIds = PemeriksaanIbu::query()
                ->whereIn('ibu_id', $ibuTerdaftar->pluck('id'))
                ->where(function ($q) use ($jadwalAktif) {
                    $q->where(
                        'id_jadwal_pemeriksaan',
                        $jadwalAktif->id_jadwal_pemeriksaan
                    )->orWhere(function ($lama) {
                        $lama->whereNull('id_jadwal_pemeriksaan')
                            ->whereDate('tgl_pemeriksaan', today());
                    });
                })
                ->distinct()
                ->pluck('ibu_id');

            $jumlahKedatangan = $ibuSudahDiperiksaIds->count();

            $ibuBelumDiperiksa = $ibuTerdaftar
                ->whereNotIn('id', $ibuSudahDiperiksaIds)
                ->values();

            $jumlahBelumDiperiksa = $ibuBelumDiperiksa->count();
        }

        $query = Ibu::query()
            ->with([
                'user',
                'wilayahKerja',
                'pemeriksaanIbu' => fn ($q) => $q
                    ->orderByDesc('tgl_pemeriksaan')
                    ->orderByDesc('id'),
            ])
            ->where('wilayah_kerja_id', $bidan->wilayah_kerja_id)
            ->where('status_kehamilan', 'hamil');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('risiko')) {
            $query->whereHas('pemeriksaanIbu', function ($q) use ($request) {
                $q->where('tingkat_risiko', $request->risiko)
                    ->whereRaw('tgl_pemeriksaan = (
                        SELECT MAX(pi2.tgl_pemeriksaan)
                        FROM pemeriksaan_ibu AS pi2
                        WHERE pi2.ibu_id = ibu.id
                    )');
            });
        }

        $periode = (string) $request->query('periode');

        if (preg_match('/^(\d{4})-(\d{2})$/', $periode, $cocok)) {
            $query->whereHas('pemeriksaanIbu', function ($q) use ($cocok) {
                $q->whereYear('tgl_pemeriksaan', $cocok[1])
                    ->whereMonth('tgl_pemeriksaan', $cocok[2]);
            });
        }

        $periodes = PemeriksaanIbu::whereHas('ibu', function ($q) use ($bidan) {
                $q->where('wilayah_kerja_id', $bidan->wilayah_kerja_id);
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
            'ibuBelumDiperiksa'
        ));
    }

    /**
     * Detail ibu hamil.
     */
    public function show(Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        $ibu->load(['user', 'wilayahKerja', 'anak']);

        $riwayatPemeriksaanIbu = PemeriksaanIbu::with(['jadwalPemeriksaan.jadwal', 'jadwalPemeriksaan.bidan.user'])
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

        return view('bidan.pemeriksaan-ibu.status', compact('ibu', 'pemeriksaan'));
    }

    /**
     * Form pemeriksaan baru. Bisa input tiap hari; jika ada jadwal hari ini dapat ditautkan.
     */
    public function create(Request $request, Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        abort_unless($ibu->sedangHamil(), 422, 'Ibu tidak sedang hamil.');

        $jadwal = null;
        if ($request->filled('jadwal_pemeriksaan')) {
            $jadwal = $this->ambilJadwalPemeriksaan($request->query('jadwal_pemeriksaan'));
        } else {
            $jadwalHariIni = $this->jadwalHariIni();
            if ($jadwalHariIni->count() === 1) {
                $jadwal = $jadwalHariIni->first();
            }
        }

        $pemeriksaanHariIni = $this->pemeriksaanHariIniUntukIbu($ibu);
        if ($pemeriksaanHariIni) {
            return redirect()
                ->route('bidan.pemeriksaan-ibu.edit', [$ibu->id, $pemeriksaanHariIni->id])
                ->with('warning', 'Pemeriksaan hari ini sudah ada. Silakan edit data.');
        }

        if ($ibu->usia_kehamilan === null || !$ibu->tanggal_pemeriksaan_awal) {
            return redirect()
                ->route('bidan.pemeriksaan-ibu.index')
                ->with('warning', 'Data awal kehamilan ibu belum lengkap. Hubungi Admin.');
        }

        return $this->tampilkanForm($ibu, null, $jadwal, Carbon::today());
    }

    /**
     * Simpan pemeriksaan baru.
     */
    public function store(Request $request, Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        abort_unless($ibu->sedangHamil(), 422, 'Ibu tidak sedang hamil.');

        $jadwal = null;
        if ($request->filled('id_jadwal_pemeriksaan')) {
            $jadwal = $this->ambilJadwalPemeriksaan($request->input('id_jadwal_pemeriksaan'));
        } else {
            $jadwalHariIni = $this->jadwalHariIni();
            if ($jadwalHariIni->count() === 1) {
                $jadwal = $jadwalHariIni->first();
            }
        }

        $data = $this->validasi($request);

        $tanggal = Carbon::today();

        $data['tgl_pemeriksaan'] = $tanggal->toDateString();
        $data['id_jadwal_pemeriksaan'] = $jadwal?->id_jadwal_pemeriksaan;

        [$data, $risiko, $hpl] = $this->hitungHasil($ibu, $data, $tanggal);

        $pemeriksaan = DB::transaction(function () use ($ibu, $data, $hpl) {
            $ada = $this->pemeriksaanHariIniUntukIbu($ibu, true);
            abort_if($ada, 409, 'Ibu sudah diperiksa hari ini. Gunakan tombol Edit.');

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
            $this->notifikasiRisikoService->kirimRisikoIbu($ibu, $risiko, $pemeriksaan->id);
        }

        return redirect()
            ->route('bidan.pemeriksaan-ibu.index', array_filter([
                'jadwal_pemeriksaan' => $jadwal?->id_jadwal_pemeriksaan,
            ]))
            ->with('success', 'Pemeriksaan ibu hamil berhasil disimpan.');
    }

    /**
     * Form edit pemeriksaan (hanya di hari yang sama).
     */
    public function edit(Ibu $ibu, PemeriksaanIbu $pemeriksaan)
    {
        $this->pastikanWilayahBidan($ibu);
        $this->pastikanPemeriksaanMilikIbu($ibu, $pemeriksaan);
        $this->pastikanPemeriksaanHariIni($pemeriksaan);

        $pemeriksaan->load('jadwalPemeriksaan.jadwal');

        return $this->tampilkanForm(
            $ibu,
            $pemeriksaan,
            $pemeriksaan->jadwalPemeriksaan,
            Carbon::parse($pemeriksaan->tgl_pemeriksaan)
        );
    }

    /**
     * Update pemeriksaan dan simpan log perubahan.
     */
    public function update(Request $request, Ibu $ibu, PemeriksaanIbu $pemeriksaan)
    {
        $this->pastikanWilayahBidan($ibu);
        $this->pastikanPemeriksaanMilikIbu($ibu, $pemeriksaan);
        $this->pastikanPemeriksaanHariIni($pemeriksaan);

        $data = $this->validasi($request);

        $tanggal = Carbon::parse($pemeriksaan->tgl_pemeriksaan);
        $data['tgl_pemeriksaan'] = $tanggal->toDateString();

        [$data, $risiko, $hpl] = $this->hitungHasil($ibu, $data, $tanggal);

        $risikoSebelumnya = $pemeriksaan->tingkat_risiko;

        DB::transaction(function () use ($pemeriksaan, $ibu, $data, $hpl) {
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

        // Hanya kirim jika risiko berubah menjadi tinggi.
        if ($risikoSebelumnya !== 'tinggi' && $risiko['tingkat_risiko'] === 'tinggi') {
            $this->notifikasiRisikoService->kirimRisikoIbu($ibu, $risiko, $pemeriksaan->id);
        }

        return redirect()
            ->route('bidan.pemeriksaan-ibu.index', array_filter([
                'jadwal_pemeriksaan' => $pemeriksaan->id_jadwal_pemeriksaan,
            ]))
            ->with('success', 'Pemeriksaan ibu hamil berhasil diperbarui.');
    }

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
     * Semua jadwal pemeriksaan milik bidan ini untuk hari ini.
     */
    private function jadwalHariIni(): Collection
    {
        return JadwalPemeriksaan::with('jadwal')
            ->where('id_bidan', Auth::user()->bidan->id)
            ->whereHas('jadwal', fn ($q) => $q->whereDate('tanggal', today()))
            ->get()
            ->sortBy(fn ($item) => $item->jadwal->waktu)
            ->values();
    }

    /**
     * Pemeriksaan ibu pada jadwal ini, termasuk data lama tanpa jadwal di hari yang sama.
     */
    private function pemeriksaanPadaJadwal(Ibu $ibu, JadwalPemeriksaan $jadwal): Builder
    {
        return PemeriksaanIbu::where('ibu_id', $ibu->id)
            ->where(function ($q) use ($jadwal) {
                $q->where('id_jadwal_pemeriksaan', $jadwal->id_jadwal_pemeriksaan)
                    ->orWhere(function ($lama) {
                        $lama->whereNull('id_jadwal_pemeriksaan')
                            ->whereDate('tgl_pemeriksaan', today());
                    });
            });
    }

    private function pemeriksaanHariIniUntukIbu(Ibu $ibu, bool $lock = false): ?PemeriksaanIbu
    {
        $query = PemeriksaanIbu::where('ibu_id', $ibu->id)
            ->whereDate('tgl_pemeriksaan', today())
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function ambilJadwalPemeriksaan($id): JadwalPemeriksaan
    {
        abort_if(blank($id), 422, 'ID jadwal pemeriksaan tidak ditemukan.');

        $bidan = Auth::user()->bidan;

        abort_unless($bidan, 403, 'Akun bidan tidak ditemukan.');

        $jadwal = JadwalPemeriksaan::with('jadwal')->findOrFail($id);

        abort_unless(
            (int) $jadwal->id_bidan === (int) $bidan->id,
            403,
            'Jadwal bukan milik Anda.'
        );

        abort_unless(
            $jadwal->jadwal && Carbon::parse($jadwal->jadwal->tanggal)->isToday(),
            403,
            'Pemeriksaan hanya dapat diinput pada tanggal pelaksanaan jadwal.'
        );

        return $jadwal;
    }

    private function hitungHasil(Ibu $ibu, array $data, Carbon $tanggal): array
    {
        $usia = intdiv(
            $this->pemeriksaanIbuService->hitungUsiaKehamilanDalamHari($ibu, $tanggal),
            7
        );

        $data['usia_kehamilan'] = $usia;

        $risiko = $this->pemeriksaanIbuService->hitungRisiko($ibu, $data);
        $hpl = $this->pemeriksaanIbuService->hitungHpl($usia, $tanggal);

        $data['skor_risiko'] = $risiko['skor_risiko'];
        $data['tingkat_risiko'] = $risiko['tingkat_risiko'];
        $data['faktor_risiko'] = implode('; ', $risiko['kode_faktor']);
        $data['status_kesehatan'] = $risiko['tingkat_risiko'] === 'tinggi'
            ? PemeriksaanIbu::PERLU_PERHATIAN
            : PemeriksaanIbu::NORMAL;

        return [$data, $risiko, $hpl];
    }

    private function perbaruiHpl(Ibu $ibu, Carbon $hpl): void
    {
        DB::table('ibu')
            ->where('id', $ibu->id)
            ->update([
                'hpl' => $hpl->toDateString(),
                'updated_at' => now(),
            ]);
    }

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

    private function pastikanWilayahBidan(Ibu $ibu): void
    {
        $bidan = Auth::user()->bidan;

        abort_unless(
            $bidan && (int) $ibu->wilayah_kerja_id === (int) $bidan->wilayah_kerja_id,
            403,
            'Ibu tidak berada dalam wilayah kerja Anda.'
        );
    }

    private function pastikanPemeriksaanMilikIbu(Ibu $ibu, PemeriksaanIbu $pemeriksaan): void
    {
        abort_unless((int) $pemeriksaan->ibu_id === (int) $ibu->id, 404);
    }

    private function pastikanPemeriksaanHariIni(PemeriksaanIbu $pemeriksaan): void
    {
        abort_unless(
            Carbon::parse($pemeriksaan->tgl_pemeriksaan)->isToday(),
            403,
            'Pemeriksaan tanggal sebelumnya hanya dapat dilihat sebagai riwayat.'
        );
    }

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