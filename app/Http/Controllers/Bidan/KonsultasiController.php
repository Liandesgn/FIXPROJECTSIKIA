<?php

namespace App\Http\Controllers\Bidan;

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
     * Menyelesaikan sesi yang sudah dibalas pada hari sebelumnya.
     * Ini juga menjadi pengaman jika scheduler tengah malam terlambat.
     */
    private function arsipkanSesiLewatTengahMalam(?int $konsultasiId = null): void
    {
        $query = SesiKonsultasi::query()
            ->where('status', 'aktif')
            ->whereNotNull('dibalas_at')
            ->whereDate('dibalas_at', '<', today());

        if ($konsultasiId !== null) {
            $query->where('id_konsultasi', $konsultasiId);
        } else {
            $kelurahanDesaId = $this->kelurahanDesaBidan();

            $query->whereHas('konsultasi.ibu.wilayahKerja', function ($wilayah) use ($kelurahanDesaId) {
                $wilayah->where('kelurahan_desa_id', $kelurahanDesaId);
            });
        }

        $query->update([
            'status' => 'selesai',
            'selesai_at' => now(),
        ]);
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

    // Ambil 30 pesan terakhir, termasuk pesan otomatis.
    $pesanAwal = $konsultasi->pesan()
        ->with('sesi')
        ->latest('id')
        ->limit(30)
        ->get()
        ->reverse()
        ->values();

    $pesanTertuaId = $pesanAwal->first()?->id;

    $adaPesanSebelumnya = $pesanTertuaId
        ? $konsultasi->pesan()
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
 * Mengambil pesan baru untuk memperbarui chat tanpa refresh.
 */
public function pesanTerbaru(Request $request, Konsultasi $konsultasi)
{
    $this->pastikanAkses($konsultasi);

    $validated = $request->validate([
        'after_id' => ['nullable', 'integer', 'min:0'],
    ]);

<<<<<<< Updated upstream
    $pesan = $konsultasi->pesan()
=======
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
>>>>>>> Stashed changes
        ->where('id', '>', $validated['after_id'] ?? 0)
        ->orderBy('id')
        ->get()
        ->map(function ($item) {
            return [
                'id' => $item->id,
                'pengirim' => $item->pengirim,
                'isi' => $item->isi,
                'jenis' => $item->jenis,
                'created_at' => $item->created_at->toISOString(),
            ];
        });

    return response()->json([
        'pesan' => $pesan,
    ]);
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

    DB::transaction(function () use ($konsultasi, $validated) {
        $this->arsipkanSesiLewatTengahMalam($konsultasi->id);

        // Gunakan sesi aktif jika masih ada.
        $sesi = $konsultasi->sesi()
            ->where('status', 'aktif')
            ->latest('id')
            ->first();

        // Jika tidak ada sesi aktif, buat sesi baru.
        if (! $sesi) {
            $sesi = $konsultasi->sesi()->create([
                'status' => 'aktif',
            ]);
        }

        // Simpan balasan manual Bidan.
        $konsultasi->pesan()->create([
            'id_sesi' => $sesi->id,
            'pengirim' => 'bidan',
            'isi' => $validated['isi'],
            'jenis' => 'manual',
        ]);

        // Tanggal sesi adalah tanggal balasan manual pertama.
        $sesi->tanggal_sesi ??= today();

        $sesi->dibalas_at = now();
        $sesi->status = 'aktif';
        $sesi->selesai_at = null;
        $sesi->save();

        // Perbarui waktu konsultasi agar daftar ikut terurut.
        $konsultasi->touch();
    });

    // Respons untuk pengiriman melalui AJAX.
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil dikirim.',
        ]);
    }

    // Tetap mendukung pengiriman biasa tanpa AJAX.
    return redirect()
        ->route('bidan.konsultasi.show', $konsultasi->id)
        ->with('success', 'Balasan berhasil dikirim.');
}


    /**
     * Mengambil pesan-pesan yang lebih lama.
     */
    public function muatPesanSebelumnya(Request $request, Konsultasi $konsultasi)
    {
        $this->pastikanAkses($konsultasi);

        $validated = $request->validate([
            'sebelum_id' => ['required', 'integer', 'min:1'],
        ]);

        $pesan = $konsultasi->pesan()
            ->with('sesi')
            ->where('id', '<', $validated['sebelum_id'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->reverse()
            ->values();

        $pesanTertuaId = $pesan->first()?->id;

        $adaPesanSebelumnya = $pesanTertuaId
            ? $konsultasi->pesan()
                ->where('id', '<', $pesanTertuaId)
                ->exists()
            : false;

        return response()->json([
            'pesan' => $pesan,
            'ada_pesan_sebelumnya' => $adaPesanSebelumnya,
        ]);
    }
}
