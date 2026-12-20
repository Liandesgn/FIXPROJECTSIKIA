<?php

namespace App\Http\Controllers;

use App\Support\NotifikasiQuery;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Ambil notifikasi terlebih dahulu agar tetap terlihat saat pertama dibuka.
        $notifikasi = NotifikasiQuery::ditampilkan($user)
            ->latest()
            ->paginate(10);

        // Setelah diambil, otomatis tandai notifikasi biasa sebagai sudah dilihat.
        NotifikasiQuery::notifikasiBiasaBelumDibaca($user)
            ->update(['read_at' => now()]);

        // Hitung jumlah notifikasi yang belum dibaca untuk lonceng.
        $jumlahBelumDibaca = NotifikasiQuery::belumDibaca($user)->count();

        return view('notifikasi.index', [
            'notifikasi' => $notifikasi,
            'jumlahBelumDibaca' => $jumlahBelumDibaca,
        ]);
    }

    public function markAsRead(Request $request, string $notifikasi): RedirectResponse
    {
        $data = $request->user()->notifications()->whereKey($notifikasi)->firstOrFail();

        if (is_null($data->read_at)) {
            $data->markAsRead();
        }

        return back()->with('success', 'Notifikasi berhasil ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        NotifikasiQuery::belumDibaca($request->user())->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi berhasil ditandai sudah dibaca.');
    }
}
