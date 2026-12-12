<?php

namespace App\Http\Controllers\SuperAdmin;

use Illuminate\Support\Facades\DB;
use App\Models\JadwalPemeriksaan;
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

        return view('superadmin.wilayah.index', compact('wilayahs'));
    }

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


  
public function store(WilayahKerjaRequest $request): RedirectResponse
{
    $data = $request->validated();

    DB::transaction(function () use ($data) {
        foreach ($data['wilayah'] as $item) {
            $kelurahan = KelurahanDesa::findOrFail(
                $item['kelurahan_desa_id']
            );

            $rw = Rw::findOrFail($item['rw_id']);

            $item['nama_wilayah'] = $this->buatNamaWilayah(
                $kelurahan,
                $rw
            );

            $item['kabupaten'] = 'Gresik';

            if (empty($item['deskripsi'])) {
                $item['deskripsi'] = 'Wilayah kerja '
                    . $item['nama_wilayah']
                    . ', Kabupaten Gresik.';
            }

            WilayahKerja::create($item);
        }
    });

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

        // Nama wilayah hanya menggunakan Kelurahan/Desa dan RW.
        $data['nama_wilayah'] = $this->buatNamaWilayah($kelurahan, $rw);

        $data['kabupaten'] = 'Gresik';

        $data['deskripsi'] = 'Wilayah kerja '
            . $data['nama_wilayah']
            . ' yang berada di Kecamatan '
            . $kecamatan->nama_kecamatan
            . ', Kabupaten Gresik.';

        $wilayah->update($data);

        return redirect()
            ->route('superadmin.wilayah-kerja.index')
            ->with('success', 'Data wilayah berhasil diperbarui.');
    }

public function destroy(WilayahKerja $wilayah): RedirectResponse
{
    // Cek apakah wilayah masih digunakan oleh data lain.
    $masihDigunakan =
        $wilayah->users()->exists()
        || $wilayah->admins()->exists()
        || $wilayah->kegiatanPosyandu()->exists()
        || Ibu::where('wilayah_kerja_id', $wilayah->id)->exists()
        || Bidan::where('wilayah_kerja_id', $wilayah->id)->exists()
        || Kader::where('wilayah_kerja_id', $wilayah->id)->exists()
        || JadwalPemeriksaan::where(
            'id_wilayah_kerja',
            $wilayah->id
        )->exists();

    if ($masihDigunakan) {
        return back()->with(
            'error',
            'Data wilayah tidak dapat dihapus karena masih digunakan oleh data pengguna, kegiatan Posyandu, atau jadwal pemeriksaan.'
        );
    }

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
