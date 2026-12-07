<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WilayahKerja;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\StatusKehamilanEnum;
use App\Http\Requests\AnakRequest;
use App\Models\Anak;
use App\Models\Ibu;
use App\Models\StandarBBU;
use App\Models\StandarLKU;
use App\Models\PemeriksaanPosyandu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DataAnakController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Ibu hanya melihat data anak miliknya sendiri.
        if ($user->isOrangTua()) {
            $ibu = Ibu::query()
                ->where('user_id', $user->id)
                ->firstOrFail();

            $anaks = $ibu->anak()
                ->with(['ibu.user', 'ibu.wilayahKerja'])
                ->orderBy('tgl_lahir')
                ->get();

            // Ambil semua pemeriksaan, termasuk tanpa kegiatan Posyandu.
            $riwayatSemuaAnak = PemeriksaanPosyandu::query()
                ->with('kegiatan')
                ->whereIn('anak_id', $anaks->modelKeys())
                ->orderBy('tgl_pemeriksaan')
                ->orderBy('id')
                ->get()
                ->groupBy('anak_id');

            $standarMedianSemua = [
                'L' => $this->standarMedianAnak(
                    new Anak(['jenis_kelamin' => 'L'])
                ),
                'P' => $this->standarMedianAnak(
                    new Anak(['jenis_kelamin' => 'P'])
                ),
            ];

            $detailAnak = $anaks->map(function ($anak) use (
                $riwayatSemuaAnak,
                $standarMedianSemua
            ) {
                $riwayatPemeriksaan = ($riwayatSemuaAnak->get($anak->id) ?? collect())
                    ->values();

                return [
                    'anak' => $anak,
                    'riwayatPemeriksaan' => $riwayatPemeriksaan,
                    'pemeriksaanTerakhir' => $riwayatPemeriksaan->last(),
                    'standarMedian' => $standarMedianSemua[$anak->jenis_kelamin] ?? [],
                ];
            });

            return view('data-anak.ibu-semua', [
                'detailAnak' => $detailAnak,
                'base' => 'ibu',
            ]);
        }

        // Data Anak untuk Admin, Bidan, dan Kader.
        $anaks = Anak::query()
            ->visibleTo($user)
            ->with(['ibu.user', 'ibu.wilayahKerja'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . $request->input('search') . '%';

                $query->where(function ($q) use ($search) {
                    $q->where('nama_anak', 'like', $search)
                        ->orWhere('nik_anak', 'like', $search);
                });
            })
            ->when($request->filled('wilayah_kerja_id'), function ($query) use ($request, $user) {
                // Pastikan wilayah yang dipilih termasuk cakupan pengguna.
                $wilayahId = $this->wilayahQuery($user)
                    ->whereKey($request->integer('wilayah_kerja_id'))
                    ->value('id');

                $query->whereHas('ibu', function ($ibuQuery) use ($wilayahId) {
                    if ($wilayahId) {
                        $ibuQuery->where('wilayah_kerja_id', $wilayahId);
                    } else {
                        $ibuQuery->whereRaw('1 = 0');
                    }
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('data-anak.index', [
            'anaks' => $anaks,
            'wilayahs' => $this->wilayahs($user),
            'base' => $this->base($request),
        ]);
    }

    public function create(Request $request): View
    {
        $ibus = $this->ibus($request->user());

        $selectedIbuId = $request->query('ibu_id');

        if ($selectedIbuId) {
            $ibuTerpilih = $ibus->firstWhere('id', (int) $selectedIbuId);

            abort_unless($ibuTerpilih, 403, 'Ibu tidak ditemukan atau akses ditolak.');
        }

        return view('data-anak.create', [
            'ibus' => $ibus,
            'selectedIbuId' => $selectedIbuId,
        ]);
    }

    public function store(AnakRequest $request): RedirectResponse
    {
        $data = $request->validated();

        abort_unless(
            Ibu::visibleTo($request->user())
                ->whereKey($data['ibu_id'])
                ->exists(),
            403,
            'Akses ditolak.'
        );

        Anak::create($data);

        $kembaliKeIbuId = $request->input('kembali_ke_ibu_id');

        if ($kembaliKeIbuId) {
            $ibu = Ibu::visibleTo($request->user())
                ->whereKey($kembaliKeIbuId)
                ->first();

            if ($ibu && (int) $ibu->id === (int) $data['ibu_id']) {
                return redirect()
                    ->route('admin.data-ibu.show', $ibu)
                    ->with('success', 'Data anak berhasil ditambahkan.');
            }
        }

        return redirect()
            ->route($this->base($request) . '.data-anak.index')
            ->with('success', 'Data anak berhasil ditambahkan.');
    }

    public function show(Request $request, Anak $anak): View
    {
        $user = $request->user();

        // Ibu hanya boleh membuka detail anak yang terhubung dengannya.
        if ($user->isOrangTua()) {
            $anakMilikIbu = Anak::query()
                ->whereKey($anak->id)
                ->whereHas('ibu', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->exists();

            abort_unless(
                $anakMilikIbu,
                403,
                'Akses ditolak. Anak bukan milik akun Anda.'
            );
        } else {
            // Admin, Super Admin, Bidan, dan Kader mengikuti cakupan akses.
            abort_unless(
                Anak::visibleTo($user)
                    ->whereKey($anak->id)
                    ->exists(),
                403,
                'Akses ditolak.'
            );
        }

        $anak->load([
            'ibu.user',
            'ibu.wilayahKerja',
        ]);

        // Ambil semua pemeriksaan, termasuk kegiatan_posyandu_id NULL.
        $riwayatPemeriksaan = PemeriksaanPosyandu::query()
            ->with('kegiatan')
            ->where('anak_id', $anak->id)
            ->orderBy('tgl_pemeriksaan')
            ->orderBy('id')
            ->get();

        $pemeriksaanTerakhir = $riwayatPemeriksaan->last();

        return view('data-anak.show', [
            'anak' => $anak,
            'base' => $this->base($request),
            'riwayatPemeriksaan' => $riwayatPemeriksaan,
            'pemeriksaanTerakhir' => $pemeriksaanTerakhir,
            'standarMedian' => $this->standarMedianAnak($anak),
        ]);
    }

   
public function detailStatus(Request $request, Anak $anak): View
{
    $user = $request->user();

    // Ibu hanya boleh melihat status anak miliknya sendiri.
    if ($user->isOrangTua()) {
        $anakMilikIbu = Anak::query()
            ->whereKey($anak->id)
            ->whereHas('ibu', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->exists();

        abort_unless(
            $anakMilikIbu,
            403,
            'Akses ditolak. Anak bukan milik akun Anda.'
        );
    } else {
        abort_unless(
            Anak::visibleTo($user)
                ->whereKey($anak->id)
                ->exists(),
            403,
            'Akses ditolak.'
        );
    }

    $anak->load('ibu.user');

    // Ambil pemeriksaan terakhir beserta data imunisasi dan vitamin.
    $pemeriksaanTerakhir = PemeriksaanPosyandu::query()
        ->with([
            'kegiatan',
            'imunisasiAnak.jadwalImunisasi',
            'jadwalVitamin',
        ])
        ->where('anak_id', $anak->id)
        ->orderByDesc('tgl_pemeriksaan')
        ->orderByDesc('id')
        ->first();

    return view('data-anak.detail-status', [
        'anak' => $anak,
        'base' => $this->base($request),
        'pemeriksaan' => $pemeriksaanTerakhir,
    ]);
}


    public function edit(Request $request, Anak $anak): View
    {
        abort_unless(
            Anak::visibleTo($request->user())->whereKey($anak->id)->exists(),
            403,
            'Akses ditolak.'
        );

        return view('data-anak.edit', [
            'anak' => $anak,
            'ibus' => $this->ibus($request->user()),
        ]);
    }

    public function update(AnakRequest $request, Anak $anak): RedirectResponse
    {
        $data = $request->validated();

        abort_unless(
            Anak::visibleTo($request->user())->whereKey($anak->id)->exists(),
            403,
            'Akses ditolak.'
        );

        abort_unless(
            Ibu::visibleTo($request->user())
                ->whereKey($data['ibu_id'])
                ->exists(),
            403,
            'Akses ditolak.'
        );

        $anak->update($data);

        return redirect()
            ->route($this->base($request) . '.data-anak.index')
            ->with('success', 'Data anak berhasil diperbarui.');
    }

    /**
     * Mengambil wilayah yang boleh diakses pengguna.
     *
     * Admin      : wilayah dalam Puskesmas miliknya.
     * SuperAdmin : seluruh wilayah.
     * Bidan      : wilayah penugasannya.
     * Kader      : wilayah penugasannya.
     */
    private function wilayahQuery(User $user): Builder
    {
        $query = WilayahKerja::query();

        if ($user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isAdmin()) {
            $user->loadMissing('admin');

            $puskesmasId = $user->admin?->puskesmas_id;

            return $puskesmasId
                ? $query->where('puskesmas_id', $puskesmasId)
                : $query->whereRaw('1 = 0');
        }

        $user->loadMissing(['bidan', 'kader']);

        $wilayahId = $user->bidan?->wilayah_kerja_id
            ?? $user->kader?->wilayah_kerja_id
            ?? $user->wilayah_kerja_id;

        return $wilayahId
            ? $query->where('id', $wilayahId)
            : $query->whereRaw('1 = 0');
    }

    /**
     * Mengambil daftar wilayah sesuai hak akses pengguna.
     */
    private function wilayahs(User $user)
    {
        return $this->wilayahQuery($user)
            ->orderBy('nama_wilayah')
            ->get();
    }

    private function base(Request $request): string
    {
        return Str::before($request->route()->getName(), '.');
    }

    private function ibus($user)
    {
        return Ibu::query()
            ->visibleTo($user)
            ->where(
                'status_kehamilan',
                StatusKehamilanEnum::Melahirkan->value
            )
            ->with('user')
            ->get()
            ->sortBy(fn ($i) => $i->user?->name)
            ->values();
    }
    /**
 * Mengambil median WHO berdasarkan jenis kelamin anak.
 */
private function standarMedianAnak(Anak $anak): array
{
    $jenisKelamin = $anak->jenis_kelamin;

    $standarBBU = \Illuminate\Support\Facades\Schema::hasTable('standar_bbu')
        ? StandarBBU::query()
            ->where('jenis_kelamin', $jenisKelamin)
            ->pluck('median', 'umur_bulan')
        : collect();

    $standarTBU = \Illuminate\Support\Facades\Schema::hasTable('standar_tbu')
        ? \App\Models\StandarTBU::query()
            ->where('jenis_kelamin', $jenisKelamin)
            ->pluck('median', 'umur_bulan')
        : collect();

    $standarLKU = \Illuminate\Support\Facades\Schema::hasTable('standar_lku')
        ? StandarLKU::query()
            ->where('jenis_kelamin', $jenisKelamin)
            ->pluck('median', 'umur_bulan')
        : collect();

    return [
        'berat_badan' => $standarBBU,
        'tinggi_badan' => $standarTBU,
        'lingkar_kepala' => $standarLKU,
    ];
}
}
