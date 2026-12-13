<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WilayahKerjaRequest;
use App\Models\Bidan;
use App\Models\Ibu;
use App\Models\JadwalPemeriksaan;
use App\Models\Kecamatan;
use App\Models\Kader;
use App\Models\KelurahanDesa;
use App\Models\Puskesmas;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\WilayahKerja;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WilayahKerjaController extends Controller
{
    public function index(Request $request): View
    {
        $wilayahs = WilayahKerja::query()
            ->with([
                'masterKecamatan',
                'puskesmas',
                'kelurahanDesa',
                'rw',
            ])
            ->withCount('admins')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . $request->search . '%';

                $query->where(function ($q) use ($search) {
                    $q->where('nama_wilayah', 'like', $search)
                        ->orWhereHas('kelurahanDesa', function ($desa) use ($search) {
                            $desa->where('nama_kelurahan_desa', 'like', $search);
                        })
                        ->orWhereHas('masterKecamatan', function ($kecamatan) use ($search) {
                            $kecamatan->where('nama_kecamatan', 'like', $search);
                        });
                });
            })
            ->when($request->filled('puskesmas_id'), function ($query) use ($request) {
                $query->where('puskesmas_id', $request->puskesmas_id);
            })
            ->orderByDesc('id')
            ->get();

        $puskesmasList = Puskesmas::orderBy('nama_puskesmas')->get();

        return view('superadmin.wilayah.index', compact(
            'wilayahs',
            'puskesmasList'
        ));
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

        return $awalan . ' ' . trim($kelurahan->nama_kelurahan_desa)
            . ' RW ' . $rw->nomor_rw;
    }

    private function ambilDaftarRw(array $data): array
    {
        $daftar = [];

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
            || $wilayah->kegiatanPosyandu()->exists()
            || Ibu::where('wilayah_kerja_id', $wilayah->id)->exists()
            || Bidan::where('wilayah_kerja_id', $wilayah->id)->exists()
            || Kader::where('wilayah_kerja_id', $wilayah->id)->exists()
            || JadwalPemeriksaan::where('id_wilayah_kerja', $wilayah->id)->exists();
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

    public function store(WilayahKerjaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $daftarRw = $this->ambilDaftarRw($data);

        $this->validasiRwBerulang($daftarRw);

        $semuaRw = collect($daftarRw)->pluck('rw_id');

        DB::transaction(function () use ($data, $daftarRw, $semuaRw) {

            $sudahTerdaftar = WilayahKerja::whereIn('rw_id', $semuaRw)
                ->lockForUpdate()
                ->exists();

            if ($sudahTerdaftar) {
                throw ValidationException::withMessages([
                    'desa' => 'Salah satu RW sudah terdaftar sebagai wilayah kerja.',
                ]);
            }

            foreach ($daftarRw as $item) {
                WilayahKerja::create(
                    $this->buatDataWilayah($item, $data)
                );
            }
        });

        return redirect()
            ->route('superadmin.wilayah-kerja.index')
            ->with('success', 'Data wilayah berhasil ditambahkan.');
    }

    public function edit(WilayahKerja $wilayah): View
    {
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        $wilayahs = WilayahKerja::with(['kelurahanDesa', 'rw'])
            ->where('puskesmas_id', $wilayah->puskesmas_id)
            ->orderBy('kelurahan_desa_id')
            ->orderBy('rw_id')
            ->get();

        $desaTerpilih = $wilayahs
            ->groupBy('kelurahan_desa_id')
            ->map(function ($items) {
                return [
                    'kelurahan_desa_id' => $items->first()->kelurahan_desa_id,
                    'rw_ids' => $items->pluck('rw_id')->values()->all(),
                ];
            })
            ->values();

        return view('superadmin.wilayah.edit', compact(
            'wilayah',
            'wilayahs',
            'desaTerpilih',
            'kecamatans'
        ));
    }

    public function update(
        WilayahKerjaRequest $request,
        WilayahKerja $wilayah
    ): RedirectResponse {
        $data = $request->validated();

        if ((int) $data['puskesmas_id'] !== (int) $wilayah->puskesmas_id) {
            throw ValidationException::withMessages([
                'puskesmas_id' => 'Puskesmas pada data yang sudah dibuat tidak dapat diganti melalui Edit wilayah.',
            ]);
        }

        $daftarRw = $this->ambilDaftarRw($data);
        $this->validasiRwBerulang($daftarRw);

        $semuaRw = collect($daftarRw)->pluck('rw_id');

        DB::transaction(function () use (
            $wilayah,
            $data,
            $daftarRw,
            $semuaRw
        ) {
            $wilayahLama = WilayahKerja::where(
                'puskesmas_id',
                $wilayah->puskesmas_id
            )
                ->lockForUpdate()
                ->get();

            $idWilayahLama = $wilayahLama->pluck('id');

            $rwMilikWilayahLain = WilayahKerja::whereIn('rw_id', $semuaRw)
                ->whereNotIn('id', $idWilayahLama)
                ->exists();

            if ($rwMilikWilayahLain) {
                throw ValidationException::withMessages([
                    'desa' => 'Salah satu RW sudah terdaftar pada wilayah kerja lain.',
                ]);
            }

            $rwTerpilih = $semuaRw->all();

            // Cegah penghapusan wilayah yang masih digunakan.
            foreach ($wilayahLama as $dataLama) {
                if (
                    !in_array($dataLama->rw_id, $rwTerpilih)
                    && $this->wilayahMasihDigunakan($dataLama)
                ) {
                    throw ValidationException::withMessages([
                        'desa' => 'Ada RW yang masih digunakan oleh pengguna atau kegiatan. RW tersebut tidak dapat dihapus dari pilihan.',
                    ]);
                }
            }

            // Perbarui RW yang sudah ada dan tambahkan RW baru.
            foreach ($daftarRw as $item) {
                $dataWilayah = $this->buatDataWilayah($item, $data);

                $dataLama = $wilayahLama->firstWhere(
                    'rw_id',
                    $item['rw_id']
                );

                if ($dataLama) {
                    $dataLama->update($dataWilayah);
                } else {
                    WilayahKerja::create($dataWilayah);
                }
            }

            // Hapus hanya RW lama yang tidak lagi dipilih dan tidak digunakan.
            foreach ($wilayahLama as $dataLama) {
                if (!in_array($dataLama->rw_id, $rwTerpilih)) {
                    $dataLama->delete();
                }
            }
        });

        return redirect()
            ->route('superadmin.wilayah-kerja.index')
            ->with('success', 'Data wilayah berhasil diperbarui.');
    }

    public function destroy(WilayahKerja $wilayah): RedirectResponse
    {
        if ($this->wilayahMasihDigunakan($wilayah)) {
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

    public function getPuskesmas(Request $request): JsonResponse
    {
        $request->validate([
            'kecamatan_id' => ['required', 'exists:kecamatan,id'],
        ]);

        return response()->json(
            Puskesmas::where('kecamatan_id', $request->kecamatan_id)
                ->orderBy('nama_puskesmas')
                ->get(['id', 'nama_puskesmas'])
        );
    }

    public function getKelurahanDesa(Request $request): JsonResponse
    {
        $request->validate([
            'puskesmas_id' => ['required', 'exists:puskesmas,id'],
        ]);

        return response()->json(
            KelurahanDesa::where('puskesmas_id', $request->puskesmas_id)
                ->orderBy('nama_kelurahan_desa')
                ->get(['id', 'nama_kelurahan_desa', 'jenis'])
        );
    }

    public function getRw(Request $request): JsonResponse
    {
        $request->validate([
            'kelurahan_desa_id' => ['required', 'exists:kelurahan_desa,id'],
        ]);

        return response()->json(
            Rw::where('kelurahan_desa_id', $request->kelurahan_desa_id)
                ->orderBy('nomor_rw')
                ->get(['id', 'nomor_rw'])
        );
    }

    public function getRt(Request $request): JsonResponse
    {
        $request->validate([
            'rw_id' => ['required', 'exists:rw,id'],
        ]);

        return response()->json(
            Rt::where('rw_id', $request->rw_id)
                ->orderBy('nomor_rt')
                ->get(['id', 'nomor_rt'])
        );
    }
}
