<?php

namespace App\Http\Controllers\Bidan;

use App\Models\JadwalPemeriksaan;
use App\Http\Controllers\Controller;
use App\Models\Ibu;
use App\Models\PemeriksaanIbu;
use App\Models\LogPerubahanPemeriksaan;
use App\Services\NotifikasiRisikoService;
use App\Services\PemeriksaanIbuService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PemeriksaanIbuController extends Controller
{
    public function __construct(
        protected PemeriksaanIbuService $pemeriksaanIbuService,
        protected NotifikasiRisikoService $notifikasiRisikoService
    ) {}

    /**
     * Daftar ibu hamil di wilayah kerja bidan.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $bidan = $user->bidan;

        abort_unless($bidan, 403, 'Akun bidan tidak ditemukan.');

        $query = Ibu::query()
            ->with(['user', 'wilayahKerja'])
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

        $ibu = $query
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('bidan.pemeriksaan-ibu.index', compact('ibu'));
    }

    /**
     * Detail ibu hamil khusus halaman Bidan.
     */
    public function show(Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        $ibu->load([
            'user',
            'wilayahKerja',
            'anak',
        ]);

        $riwayatPemeriksaanIbu = PemeriksaanIbu::where('ibu_id', $ibu->id)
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
     * Detail status risiko kehamilan khusus halaman Bidan.
     */
    public function status(Ibu $ibu)
    {
        $this->pastikanWilayahBidan($ibu);

        $ibu->load('user');

        $pemeriksaan = PemeriksaanIbu::where('ibu_id', $ibu->id)
            ->orderByDesc('tgl_pemeriksaan')
            ->orderByDesc('id')
            ->first();

        if (!$pemeriksaan) {
            return redirect()
                ->route('bidan.pemeriksaan-ibu.show', $ibu->id)
                ->with('warning', 'Belum ada data pemeriksaan ibu hamil.');
        }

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

    abort_unless($ibu->sedangHamil(), 422, 'Ibu tidak sedang hamil.');

    // Jadwal bersifat opsional.
    $jadwal = $request->filled('jadwal_pemeriksaan')
        ? $this->ambilJadwalPemeriksaan($request->query('jadwal_pemeriksaan'))
        : null;

    // Jika menggunakan jadwal, gunakan tanggal jadwal.
    // Jika tanpa jadwal, gunakan tanggal hari ini.
    $tanggalPemeriksaan = $jadwal
        ? Carbon::parse($jadwal->jadwal->tanggal)->startOfDay()
        : Carbon::today()->startOfDay();

    $cekPemeriksaan = PemeriksaanIbu::where('ibu_id', $ibu->id);

    if ($jadwal) {
        // Satu jadwal hanya boleh digunakan sekali untuk ibu yang sama.
        $cekPemeriksaan->where(
            'id_jadwal_pemeriksaan',
            $jadwal->id_jadwal_pemeriksaan
        );
    } else {
        // Tanpa jadwal, maksimal satu pemeriksaan per ibu per hari.
        $cekPemeriksaan
            ->whereNull('id_jadwal_pemeriksaan')
            ->whereDate('tgl_pemeriksaan', $tanggalPemeriksaan);
    }

    if ($cekPemeriksaan->exists()) {
        return redirect()
            ->route('bidan.pemeriksaan-ibu.index', $jadwal ? [
                'jadwal_pemeriksaan' => $jadwal->id_jadwal_pemeriksaan
            ] : [])
            ->with('warning', 'Ibu sudah diperiksa pada jadwal atau tanggal tersebut.');
    }

    $totalHari = $this->pemeriksaanIbuService
        ->hitungUsiaKehamilanDalamHari($ibu, $tanggalPemeriksaan);

    $usiaKehamilan = intdiv($totalHari, 7);

    $usiaKehamilanTampilan = $this->pemeriksaanIbuService
        ->formatUsiaKehamilan($totalHari);

    return view('bidan.pemeriksaan-ibu.form', [
        'ibu' => $ibu->load('user'),
        'pemeriksaan' => null,
        'tanggalPemeriksaan' => $tanggalPemeriksaan,
        'usiaKehamilan' => $usiaKehamilan,
        'usiaKehamilanTampilan' => $usiaKehamilanTampilan,
        'jadwalPemeriksaanId' => $jadwal?->id_jadwal_pemeriksaan,
    ]);
}


    /**
     * Simpan pemeriksaan baru.
     */

public function store(Request $request, Ibu $ibu)
{
    $this->pastikanWilayahBidan($ibu);

    abort_unless($ibu->sedangHamil(), 422, 'Ibu tidak sedang hamil.');

    // Jadwal bersifat opsional.
    $jadwal = $request->filled('id_jadwal_pemeriksaan')
        ? $this->ambilJadwalPemeriksaan($request->input('id_jadwal_pemeriksaan'))
        : null;

    $data = $this->validasi($request);

    // Gunakan tanggal jadwal atau tanggal hari ini.
    $tanggal = $jadwal
        ? Carbon::parse($jadwal->jadwal->tanggal)->startOfDay()
        : Carbon::today()->startOfDay();

    $data['tgl_pemeriksaan'] = $tanggal->toDateString();
    $data['id_jadwal_pemeriksaan'] = $jadwal?->id_jadwal_pemeriksaan;

    $totalHari = $this->pemeriksaanIbuService
        ->hitungUsiaKehamilanDalamHari($ibu, $tanggal);

    $usiaKehamilan = intdiv($totalHari, 7);

    $data['usia_kehamilan'] = $usiaKehamilan;

    $risiko = $this->pemeriksaanIbuService
        ->hitungRisiko($ibu, $data);

    $hpl = $this->pemeriksaanIbuService
        ->hitungHpl($usiaKehamilan, $tanggal);

    $pemeriksaan = DB::transaction(function () use (
        $ibu,
        $data,
        $risiko,
        $hpl,
        $jadwal,
        $tanggal,
    ) {
        $cekPemeriksaan = PemeriksaanIbu::where('ibu_id', $ibu->id);

        if ($jadwal) {
            // Cek berdasarkan ID jadwal.
            $cekPemeriksaan->where(
                'id_jadwal_pemeriksaan',
                $jadwal->id_jadwal_pemeriksaan
            );
        } else {
            // Cek pemeriksaan tanpa jadwal pada tanggal yang sama.
            $cekPemeriksaan
                ->whereNull('id_jadwal_pemeriksaan')
                ->whereDate('tgl_pemeriksaan', $tanggal);
        }

        abort_if(
            $cekPemeriksaan->lockForUpdate()->exists(),
            409,
            'Ibu sudah memiliki pemeriksaan pada jadwal atau tanggal tersebut.'
        );

        $dataBaru = [
            ...$data,
            'ibu_id' => $ibu->id,
            'id_bidan' => Auth::user()->bidan->id,
            'skor_risiko' => $risiko['skor_risiko'],
            'tingkat_risiko' => $risiko['tingkat_risiko'],
            'faktor_risiko' => implode('; ', $risiko['faktor_risiko']),
            'status_kesehatan' => $risiko['tingkat_risiko'] === 'tinggi'
                ? PemeriksaanIbu::PERLU_PERHATIAN
                : PemeriksaanIbu::NORMAL,
        ];

        $pemeriksaan = PemeriksaanIbu::create($dataBaru);

        $this->catatLog(
            $pemeriksaan,
            'buat',
            null,
            $pemeriksaan->only([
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
                'keluhan',
                'kondisi_kehamilan',
                'skor_risiko',
                'tingkat_risiko',
                'faktor_risiko',
                'status_kesehatan',
            ])
        );

        DB::table('ibu')
            ->where('id', $ibu->id)
            ->update([
                'hpl' => $hpl->toDateString(),
                'updated_at' => now(),
            ]);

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
        ->route('bidan.pemeriksaan-ibu.show', $ibu->id)
        ->with('success', 'Pemeriksaan ibu hamil berhasil disimpan.');
}



    private function ambilJadwalPemeriksaan($id): JadwalPemeriksaan
{
    abort_if(blank($id), 422, 'ID jadwal pemeriksaan tidak ditemukan.');

    $bidan = Auth::user()->bidan;

    abort_unless($bidan, 403, 'Akun bidan tidak ditemukan.');

    $jadwal = JadwalPemeriksaan::with('jadwal')
        ->findOrFail($id);

    abort_unless(
        (int) $jadwal->id_bidan === (int) $bidan->id,
        403,
        'Jadwal bukan milik Anda.'
    );

    abort_unless(
        $jadwal->jadwal &&
        Carbon::parse($jadwal->jadwal->tanggal)->toDateString()
            === Carbon::today()->toDateString(),
        403,
        'Pemeriksaan hanya dapat diinput pada tanggal pelaksanaan jadwal.'
    );

    return $jadwal;
}
    /**
     * Form edit pemeriksaan.
     */
   
public function edit(Ibu $ibu, PemeriksaanIbu $pemeriksaan)
{
    $this->pastikanWilayahBidan($ibu);
    $this->pastikanPemeriksaanMilikIbu($ibu, $pemeriksaan);
    $this->pastikanPemeriksaanHariIni($pemeriksaan);

    $tanggalPemeriksaan = Carbon::parse($pemeriksaan->tgl_pemeriksaan);

    $totalHari = $this->pemeriksaanIbuService
        ->hitungUsiaKehamilanDalamHari($ibu, $tanggalPemeriksaan);

    $usiaKehamilan = intdiv($totalHari, 7);

    $usiaKehamilanTampilan = $this->pemeriksaanIbuService
        ->formatUsiaKehamilan($totalHari);

    return view('bidan.pemeriksaan-ibu.form', [
        'ibu' => $ibu->load('user'),
        'pemeriksaan' => $pemeriksaan,
        'tanggalPemeriksaan' => $tanggalPemeriksaan,
        'usiaKehamilan' => $usiaKehamilan,
        'usiaKehamilanTampilan' => $usiaKehamilanTampilan,
    ]);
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
        $this->pastikanPemeriksaanHariIni($pemeriksaan);

        $data = $this->validasi($request);

        $tanggal = Carbon::parse($pemeriksaan->tgl_pemeriksaan);

        $data['tgl_pemeriksaan'] = $tanggal->toDateString();

       $totalHari = $this->pemeriksaanIbuService
    ->hitungUsiaKehamilanDalamHari($ibu, $tanggal);

        $usiaKehamilan = intdiv($totalHari, 7);
                $data['usia_kehamilan'] = $usiaKehamilan;

        $risiko = $this->pemeriksaanIbuService
            ->hitungRisiko($ibu, $data);

        $hpl = $this->pemeriksaanIbuService
            ->hitungHpl($usiaKehamilan, $tanggal);

        // Simpan tingkat risiko sebelum pemeriksaan diperbarui.
        $risikoSebelumnya = $pemeriksaan->tingkat_risiko;

        $kolom = [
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
            'keluhan',
            'kondisi_kehamilan',
            'skor_risiko',
            'tingkat_risiko',
            'faktor_risiko',
            'status_kesehatan',
        ];

        $dataBaru = [
            ...$data,
            'skor_risiko' => $risiko['skor_risiko'],
            'tingkat_risiko' => $risiko['tingkat_risiko'],
            'faktor_risiko' => implode('; ', $risiko['faktor_risiko']),
            'status_kesehatan' => $risiko['tingkat_risiko'] === 'tinggi'
                ? PemeriksaanIbu::PERLU_PERHATIAN
                : PemeriksaanIbu::NORMAL,
        ];

        DB::transaction(function () use (
            $pemeriksaan,
            $ibu,
            $dataBaru,
            $kolom,
            $hpl
        ) {
            $dataLama = $pemeriksaan->only($kolom);

            $pemeriksaan->update($dataBaru);

            DB::table('ibu')
                ->where('id', $ibu->id)
                ->update([
                    'hpl' => $hpl->toDateString(),
                    'updated_at' => now(),
                ]);

            $this->catatLog(
                $pemeriksaan,
                'ubah',
                $dataLama,
                $pemeriksaan->fresh()->only($kolom)
            );
        });

        // Hanya kirim jika risiko berubah menjadi tinggi.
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
    ->route('bidan.pemeriksaan-ibu.show', $ibu->id)
    ->with('success', 'Pemeriksaan ibu hamil berhasil diperbarui.');
    }

    /**
     * Validasi input pemeriksaan.
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'berat_badan' => ['required', 'numeric', 'between:20,250'],
            'tinggi_badan' => ['required', 'numeric', 'between:100,220'],
            'lila' => ['required', 'numeric', 'between:10,60'],
            'hb' => ['required', 'numeric', 'between:3,25'],
            'tekanan_sistolik' => ['required', 'integer', 'between:50,250'],
            'tekanan_diastolik' => ['required', 'integer', 'between:30,160'],
            'proteinuria' => ['required', 'in:negatif,+,1+,2+,3+,4+'],
            'gejala_berat' => ['required', 'boolean'],
            'keluhan' => ['nullable', 'string', 'max:2000'],
            'kondisi_kehamilan' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * Pastikan bidan hanya mengakses ibu dalam wilayah kerjanya.
     */
    private function pastikanWilayahBidan(Ibu $ibu): void
    {
        $bidan = Auth::user()->bidan;

        abort_unless(
            $bidan &&
            (int) $ibu->wilayah_kerja_id === (int) $bidan->wilayah_kerja_id,
            403,
            'Ibu tidak berada dalam wilayah kerja Anda.'
        );
    }

    /**
     * Pastikan pemeriksaan benar-benar milik ibu tersebut.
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
     * Pastikan pemeriksaan yang diedit adalah pemeriksaan hari ini.
     */
    private function pastikanPemeriksaanHariIni(
        PemeriksaanIbu $pemeriksaan
    ): void {
        abort_unless(
            Carbon::parse($pemeriksaan->tgl_pemeriksaan)->toDateString()
                === Carbon::today()->toDateString(),
            403,
            'Pemeriksaan tanggal sebelumnya hanya dapat dilihat sebagai riwayat.'
        );
    }

    /**
     * Simpan riwayat perubahan.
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
