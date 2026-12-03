<?php

namespace App\Http\Controllers;

use App\Support\NotifikasiQuery;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Menampilkan daftar notifikasi yang belum dibaca.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $queryNotifikasi = NotifikasiQuery::belumDibaca($user);

        $notifikasi = (clone $queryNotifikasi)
            ->latest()
            ->paginate(10);

        $jumlahBelumDibaca = (clone $queryNotifikasi)->count();

        return view('notifikasi.index', [
            'notifikasi' => $notifikasi,
            'jumlahBelumDibaca' => $jumlahBelumDibaca,
        ]);
    }

    /**
     * Menandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(
        Request $request,
        string $notifikasi
    ): RedirectResponse {
        $data = $request->user()
            ->notifications()
            ->whereKey($notifikasi)
            ->firstOrFail();

        if (is_null($data->read_at)) {
            $data->markAsRead();
        }

        return back()->with(
            'success',
            'Notifikasi berhasil ditandai sudah dibaca.'
        );
    }

    /**
     * Menandai semua notifikasi yang ditampilkan sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        NotifikasiQuery::belumDibaca($request->user())
            ->update([
                'read_at' => now(),
            ]);

        return back()->with(
            'success',
            'Semua notifikasi berhasil ditandai sudah dibaca.'
        );
    }
}
