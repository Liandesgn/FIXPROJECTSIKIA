<?php

namespace App\Http\Controllers\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Edukasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EdukasiController extends Controller
{
    /**
     * Menampilkan daftar materi edukasi.
     */
    public function index(Request $request)
    {
        $query = Edukasi::query();

        // Pencarian berdasarkan judul dan ringkasan.
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', "%{$keyword}%")
                    ->orWhere('ringkasan', 'like', "%{$keyword}%");
            });
        }

        // Filter berdasarkan kategori.
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $edukasis = $query
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $kategori = [
            'Nutrisi Ibu Hamil',
            'Persiapan Persalinan',
            'Imunisasi Anak',
        ];

        return view('bidan.edukasi.index', compact(
            'edukasis',
            'kategori'
        ));
    }

    /**
     * Menampilkan detail materi edukasi.
     */
    public function show($id)
    {
        $edukasi = Edukasi::findOrFail($id);

        return view('bidan.edukasi.show', compact('edukasi'));
    }

    /**
     * Mengunduh file PDF materi edukasi.
     */
    public function download($id)
    {
        $edukasi = Edukasi::findOrFail($id);

        if (!$edukasi->file_materi) {
            abort(404, 'File materi PDF tidak tersedia.');
        }

        if (!Storage::disk('public')->exists($edukasi->file_materi)) {
            abort(404, 'File materi PDF tidak ditemukan.');
        }

        return Storage::disk('public')->download(
            $edukasi->file_materi
        );
    }
}
