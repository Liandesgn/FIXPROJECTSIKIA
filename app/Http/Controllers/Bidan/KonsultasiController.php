<?php

namespace App\Http\Controllers\Bidan;

use App\Notifications\SikiaNotification;
use App\Http\Controllers\Controller;
use App\Models\Konsultasi;
use App\Models\PesanKonsultasi;
use App\Models\SesiKonsultasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonsultasiController extends Controller
{
    /**
     * Mengambil ID kelurahan/desa tempat Bidan bertugas.
     */
    private function kelurahanDesaBidan(): int
    {
        $user = Auth::user();

        $kelurahanDesaId = $user?->bidan
            ?->wilayahKerja
            ?->kelurahan_desa_id;

        abort_if(
            ! $kelurahanDesaId,
            403,
            'Wilayah kerja Bidan belum ditentukan.'
        );

        return (int) $kelurahanDesaId;
    }

    /**
     * Memastikan konsultasi berasal dari Ibu di kelurahan/desa
     * yang menjadi wilayah tugas Bidan.
     */
    private function pastikanAkses(Konsultasi $konsultasi): void
    {
        $kelurahanDesaId = $this->kelurahanDesaBidan();

        $konsultasi->loadMissing('ibu.wilayahKerja');

        abort_if(
            $konsultasi->ibu?->wilayahKerja?->kelurahan_desa_id
                != $kelurahanDesaId,
            403,
            'Kamu tidak memiliki akses ke konsultasi ini.'
        );
    }

    /**
     * Memisahkan pesan hari sebelumnya ke riwayat (sesi selesai)
     * agar chat aktif hanya menampilkan percakapan hari ini.
     */
    private function arsipkanSesiLewatTengahMalam(?int $konsultasiId = null): void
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
            });

        if ($konsultasiId !== null) {
            $query->where('id_konsultasi', $konsultasiId);
        } else {
            $kelurahanDesaId = $this->kelurahanDesaBidan();

            $query->whereHas('konsultasi.ibu.wilayahKerja', function ($wilayah) use ($kelurahanDesaId) {
                $wilayah->where('kelurahan_desa_id', $kelurahanDesaId);
            });
        }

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
     * Menampilkan daftar konsultasi Ibu dalam wilayah Bidan.
     */
    public function index()
    {
        $kelurahanDesaId = $this->kelurahanDesaBidan();

        $this->arsipkanSesiLewatTengahMalam();

        $konsultasiList = Konsultasi::query()
            ->whereHas('ibu.wilayahKerja', function ($wilayah) use ($kelurahanDesaId) {
                $wilayah->where('kelurahan_desa_id', $kelurahanDesaId);
            })
            ->with([
                'ibu.user',
                'pesan' => function ($query) {
                    $query->where('jenis', 'manual')
                        ->latest('id')
                        ->limit(1);
                },
            ])
            ->get()
            ->map(function ($konsultasi) {
                $pesanTerakhir = $konsultasi->pesan->first();

                $konsultasi->pesan_terakhir = $pesanTerakhir;

                $konsultasi->belum_dibalas = $pesanTerakhir
                    && $pesanTerakhir->pengirim === 'ibu';

                $konsultasi->waktu_pesan_terakhir = $pesanTerakhir?->created_at;

                return $konsultasi;
            })
            ->sort(function ($a, $b) {
                // Konsultasi yang belum dibalas diletakkan paling atas.
                if ($a->belum_dibalas !== $b->belum_dibalas) {
                    return $b->belum_dibalas <=> $a->belum_dibalas;
                }

                // Di dalam kelompok yang sama, pesan terbaru lebih dahulu.
                return ($b->waktu_pesan_terakhir?->timestamp ?? 0)
                    <=> ($a->waktu_pesan_terakhir?->timestamp ?? 0);
            })
            ->values();

        return view('bidan.konsultasi.index', compact('konsultasiList'));
    }

// TAMPIL PERCAKPAN
public function show(Konsultasi $konsultasi)
{
    $this->pastikanAkses($konsultasi);

    $this->arsipkanSesiLewatTengahMalam($konsultasi->id);

    $kelurahanDesaId = $this->kelurahanDesaBidan();

    // Tandai pesan dari Ibu sebagai sudah dibaca saat Bidan membuka chat.
    PesanKonsultasi::where('id_konsultasi', $konsultasi->id)
        ->where('pengirim', 'ibu')
        ->whereNull('dibaca_at')
        ->update(['dibaca_at' => now()]);

    // Ambil daftar konsultasi untuk panel kiri.
    $konsultasiList = Konsultasi::query()
        ->whereHas('ibu.wilayahKerja', function ($wilayah) use ($kelurahanDesaId) {
            $wilayah->where('kelurahan_desa_id', $kelurahanDesaId);
        })
        ->with([
            'ibu.user',
            'pesan' => function ($query) {
                $query->where('jenis', 'manual')
                    ->latest('id')
                    ->limit(1);
            },
        ])
        ->get()
        ->map(function ($item) {
            $pesanTerakhir = $item->pesan->first();

            $item->pesan_terakhir = $pesanTerakhir;

            $item->belum_dibalas = $pesanTerakhir
                && $pesanTerakhir->pengirim === 'ibu';

            $item->waktu_pesan_terakhir = $pesanTerakhir?->created_at;

            return $item;
        })
        ->sort(function ($a, $b) {
            if ($a->belum_dibalas !== $b->belum_dibalas) {
                return $b->belum_dibalas <=> $a->belum_dibalas;
            }

            return ($b->waktu_pesan_terakhir?->timestamp ?? 0)
                <=> ($a->waktu_pesan_terakhir?->timestamp ?? 0);
        })
        ->values();

    // Muat identitas Ibu, Bidan, dan wilayah.
    $konsultasi->load([
        'ibu.user',
        'ibu.wilayahKerja',
        'bidan.user',
    ]);

// Ambil hanya sesi konsultasi yang masih aktif.
$sesiAktif = $konsultasi->sesi()
    ->where('status', 'aktif')
    ->latest('id')
    ->first();

// Ambil maksimal 30 pesan dari sesi aktif saja.
$pesanAwal = $sesiAktif
    ? $sesiAktif->pesan()
        ->with('sesi')
        ->whereDate('created_at', today())
        ->latest('id')
        ->limit(30)
        ->get()
        ->reverse()
        ->values()
    : collect();

$pesanTertuaId = $pesanAwal->first()?->id;

$adaPesanSebelumnya = $sesiAktif && $pesanTertuaId
    ? $sesiAktif->pesan()
        ->whereDate('created_at', today())
        ->where('id', '<', $pesanTertuaId)
        ->exists()
    : false;

    return view('bidan.konsultasi.show', compact(
        'konsultasi',
        'konsultasiList',
        'pesanAwal',
        'adaPesanSebelumnya'
    ));
}



/**
 * Menampilkan daftar sesi konsultasi yang sudah selesai
 * pada wilayah kelurahan/desa Bidan.
 */
public function riwayat(Konsultasi $konsultasi)
{
    $this->pastikanAkses($konsultasi);

    $this->arsipkanSesiLewatTengahMalam($konsultasi->id);

    $riwayat = SesiKonsultasi::query()
        ->where('id_konsultasi', $konsultasi->id)
        ->where('status', 'selesai')
        ->with([
            'konsultasi.ibu.user',
            'pesan' => function ($query) {
                $query->latest('id')->limit(1);
            },
        ])
        ->orderByDesc('tanggal_sesi')
        ->orderByDesc('id')
        ->get();

    return view('bidan.konsultasi.riwayat', compact(
        'konsultasi',
        'riwayat'
    ));
}

/**
 * Menampilkan seluruh pesan dalam satu sesi riwayat.
 * Halaman hanya dapat dibaca oleh Bidan yang berwenang.
 */
public function showRiwayat(
    Konsultasi $konsultasi,
    SesiKonsultasi $sesi
) {
    $this->pastikanAkses($konsultasi);

    $sesi = SesiKonsultasi::query()
        ->whereKey($sesi->id)
        ->where('id_konsultasi', $konsultasi->id)
        ->where('status', 'selesai')
        ->with([
            'konsultasi.ibu.user',
            'konsultasi.ibu.wilayahKerja',
            'konsultasi.bidan.user',
            'pesan' => function ($query) {
                $query->orderBy('id');
            },
        ])
        ->firstOrFail();

    return view('bidan.konsultasi.show-riwayat', compact(
        'sesi',
        'konsultasi'
    ));
}

/**
 * Mengambil pesan baru untuk memperbarui chat tanpa refresh.
 */
/**
 * Mengambil pesan terbaru hanya dari sesi aktif.
 */

/**
 * Mengambil pesan terbaru dan status aktivitas Ibu
 * untuk memperbarui chat tanpa refresh halaman.
 */
public function pesanTerbaru(Request $request, Konsultasi $konsultasi)
{
    $this->pastikanAkses($konsultasi);

    $validated = $request->validate([
        'after_id' => ['nullable', 'integer', 'min:0'],
    ]);

    // Arsipkan sesi dari hari sebelumnya.
    $this->arsipkanSesiLewatTengahMalam($konsultasi->id);

    // Saat chat dibuka, pesan baru dari Ibu dianggap sudah dibaca.
    PesanKonsultasi::where('id_konsultasi', $konsultasi->id)
        ->where('pengirim', 'ibu')
        ->whereNull('dibaca_at')
        ->update(['dibaca_at' => now()]);

    // Ambil informasi aktivitas terakhir Ibu.
    $konsultasi->loadMissing('ibu.user');

   $userIbu = $konsultasi->ibu?->user;

$terakhirAktif = $userIbu?->last_activity_at;

$terakhirAktif = $terakhirAktif
    ? \Carbon\Carbon::parse($terakhirAktif)
    : null;

$ibuOnline = $terakhirAktif
    && $terakhirAktif->greaterThan(now()->subMinute());

    // Data status Ibu dikirim bersama data pesan.
    $statusIbu = [
        'ibu_online' => (bool) $ibuOnline,
        'ibu_terakhir_dilihat' => $terakhirAktif
            ? $terakhirAktif->format('d/m/Y H:i')
            : null,
    ];

    // Ambil sesi aktif saja.
    $sesiAktif = $konsultasi->sesi()
        ->where('status', 'aktif')
        ->latest('id')
        ->first();

    // Jika tidak ada sesi aktif, tetap kirim status Ibu.
    if (! $sesiAktif) {
        return response()->json(array_merge($statusIbu, [
            'pesan' => [],
            'dibaca_ids' => [],
        ]));
    }

    // Ambil pesan terbaru hanya dari sesi aktif.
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
                'dibaca_at' => $item->dibaca_at?->toISOString(),
                'created_at' => $item->created_at->toISOString(),
            ];
        });

    // ID pesan milik Bidan yang sudah dibaca Ibu (untuk update centang).
    $dibacaIds = $sesiAktif->pesan()
        ->where('pengirim', 'bidan')
        ->whereNotNull('dibaca_at')
        ->pluck('id');

    return response()->json(array_merge($statusIbu, [
        'pesan' => $pesan,
        'dibaca_ids' => $dibacaIds,
    ]));
}



/**
 * Mengirim balasan manual dari Bidan.
 */
public function balas(Request $request, Konsultasi $konsultasi)
{
    $this->pastikanAkses($konsultasi);

    $validated = $request->validate([
        'isi' => ['required', 'string'],
    ], [
        'isi.required' => 'Pesan balasan tidak boleh kosong.',
    ]);

    $konsultasi = DB::transaction(function () use ($konsultasi, $validated) {
        $this->arsipkanSesiLewatTengahMalam($konsultasi->id);

        $sesi = $konsultasi->sesi()
            ->where('status', 'aktif')
            ->latest('id')
            ->first();

        if (! $sesi) {
            $sesi = $konsultasi->sesi()->create([
                'status' => 'aktif',
            ]);
        }

        $konsultasi->pesan()->create([
            'id_sesi' => $sesi->id,
            'pengirim' => 'bidan',
            'isi' => $validated['isi'],
            'jenis' => 'manual',
        ]);

        $sesi->tanggal_sesi ??= today();
        $sesi->dibalas_at = now();
        $sesi->status = 'aktif';
        $sesi->selesai_at = null;
        $sesi->save();

        $konsultasi->touch();

        return $konsultasi;
    });

    // Kirim notifikasi kepada Ibu pemilik konsultasi.
    $konsultasi->loadMissing('ibu.user');

    $userIbu = $konsultasi->ibu?->user;

    if ($userIbu) {
        $userIbu->notify(new SikiaNotification(
            'pesan_konsultasi',
            'Balasan Konsultasi dari Bidan',
            'Bidan mengirim balasan baru pada konsultasi Anda.',
            [
                'id_konsultasi' => $konsultasi->id,
                'url' => route('ibu.konsultasi.index'),
            ]
        ));
    }

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil dikirim.',
        ]);
    }

    return redirect()
        ->route('bidan.konsultasi.show', $konsultasi->id);
}


    /**
     * Mengambil pesan-pesan yang lebih lama.
     */
   /**
 * Memuat pesan sebelumnya hanya dari sesi aktif.
 */
public function muatPesanSebelumnya(Request $request, Konsultasi $konsultasi)
{
    $this->pastikanAkses($konsultasi);

    $validated = $request->validate([
        'sebelum_id' => ['required', 'integer', 'min:1'],
    ]);

    // Arsipkan sesi dari hari sebelumnya.
    $this->arsipkanSesiLewatTengahMalam($konsultasi->id);

    // Ambil sesi aktif saja.
    $sesiAktif = $konsultasi->sesi()
        ->where('status', 'aktif')
        ->latest('id')
        ->first();

    // Jika tidak ada sesi aktif, kembalikan pesan kosong.
    if (! $sesiAktif) {
        return response()->json([
            'pesan' => [],
            'ada_pesan_sebelumnya' => false,
        ]);
    }

    // Ambil pesan sebelumnya dari sesi aktif saja.
    $pesan = $sesiAktif->pesan()
        ->with('sesi')
        ->whereDate('created_at', today())
        ->where('id', '<', $validated['sebelum_id'])
        ->latest('id')
        ->limit(30)
        ->get()
        ->reverse()
        ->values();

    $pesanTertuaId = $pesan->first()?->id;

    $adaPesanSebelumnya = $pesanTertuaId
        ? $sesiAktif->pesan()
            ->whereDate('created_at', today())
            ->where('id', '<', $pesanTertuaId)
            ->exists()
        : false;

    return response()->json([
        'pesan' => $pesan,
        'ada_pesan_sebelumnya' => $adaPesanSebelumnya,
    ]);
}
}