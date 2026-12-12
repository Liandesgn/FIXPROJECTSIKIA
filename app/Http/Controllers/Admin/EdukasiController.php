<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Edukasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EdukasiController extends Controller
{
    /**
     * Mengambil data Admin yang sedang login.
     */
    private function adminLogin(): Admin
    {
        return Admin::where('user_id', auth()->id())
            ->firstOrFail();
    }

    /**
 * Menyiapkan halaman daftar materi edukasi.
 */
private function halamanDaftar(
    Request $request,
    bool $showCreateModal = false,
    ?Edukasi $editingEdukasi = null
) {
    $this->adminLogin();

    // Daftar kategori untuk dropdown filter.
    $daftarKategori = [
        'Nutrisi Ibu Hamil',
        'Persiapan Persalinan',
        'Imunisasi Anak',
    ];

    // Kategori yang sedang dipilih.
    $kategoriTerpilih = $request->input('kategori', '');

    $query = Edukasi::query();

    if ($request->filled('keyword')) {
        $keyword = $request->keyword;

        $query->where(function ($q) use ($keyword) {
            $q->where('judul', 'like', "%{$keyword}%")
                ->orWhere('ringkasan', 'like', "%{$keyword}%");
        });
    }

    if ($request->filled('kategori')) {
        $query->where('kategori', $kategoriTerpilih);
    }

    $edukasis = $query
        ->latest()
        ->paginate(10)
        ->withQueryString();

    return view('admin.edukasi.index', [
        'edukasis' => $edukasis,
        'daftarKategori' => $daftarKategori,
        'kategoriTerpilih' => $kategoriTerpilih,
        'showCreateModal' => $showCreateModal,
        'editingEdukasi' => $editingEdukasi,
    ]);
}


/**
 * Menampilkan detail materi edukasi untuk Admin.
 */
public function show($id)
{
    $this->adminLogin();

    $edukasi = Edukasi::findOrFail($id);

    return view('admin.edukasi.show', compact('edukasi'));
}

/**
 * Mengunduh file PDF materi edukasi untuk Admin.
 */
public function download($id)
{
    $this->adminLogin();

    $edukasi = Edukasi::findOrFail($id);

    if (!$edukasi->file_materi) {
        abort(404, 'File materi PDF tidak tersedia.');
    }

    if (!Storage::disk('public')->exists($edukasi->file_materi)) {
        abort(404, 'File materi PDF tidak ditemukan.');
    }

    return Storage::disk('public')->download($edukasi->file_materi);
}


    /**
     * Daftar materi edukasi.
     */
    public function index(Request $request)
    {
        return $this->halamanDaftar($request);
    }

    /**
     * Membuka modal tambah materi.
     */
    public function create(Request $request)
    {
        return $this->halamanDaftar(
            $request,
            showCreateModal: true
        );
    }

    /**
     * Menyimpan materi baru.
     */
    public function store(Request $request)
    {
        $admin = $this->adminLogin();

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => [
                'required',
                Rule::in([
                    'Nutrisi Ibu Hamil',
                    'Persiapan Persalinan',
                    'Imunisasi Anak',
                ]),
            ],
            'ringkasan' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'file_materi' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
        ]);

        if ($request->hasFile('file_materi')) {
            $data['file_materi'] = $request->file('file_materi')
                ->store('materi-edukasi', 'public');
        }

        $data['id_admin'] = $admin->id;

        Edukasi::create($data);

        return redirect()
            ->route('admin.edukasi.index')
            ->with('success', 'Materi edukasi berhasil ditambahkan.');
    }

    /**
     * Membuka modal edit materi.
     */
    public function edit(Request $request, $id)
    {
        $this->adminLogin();

        $edukasi = Edukasi::findOrFail($id);

        return $this->halamanDaftar(
            $request,
            editingEdukasi: $edukasi
        );
    }

    /**
     * Memperbarui materi.
     */
    public function update(Request $request, $id)
    {
        $this->adminLogin();

        $edukasi = Edukasi::findOrFail($id);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => [
                'required',
                Rule::in([
                    'Nutrisi Ibu Hamil',
                    'Persiapan Persalinan',
                    'Imunisasi Anak',
                ]),
            ],
            'ringkasan' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'file_materi' => [
                'nullable',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
        ]);

        if ($request->hasFile('file_materi')) {
            if ($edukasi->file_materi) {
                Storage::disk('public')->delete(
                    $edukasi->file_materi
                );
            }

            $data['file_materi'] = $request->file('file_materi')
                ->store('materi-edukasi', 'public');
        }

        $edukasi->update($data);

        return redirect()
            ->route('admin.edukasi.index')
            ->with('success', 'Materi edukasi berhasil diperbarui.');
    }

    /**
     * Menghapus materi.
     */
    public function destroy($id)
    {
        $this->adminLogin();

        $edukasi = Edukasi::findOrFail($id);

        if ($edukasi->file_materi) {
            Storage::disk('public')->delete(
                $edukasi->file_materi
            );
        }

        $edukasi->delete();

        return redirect()
            ->route('admin.edukasi.index')
            ->with('success', 'Materi edukasi berhasil dihapus.');
    }
}
