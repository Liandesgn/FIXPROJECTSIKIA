<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Edukasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EdukasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Edukasi::query();

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', "%{$keyword}%")
                    ->orWhere('ringkasan', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $edukasis = $query->latest()->paginate(9)->withQueryString();

        $kategori = [
            'Nutrisi Ibu Hamil',
            'Persiapan Persalinan',
            'Imunisasi Anak',
        ];

        return view('orang-tua.edukasi.index', compact(
            'edukasis',
            'kategori'
        ));
    }

    public function show($id)
    {
        $edukasi = Edukasi::findOrFail($id);

        return view('orang-tua.edukasi.show', compact('edukasi'));
    }

    public function download($id)
    {
        $edukasi = Edukasi::findOrFail($id);

        if (!$edukasi->file_materi) {
            abort(404, 'File materi PDF tidak tersedia.');
        }

        if (!Storage::disk('public')->exists($edukasi->file_materi)) {
            abort(404, 'File materi PDF tidak ditemukan.');
        }

        return Storage::disk('public')->download($edukasi->file_materi);
    }
}
