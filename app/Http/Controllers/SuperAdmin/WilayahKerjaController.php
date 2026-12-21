<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Models\Anak;
use App\Models\PemeriksaanIbu;
use App\Models\PemeriksaanPosyandu;
use App\Models\ImunisasiAnak;
use App\Models\PemberianVitaminAnak;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WilayahKerjaRequest;
use App\Models\WilayahKerja;
use App\Models\Kecamatan;
use App\Models\Puskesmas;
use App\Models\KelurahanDesa;
use App\Models\Rw;
use App\Models\Rt;
use App\Models\Ibu;
use App\Models\Bidan;
use App\Models\Kader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WilayahKerjaController extends Controller
{
    public function index(Request $request): View
    {
        $wilayahs = WilayahKerja::query()
            ->with(['bidan', 'rw'])
            ->withCount('admins')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . $request->string('search') . '%';

                $query->where(function ($q) use ($search) {
                    $q->where('nama_wilayah', 'like', $search)
                        ->orWhere('kelurahan', 'like', $search)
                        ->orWhere('kecamatan', 'like', $search);
                });
            })
            ->orderByDesc('id')
            ->get();

<<<<<<< Updated upstream
        return view('superadmin.wilayah.index', compact('wilayahs'));
    }

=======
// Menampilkan seluruh Puskesmas, termasuk yang belum memiliki wilayah kerja.
public function index(Request $request): View
{
    $wilayahs = Puskesmas::with([
        'kecamatan',
        'wilayahKerja.rw.rt',
    ])
        ->whereHas('wilayahKerja')
        ->when($request->filled('search'), function ($query) use ($request) {
            $search = '%' . $request->search . '%';

            $query->where(function ($q) use ($search) {
                $q->where('nama_puskesmas', 'like', $search)
                    ->orWhereHas('kecamatan', function ($kecamatan) use ($search) {
                        $kecamatan->where('nama_kecamatan', 'like', $search);
                    });
            });
        })
        ->when($request->filled('kecamatan_id'), function ($query) use ($request) {
            $query->where('kecamatan_id', $request->kecamatan_id);
        })
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->paginate(10)
        ->withQueryString();

    $idKecamatan = Puskesmas::whereHas('wilayahKerja')
        ->pluck('kecamatan_id')
        ->unique()
        ->values();

    $daftarKecamatan = Kecamatan::whereIn('id', $idKecamatan)
        ->orderBy('nama_kecamatan')
        ->get();

    return view('superadmin.wilayah.index', compact(
        'wilayahs',
        'daftarKecamatan'
    ));
}




    // Form tambah wilayah.
>>>>>>> Stashed changes
    public function create(): View
    {
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        return view('superadmin.wilayah.create', compact('kecamatans'));
    }

        private function buatNamaWilayah(
        KelurahanDesa $kelurahan,
        Rw $rw
    ): string {
        $jenis = strtolower(trim($kelurahan->jenis));

        $awalan = match ($jenis) {
            'kelurahan' => 'Kelurahan',
            'desa' => 'Desa',
            default => ucfirst($jenis),
        };

        $namaKelurahan = trim($kelurahan->nama_kelurahan_desa);

        return $awalan . ' ' . $namaKelurahan
            . ' RW ' . $rw->nomor_rw;
    }


<<<<<<< Updated upstream
=======
    foreach ($data['desa'] as $item) {
        foreach ($item['rw_ids'] as $rwId) {
            $daftar[] = [
                'kelurahan_desa_id' => (int) $item['kelurahan_desa_id'],
                'rw_id' => (int) $rwId,
            ];
        }
    }

    return $daftar;
}


   private function wilayahMasihDigunakan(WilayahKerja $wilayah): bool
{
    return $wilayah->users()->exists()
        || $wilayah->admins()->exists()
        || Bidan::where('wilayah_kerja_id', $wilayah->id)->exists()
        || Kader::where('wilayah_kerja_id', $wilayah->id)->exists()

        // Data Ibu dan pemeriksaannya.
        || Ibu::where('wilayah_kerja_id', $wilayah->id)->exists()
        || PemeriksaanIbu::whereHas('ibu', function ($query) use ($wilayah) {
            $query->where('wilayah_kerja_id', $wilayah->id);
        })->exists()

        // Data Anak dan seluruh riwayat penginputannya.
        || Anak::whereHas('ibu', function ($query) use ($wilayah) {
            $query->where('wilayah_kerja_id', $wilayah->id);
        })->exists()

        || PemeriksaanPosyandu::whereHas('anak.ibu', function ($query) use ($wilayah) {
            $query->where('wilayah_kerja_id', $wilayah->id);
        })->exists()

        || ImunisasiAnak::whereHas('anak.ibu', function ($query) use ($wilayah) {
            $query->where('wilayah_kerja_id', $wilayah->id);
        })->exists()

        || PemberianVitaminAnak::whereHas('anak.ibu', function ($query) use ($wilayah) {
            $query->where('wilayah_kerja_id', $wilayah->id);
        })->exists()

        // Kegiatan dan jadwal.
        || $wilayah->kegiatanPosyandu()->exists()
        || JadwalPemeriksaan::where('id_wilayah_kerja', $wilayah->id)->exists();
}

private function puskesmasMasihDigunakan(Puskesmas $puskesmas): bool
{
    // Admin yang terhubung langsung dengan Puskesmas.
    if ($puskesmas->admin()->exists()) {
        return true;
    }

    // Periksa seluruh wilayah kerja milik Puskesmas.
    foreach ($puskesmas->wilayahKerja as $wilayah) {
        if ($this->wilayahMasihDigunakan($wilayah)) {
            return true;
        }
    }

    return false;
}

    private function validasiRwBerulang(array $daftarRw): void
    {
        $semuaRw = collect($daftarRw)->pluck('rw_id');

        if ($semuaRw->count() !== $semuaRw->unique()->count()) {
            throw ValidationException::withMessages([
                'desa' => 'RW yang sama tidak boleh dipilih lebih dari satu kali.',
            ]);
        }
    }

    private function buatDataWilayah(
        array $item,
        array $data
    ): array {
        $kelurahan = KelurahanDesa::findOrFail(
            $item['kelurahan_desa_id']
        );

        $rw = Rw::findOrFail($item['rw_id']);

        return [
            'nama_wilayah' => $this->buatNamaWilayah($kelurahan, $rw),
            'kabupaten' => 'Gresik',
            'kecamatan_id' => $data['kecamatan_id'],
            'puskesmas_id' => $data['puskesmas_id'],
            'kelurahan_desa_id' => $kelurahan->id,
            'rw_id' => $rw->id,
        ];
    }

    // Simpan wilayah baru. Proses lama tetap dipertahankan.
>>>>>>> Stashed changes
    public function store(WilayahKerjaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $kelurahan = KelurahanDesa::findOrFail(
            $data['kelurahan_desa_id']
        );

        $rw = Rw::findOrFail($data['rw_id']);

        // Nama wilayah hanya menggunakan Kelurahan/Desa dan RW.
        $data['nama_wilayah'] = $this->buatNamaWilayah($kelurahan, $rw);

        $data['kabupaten'] = 'Gresik';

        if (empty($data['deskripsi'])) {
            $data['deskripsi'] = 'Wilayah kerja '
                . $data['nama_wilayah']
                . ', Kabupaten Gresik.';
        }

<<<<<<< Updated upstream
        WilayahKerja::create($data);
=======
           foreach ($daftarRw as $item) {
            WilayahKerja::create(
                $this->buatDataWilayah($item, $data)
            );
        }

        // Hubungkan Kelurahan/Desa dengan Puskesmas yang dipilih.
        $idKelurahan = collect($daftarRw)
            ->pluck('kelurahan_desa_id')
            ->unique();

        KelurahanDesa::whereIn('id', $idKelurahan)
            ->update([
                'puskesmas_id' => $data['puskesmas_id'],
            ]);
        });
>>>>>>> Stashed changes

        return redirect()
            ->route('superadmin.wilayah-kerja.index')
            ->with('success', 'Data wilayah berhasil ditambahkan.');
    }

    public function edit(WilayahKerja $wilayah): View
    {
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        return view('superadmin.wilayah.edit', compact(
            'wilayah',
            'kecamatans'
        ));
    }

    public function update(
        WilayahKerjaRequest $request,
        WilayahKerja $wilayah
    ): RedirectResponse {
        $data = $request->validated();

        $kelurahan = KelurahanDesa::findOrFail(
            $data['kelurahan_desa_id']
        );

        $rw = Rw::findOrFail($data['rw_id']);

        $kecamatan = Kecamatan::findOrFail(
            $data['kecamatan_id']
        );

<<<<<<< Updated upstream
        // Nama wilayah hanya menggunakan Kelurahan/Desa dan RW.
        $data['nama_wilayah'] = $this->buatNamaWilayah($kelurahan, $rw);
=======
        $kelurahanLama = $wilayahLama
        ->pluck('kelurahan_desa_id')
        ->unique();

        $rwLama = $wilayahLama->keyBy('rw_id');
>>>>>>> Stashed changes

        $data['kabupaten'] = 'Gresik';

        $data['deskripsi'] = 'Wilayah kerja '
            . $data['nama_wilayah']
            . ' yang berada di Kecamatan '
            . $kecamatan->nama_kecamatan
            . ', Kabupaten Gresik.';

<<<<<<< Updated upstream
        $wilayah->update($data);

        return redirect()
            ->route('superadmin.wilayah-kerja.index')
            ->with('success', 'Data wilayah berhasil diperbarui.');
    }

    public function destroy(WilayahKerja $wilayah): RedirectResponse
    {
        if (
            $wilayah->users()->exists()
            || $wilayah->admins()->exists()
            || $wilayah->kegiatanPosyandu()->exists()
            || Ibu::where('wilayah_kerja_id', $wilayah->id)->exists()
            || Bidan::where('wilayah_kerja_id', $wilayah->id)->exists()
            || Kader::where('wilayah_kerja_id', $wilayah->id)->exists()
        ) {
            return back()->with(
                'error',
                'Data tidak dapat dihapus karena masih terkait data lain.'
            );
        }
=======
        // RW yang masih digunakan tidak boleh dihapus.
        foreach ($rwDihapus as $wilayah) {
            if ($this->wilayahMasihDigunakan($wilayah)) {
                throw ValidationException::withMessages([
                    'desa' => 'RW ' . $wilayah->rw->nomor_rw .
                        ' masih digunakan oleh data lain sehingga tidak dapat dihapus.',
                ]);
            }
        }

        // Periksa apakah RW baru sudah terdaftar di Puskesmas lain.
        $rwBaru = $rwDipilih->diff($wilayahLama->pluck('rw_id')->map(fn ($id) => (int) $id));

        if ($rwBaru->isNotEmpty()) {
            $sudahTerdaftar = WilayahKerja::whereIn('rw_id', $rwBaru)
                ->lockForUpdate()
                ->exists();

            if ($sudahTerdaftar) {
                throw ValidationException::withMessages([
                    'desa' => 'Salah satu RW sudah terdaftar sebagai wilayah kerja.',
                ]);
            }
        }

        // Hapus RW lama yang sudah tidak dipilih.
        foreach ($rwDihapus as $wilayah) {
            $wilayah->delete();
        }

        // Simpan RW yang dipilih.
        foreach ($daftarRw as $item) {
            $dataWilayah = $this->buatDataWilayah($item, $data);

            $rwId = (int) $item['rw_id'];

            if ($rwLama->has($rwId)) {
                // RW lama diperbarui, bukan dibuat ulang.
                $rwLama[$rwId]->update($dataWilayah);
            } else {
                // RW baru ditambahkan.
                WilayahKerja::create($dataWilayah);
            }
        }
        // Hubungkan Kelurahan/Desa yang dipilih dengan Puskesmas.
        $idKelurahanDipilih = collect($daftarRw)
            ->pluck('kelurahan_desa_id')
            ->unique();

        KelurahanDesa::whereIn('id', $idKelurahanDipilih)
            ->update([
                'puskesmas_id' => $puskesmas->id,
            ]);
            });

            return redirect()
                ->route('superadmin.wilayah-kerja.index')
                ->with('success', 'Wilayah kerja berhasil diperbarui.');
}

    // Hapus Puskesmas hanya jika belum memiliki data terkait.
// Hapus wilayah kerja tanpa menghapus data master Puskesmas.
public function destroy(Puskesmas $puskesmas): RedirectResponse
{
    $puskesmas->load('wilayahKerja');

    // Tidak boleh dihapus jika masih memiliki akun atau data SI-KIA.
    if ($this->puskesmasMasihDigunakan($puskesmas)) {
        return back()->with(
            'error',
            'Wilayah kerja tidak dapat dihapus karena masih memiliki akun atau data SI-KIA yang terkait.'
        );
    }

    DB::transaction(function () use ($puskesmas) {
        foreach ($puskesmas->wilayahKerja as $wilayah) {
            $wilayah->delete();
        }

        // Jangan menghapus Puskesmas.
        // Jangan menghapus Kelurahan/Desa.
    });

    return redirect()
        ->route('superadmin.wilayah-kerja.index')
        ->with(
            'success',
            'Wilayah kerja berhasil dihapus.'
        );
}

  // Mengambil Puskesmas berdasarkan Kecamatan.
public function getPuskesmas(Request $request): JsonResponse
{
    $request->validate([
        'kecamatan_id' => ['required', 'exists:kecamatan,id'],
    ]);
>>>>>>> Stashed changes

        $wilayah->delete();

        return redirect()
            ->route('superadmin.wilayah-kerja.index')
            ->with('success', 'Data wilayah berhasil dihapus.');
    }

    // DROPDOWN PUSKESMAS BERDASARKAN KECAMATAN.

    public function getPuskesmas(Request $request): JsonResponse
    {
        $request->validate([
            'kecamatan_id' => [
                'required',
                'integer',
                'exists:kecamatan,id',
            ],
        ]);

        return response()->json(
            Puskesmas::where('kecamatan_id', $request->kecamatan_id)
                ->orderBy('nama_puskesmas')
                ->get(['id', 'nama_puskesmas'])
        );
    }

    // DROPDOWN KELURAHAN/DESA BERDASARKAN PUSKESMAS.

<<<<<<< Updated upstream
    public function getKelurahanDesa(Request $request): JsonResponse
    {
        $request->validate([
            'puskesmas_id' => [
                'required',
                'integer',
                'exists:puskesmas,id',
            ],
        ]);

        return response()->json(
            KelurahanDesa::where('puskesmas_id', $request->puskesmas_id)
                ->orderBy('nama_kelurahan_desa')
                ->get(['id', 'nama_kelurahan_desa'])
        );
    }
=======
  // Dropdown Desa/Kelurahan.
public function getKelurahanDesa(Request $request): JsonResponse
{
    $request->validate([
        'puskesmas_id' => ['required', 'exists:puskesmas,id'],
    ]);

    return response()->json(
        KelurahanDesa::where(function ($query) use ($request) {
            $query->whereNull('puskesmas_id')
                ->orWhere('puskesmas_id', $request->puskesmas_id);
        })
            ->orderBy('nama_kelurahan_desa')
            ->get(['id', 'nama_kelurahan_desa', 'jenis'])
    );
}
>>>>>>> Stashed changes

    // DROPDOWN RW BERDASARKAN KELURAHAN/DESA.

    public function getRw(Request $request): JsonResponse
    {
        $request->validate([
            'kelurahan_desa_id' => [
                'required',
                'integer',
                'exists:kelurahan_desa,id',
            ],
        ]);

        return response()->json(
            Rw::where('kelurahan_desa_id', $request->kelurahan_desa_id)
                ->orderBy('nomor_rw')
                ->get(['id', 'nomor_rw'])
        );
    }

    // INFORMASI SELURUH RT DI DALAM RW TERPILIH.

    public function getRt(Request $request): JsonResponse
    {
        $request->validate([
            'rw_id' => [
                'required',
                'integer',
                'exists:rw,id',
            ],
        ]);

        return response()->json(
            Rt::where('rw_id', $request->rw_id)
                ->orderBy('nomor_rt')
                ->get(['id', 'nomor_rt'])
        );
    }
}
