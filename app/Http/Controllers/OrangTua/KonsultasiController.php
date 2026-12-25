<?php

namespace App\Http\Controllers\OrangTua;

use App\Notifications\SikiaNotification;
use App\Http\Controllers\Controller;
use App\Models\Bidan;
use App\Models\Ibu;
use App\Models\Konsultasi;
use App\Models\PesanKonsultasi;
use App\Models\SesiKonsultasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonsultasiController extends Controller
{
    /**
     * Mengambil profil Ibu yang sedang login.
     */
    private function ibuLogin(): Ibu
    {
        $ibu = Auth::user()?->ibu;

        abort_if(
            ! $ibu,
            403,
            'Profil Ibu tidak ditemukan.'
        );

        return $ibu;
    }

    /**
     * Memisahkan pesan hari sebelumnya ke riwayat (sesi selesai)
     * agar chat aktif hanya menampilkan percakapan hari ini.
     */
    private function arsipkanSesiLewatTengahMalam(Ibu $ibu): void
    {
        $query = SesiKonsultasi::query()
            ->where('status', 'aktif')
            ->where(function ($q) {
                $q->whereDate('created_at', '<', today())
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('dibalas_at')
                            ->whereDate('dibalas_at', '<', today());
                    })
                    ->orWhereHas('pesan', function ($pesan) {
                        $pesan->whereDate('created_at', '<', today());
                    });
            })
            ->whereHas('konsultasi', function ($konsultasi) use ($ibu) {
                $konsultasi->where('id_ibu', $ibu->id);
            });

        foreach ($query->with('pesan')->get() as $sesi) {
            $lama = $sesi->pesan
                ->filter(fn ($p) => $p->created_at->toDateString() < today()->toDateString())
                ->sortBy('id')
                ->values();
            $hariIni = $sesi->pesan
                ->filter(fn ($p) => $p->created_at->toDateString() === today()->toDateString())
                ->values();

            if ($lama->isEmpty()) {
                if ($sesi->dibalas_at && $sesi->dibalas_at->toDateString() < today()->toDateString()) {
                    $sesi->update([
                        'tanggal_sesi' => $sesi->tanggal_sesi ?? $sesi->created_at->toDateString(),
                        'status' => 'selesai',
                        'selesai_at' => now(),
                    ]);
                }

                continue;
            }

            $tanggalLama = $lama->last()->created_at->toDateString();

            if ($hariIni->isEmpty()) {
                $sesi->update([
                    'tanggal_sesi' => $tanggalLama,
                    'status' => 'selesai',
                    'selesai_at' => now(),
                ]);

                continue;
            }

            DB::transaction(function () use ($sesi, $lama, $tanggalLama) {
                $arsip = SesiKonsultasi::create([
                    'id_konsultasi' => $sesi->id_konsultasi,
                    'tanggal_sesi' => $tanggalLama,
                    'status' => 'selesai',
                    'selesai_at' => now(),
                ]);

                $sesi->pesan()
                    ->whereIn('id', $lama->pluck('id'))
                    ->update(['id_sesi' => $arsip->id]);
            });
        }
    }

    /**
     * Mencari Bidan berdasarkan kelurahan/desa Ibu.
     */
    private function bidanWilayahIbu(Ibu $ibu): Bidan
    {
        $kelurahanDesaId = $ibu->wilayahKerja?->kelurahan_desa_id;

        abort_if(
            ! $kelurahanDesaId,
            403,
            'Wilayah kelurahan/desa Ibu belum ditentukan.'
        );

        $bidan = Bidan::query()
            ->whereHas('wilayahKerja', function ($query) use ($kelurahanDesaId) {
                $query->where('kelurahan_desa_id', $kelurahanDesaId);
            })
            ->with('user')
            ->first();

        abort_if(
            ! $bidan,
            404,
            'Bidan untuk wilayah tempat tinggal Ibu belum tersedia.'
        );

        return $bidan;
    }

    /**
     * Menentukan apakah pesan dikirim di luar jam layanan.
     * Jam layanan: Senin-Sabtu pukul 08.00-21.00 WIB.
     */
    private function diLuarJamLayanan(): bool
    {
        $sekarang = now();

        return $sekarang->isSunday()
            || $sekarang->hour < 8
            || $sekarang->hour >= 21;
    }

    /**
     * Menghitung perkiraan waktu pesan dibalas.
     */
   /**
 * Menghitung perkiraan waktu pesan dibalas.
 */
private function perkiraanWaktuDibalas(): \Illuminate\Support\Carbon
{
    $waktu = now()->copy();

    // Jika sebelum pukul 08.00 pada hari layanan,
    // balasan diperkirakan pada hari yang sama.
    if (! $waktu->isSunday() && $waktu->hour < 8) {
        return $waktu->setTime(8, 0);
    }

    // Cari hari layanan berikutnya.
    $waktu->addDay();

    while ($waktu->isSunday()) {
        $waktu->addDay();
    }

    return $waktu->setTime(8, 0);
}


    /**
     * Mengirim pesan informasi otomatis maksimal satu kali
     * dalam setiap 12 jam untuk satu Ibu.
     */
    private function kirimPesanOtomatis(
        Konsultasi $konsultasi,
        SesiKonsultasi $sesi
    ): void {
        if (! $this->diLuarJamLayanan()) {
            return;
        }

        $batasWaktu = now()->copy()->subHours(12);

        $sudahMengirim = $konsultasi->pesan()
            ->where('jenis', 'otomatis')
            ->where('created_at', '>=', $batasWaktu)
            ->exists();

        if ($sudahMengirim) {
            return;
        }

        $perkiraan = $this->perkiraanWaktuDibalas();

        $isiPesan = 'Terima kasih telah menghubungi Bidan. '
        . 'Saat ini layanan konsultasi sedang tutup. '
        . 'Jam layanan adalah Senin-Sabtu pukul 08.00-21.00 WIB. '
        . 'Pesan Ibu diperkirakan akan dibalas pada '
        . $perkiraan->translatedFormat('l, d F Y')
        . ' pukul 08.00 WIB.';

        $konsultasi->pesan()->create([
            'id_sesi' => $sesi->id,
            'pengirim' => 'bidan',
            'isi' => $isiPesan,
            'jenis' => 'otomatis',
        ]);
    }

    /**
     * Menampilkan ruang konsultasi Ibu.
     */
public function index()
{
    $ibu = $this->ibuLogin();

    $this->arsipkanSesiLewatTengahMalam($ibu);

    $konsultasi = Konsultasi::query()
        ->where('id_ibu', $ibu->id)
        ->with('bidan.user')
        ->first();

    // Tandai pesan dari Bidan sebagai sudah dibaca saat Ibu membuka chat.
    if ($konsultasi) {
        PesanKonsultasi::where('id_konsultasi', $konsultasi->id)
            ->where('pengirim', 'bidan')
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);
    }

    // Jika konsultasi sudah ada, gunakan Bidan yang tersimpan.
    // Jika belum ada, tentukan Bidan dari kelurahan/desa Ibu.
    $bidan = $konsultasi
        ? $konsultasi->bidan
        : $this->bidanWilayahIbu($ibu);

    $sesiAktif = $konsultasi?->sesi()
        ->where('status', 'aktif')
        ->latest('id')
        ->first();

    $pesan = $sesiAktif
        ? $sesiAktif->pesan()->whereDate('created_at', today())->orderBy('id')->get()
        : collect();

    return view('orang-tua.konsultasi.index', compact(
        'ibu',
        'bidan',
        'konsultasi',
        'sesiAktif',
        'pesan'
    ));
}


/**
 * Mengambil pesan baru milik Ibu yang sedang login.
 */

/**
 * Mengambil pesan terbaru dan status aktivitas Bidan
 * untuk ruang konsultasi milik Ibu yang sedang login.
 */
public function pesanTerbaru(Request $request)
{
    $ibu = $this->ibuLogin();

    $this->arsipkanSesiLewatTengahMalam($ibu);

    $validated = $request->validate([
        'after_id' => ['nullable', 'integer', 'min:0'],
    ]);

    $konsultasi = Konsultasi::query()
        ->where('id_ibu', $ibu->id)
        ->with('bidan.user')
        ->first();

    // Ambil Bidan yang ditugaskan untuk Ibu.
    $bidan = $konsultasi
        ? $konsultasi->bidan
        : $this->bidanWilayahIbu($ibu);

    $userBidan = $bidan?->user;
    $terakhirAktif = $userBidan?->last_activity_at;

$terakhirAktif = $terakhirAktif
    ? \Carbon\Carbon::parse($terakhirAktif)
    : null;

$bidanOnline = $terakhirAktif
    && $terakhirAktif->greaterThan(now()->subMinute());

$statusBidan = [
    'bidan_online' => (bool) $bidanOnline,
    'bidan_terakhir_dilihat' => $terakhirAktif
        ? $terakhirAktif->format('d/m/Y H:i')
        : null,
];

    // Jika konsultasi belum dibuat, tetap kirim status Bidan.
    if (! $konsultasi) {
        return response()->json(array_merge($statusBidan, [
            'pesan' => [],
        ]));
    }

    // Saat chat dibuka, pesan baru dari Bidan dianggap sudah dibaca.
    PesanKonsultasi::where('id_konsultasi', $konsultasi->id)
        ->where('pengirim', 'bidan')
        ->whereNull('dibaca_at')
        ->update(['dibaca_at' => now()]);

    // Ambil hanya sesi yang masih aktif.
    $sesiAktif = $konsultasi->sesi()
        ->where('status', 'aktif')
        ->latest('id')
        ->first();

    // Jika tidak ada sesi aktif, tetap kirim status Bidan.
    if (! $sesiAktif) {
        return response()->json(array_merge($statusBidan, [
            'pesan' => [],
            'dibaca_ids' => [],
        ]));
    }

    // Ambil pesan hanya dari sesi aktif tersebut.
    $pesan = $sesiAktif->pesan()
        ->whereDate('created_at', today())
        ->where('id', '>', $validated['after_id'] ?? 0)
        ->orderBy('id')
        ->get()
       ->map(function ($item) {
    return [
        'id' => $item->id,
        'pengirim' => $item->pengirim,
        'isi' => $item->isi,
        'jenis' => $item->jenis,
        'dibaca_at' => $item->dibaca_at
            ? \Carbon\Carbon::parse($item->dibaca_at)->toISOString()
            : null,
        'created_at' => $item->created_at
            ? \Carbon\Carbon::parse($item->created_at)->toISOString()
            : null,
    ];
});

    // ID pesan milik Ibu yang sudah dibaca Bidan (untuk update centang).
    $dibacaIds = $sesiAktif->pesan()
        ->where('pengirim', 'ibu')
        ->whereNotNull('dibaca_at')
        ->pluck('id');

    return response()->json(array_merge($statusBidan, [
        'pesan' => $pesan,
        'dibaca_ids' => $dibacaIds,
    ]));
}



    /**
     * Mengirim pesan dari Ibu.
     * Konsultasi dan sesi dibuat otomatis saat diperlukan.
     */
  
/**
 * Mengirim pesan dari Ibu.
 * Konsultasi dan sesi dibuat otomatis saat diperlukan.
 */
public function kirim(Request $request)
{
    $validated = $request->validate([
        'isi' => ['required', 'string'],
    ], [
        'isi.required' => 'Pesan tidak boleh kosong.',
    ]);

    $ibu = $this->ibuLogin();

    $konsultasi = DB::transaction(function () use ($ibu, $validated) {
        $this->arsipkanSesiLewatTengahMalam($ibu);

        // Cari konsultasi milik Ibu.
        $konsultasi = Konsultasi::query()
            ->where('id_ibu', $ibu->id)
            ->lockForUpdate()
            ->first();

        // Jika belum ada, tentukan Bidan dan buat konsultasi.
        if (! $konsultasi) {
            $bidan = $this->bidanWilayahIbu($ibu);

            $konsultasi = Konsultasi::create([
                'id_ibu' => $ibu->id,
                'id_bidan' => $bidan->id,
            ]);
        }

        // Gunakan sesi aktif jika tersedia.
        $sesi = $konsultasi->sesi()
            ->where('status', 'aktif')
            ->latest('id')
            ->first();

        // Jika belum ada sesi aktif, buat sesi baru.
        if (! $sesi) {
            $sesi = $konsultasi->sesi()->create([
                'status' => 'aktif',
            ]);
        }

        // Simpan pesan manual dari Ibu.
        $konsultasi->pesan()->create([
            'id_sesi' => $sesi->id,
            'pengirim' => 'ibu',
            'isi' => $validated['isi'],
            'jenis' => 'manual',
        ]);

        // Kirim pesan informasi jika di luar jam layanan.
        $this->kirimPesanOtomatis($konsultasi, $sesi);

        $konsultasi->touch();
        return $konsultasi;
    });

    // Kirim notifikasi hanya kepada Bidan yang ditugaskan
    // pada konsultasi tersebut.
    $konsultasi->loadMissing('ibu.user', 'bidan.user');

    $userBidan = $konsultasi->bidan?->user;

    $namaIbu = $konsultasi->ibu?->user?->name ?? 'Ibu';

    if ($userBidan) {
        $userBidan->notify(new SikiaNotification(
            'pesan_konsultasi',
            'Pesan Konsultasi Baru',
            $namaIbu . ' mengirim pesan konsultasi baru.',
            [
                'id_konsultasi' => $konsultasi->id,
                'url' => route('bidan.konsultasi.show', $konsultasi->id),
            ]
        ));
    }
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim.',
        ]);
    }

    // Tetap mendukung pengiriman biasa tanpa AJAX.
    return redirect()
        ->route('ibu.konsultasi.index')
        ->with('success', 'Pesan berhasil dikirim.');
}


    /**
     * Menampilkan daftar sesi konsultasi yang sudah selesai.
     */
    public function riwayat()
    {
        $ibu = $this->ibuLogin();

        $this->arsipkanSesiLewatTengahMalam($ibu);

        $konsultasi = Konsultasi::query()
            ->where('id_ibu', $ibu->id)
            ->with('bidan.user')
            ->first();

        $riwayat = $konsultasi
            ? $konsultasi->sesi()
                ->where('status', 'selesai')
                ->with([
                    'pesan' => function ($query) {
                        $query->latest('id')->limit(1);
                    },
                ])
                ->orderByDesc('tanggal_sesi')
                ->get()
            : collect();

        $bidan = $konsultasi?->bidan;

        return view('orang-tua.konsultasi.riwayat', compact(
            'ibu',
            'bidan',
            'riwayat',
            'konsultasi'
        ));
    }

    /**
     * Membuka satu sesi riwayat milik Ibu.
     * Halaman ini hanya untuk membaca pesan.
     */
  public function showRiwayat(
    Konsultasi $konsultasi,
    SesiKonsultasi $sesi
) {
    $ibu = $this->ibuLogin();

    $this->arsipkanSesiLewatTengahMalam($ibu);

    // Pastikan konsultasi merupakan milik Ibu yang sedang login.
    abort_unless(
        $konsultasi->id_ibu === $ibu->id,
        403,
        'Konsultasi ini bukan milik Anda.'
    );

    // Pastikan sesi merupakan bagian dari konsultasi tersebut
    // dan statusnya sudah selesai.
    $sesi = SesiKonsultasi::query()
        ->whereKey($sesi->id)
        ->where('id_konsultasi', $konsultasi->id)
        ->where('status', 'selesai')
        ->with([
            'konsultasi.bidan.user',
            'pesan' => function ($query) {
                $query->orderBy('id');
            },
        ])
        ->firstOrFail();

    $bidan = $konsultasi->bidan;

    return view('orang-tua.konsultasi.show-riwayat', compact(
        'ibu',
        'bidan',
        'sesi',
        'konsultasi'
    ));
}
}