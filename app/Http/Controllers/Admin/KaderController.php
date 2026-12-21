<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleEnum;
use App\Enums\UserStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePetugasRequest;
use App\Http\Requests\Admin\UpdatePetugasRequest;
use App\Models\Kader;
use App\Models\KelurahanDesa;
use App\Models\User;
use App\Models\WilayahKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KaderController extends Controller
{
    /**
     * Menampilkan daftar Kader dalam Puskesmas Admin.
     */
    public function index(Request $request): View
    {
        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if(
            $puskesmasId === null,
            403,
            'Admin belum memiliki Puskesmas.'
        );

        $search = trim((string) $request->query('search', ''));

        $kaders = User::query()
            ->role(RoleEnum::Kader->value)
            ->with([
                'kader.kelurahanDesa',
                'kader.wilayahKerja.kelurahanDesa',
                'kader.wilayahKerja.puskesmas',
            ])
            ->whereHas('kader.kelurahanDesa', function ($query) use ($puskesmasId) {
                $query->where('puskesmas_id', $puskesmasId);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('kader.kelurahanDesa', function ($desaQuery) use ($search) {
                            $desaQuery->where(
                                'nama_kelurahan_desa',
                                'like',
                                "%{$search}%"
                            );
                        });
                });
            })
            ->when(
                $request->filled('kelurahan_desa_id'),
                function ($query) use ($request, $puskesmasId) {
                    $query->whereHas('kader.kelurahanDesa', function ($desaQuery) use ($request, $puskesmasId) {
                        $desaQuery
                            ->where('puskesmas_id', $puskesmasId)
                            ->where('id', $request->integer('kelurahan_desa_id'));
                    });
                }
            )
            ->when(
                ! $request->filled('kelurahan_desa_id') && $request->filled('wilayah_kerja_id'),
                function ($query) use ($request, $puskesmasId) {
                    $query->whereHas('kader.wilayahKerja', function ($wilayahQuery) use ($request, $puskesmasId) {
                        $wilayahQuery
                            ->where('puskesmas_id', $puskesmasId)
                            ->where('id', $request->integer('wilayah_kerja_id'));
                    });
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.kader.index', [
            'kaders' => $kaders,
            'wilayahs' => $this->wilayahs($puskesmasId),
            'kelurahans' => $this->kelurahans($puskesmasId),
        ]);
    }

    /**
     * Menampilkan form tambah Kader.
     */
    public function create(Request $request): View
    {
        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if(
            $puskesmasId === null,
            403,
            'Admin belum memiliki Puskesmas.'
        );

        return view('admin.kader.create', [
            'kader' => new User(),
            'wilayahs' => $this->wilayahs($puskesmasId),
            'kelurahans' => $this->kelurahans($puskesmasId),
        ]);
    }

    /**
     * Menyimpan Kader baru.
     */
    public function store(StorePetugasRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if(
            $puskesmasId === null,
            403,
            'Admin belum memiliki Puskesmas.'
        );

        $kelurahanId = (int) $data['kelurahan_desa_id'];

        $this->pastikanKelurahanMilikPuskesmas(
            $kelurahanId,
            $puskesmasId
        );

        DB::transaction(function () use ($data, $kelurahanId) {

            // Mengunci Kelurahan agar batas maksimal Kader tetap aman.
            KelurahanDesa::query()
                ->whereKey($kelurahanId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanKapasitasKader($kelurahanId);

            // Mengambil salah satu RW sebagai penghubung fitur lama.
            $wilayahId = $this->ambilWilayahJembatan($kelurahanId);

            $kader = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'status' => UserStatusEnum::Active->value,
            ]);

            $kader->assignRole(RoleEnum::Kader->value);

            $kader->kader()->updateOrCreate(
                [],
                [
                    'kelurahan_desa_id' => $kelurahanId,
                    'wilayah_kerja_id' => $wilayahId,
                ]
            );

            // Jembatan sementara untuk fitur lama.
            $kader->forceFill([
                'wilayah_kerja_id' => $wilayahId,
            ])->save();
        });

        return redirect()
            ->route('admin.kader.index')
            ->with('success', 'Data kader berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit Kader.
     */
    public function edit(Request $request, User $kader): View
    {
        abort_unless(
            $kader->hasRole(RoleEnum::Kader->value),
            404
        );

        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if(
            $puskesmasId === null,
            403,
            'Admin belum memiliki Puskesmas.'
        );

        $this->pastikanKaderMilikPuskesmas(
            $kader,
            $puskesmasId
        );

        return view('admin.kader.edit', [
            'kader' => $kader->load([
                'kader.kelurahanDesa',
                'kader.wilayahKerja.kelurahanDesa',
                'kader.wilayahKerja.puskesmas',
            ]),
            'wilayahs' => $this->wilayahs($puskesmasId),
            'kelurahans' => $this->kelurahans($puskesmasId),
        ]);
    }

    /**
     * Memperbarui data Kader.
     */
    public function update(
        UpdatePetugasRequest $request,
        User $kader
    ): RedirectResponse {
        abort_unless(
            $kader->hasRole(RoleEnum::Kader->value),
            404
        );

        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if(
            $puskesmasId === null,
            403,
            'Admin belum memiliki Puskesmas.'
        );

        $this->pastikanKaderMilikPuskesmas(
            $kader,
            $puskesmasId
        );

        $data = $request->validated();
        $kelurahanId = (int) $data['kelurahan_desa_id'];

        $this->pastikanKelurahanMilikPuskesmas(
            $kelurahanId,
            $puskesmasId
        );

        DB::transaction(function () use ($data, $kader, $kelurahanId) {

            // Mengunci Kelurahan tujuan sebelum memeriksa kapasitas.
            KelurahanDesa::query()
                ->whereKey($kelurahanId)
                ->lockForUpdate()
                ->firstOrFail();

            $currentKaderId = $kader->kader?->id;

            $this->pastikanKapasitasKader(
                $kelurahanId,
                $currentKaderId
            );

            $wilayahId = $this->ambilWilayahJembatan($kelurahanId);

            $kader->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            if (! empty($data['password'])) {
                $kader->password = $data['password'];
            }

            $kader->save();

            $kader->kader()->updateOrCreate(
                [],
                [
                    'kelurahan_desa_id' => $kelurahanId,
                    'wilayah_kerja_id' => $wilayahId,
                ]
            );

            // Perbarui jembatan sementara.
            $kader->forceFill([
                'wilayah_kerja_id' => $wilayahId,
            ])->save();
        });

        return redirect()
            ->route('admin.kader.index')
            ->with('success', 'Data kader berhasil diperbarui.');
    }

    /**
     * Menghapus akun Kader.
     */
    public function destroy(User $kader): RedirectResponse
    {
        abort_unless(
            $kader->hasRole(RoleEnum::Kader->value),
            404
        );

        $puskesmasId = auth()->user()->managedPuskesmasId();

        abort_if(
            $puskesmasId === null,
            403,
            'Admin belum memiliki Puskesmas.'
        );

        $this->pastikanKaderMilikPuskesmas(
            $kader,
            $puskesmasId
        );

        if ($kader->id === auth()->id()) {
            return back()->with(
                'error',
                'Anda tidak dapat menghapus akun sendiri.'
            );
        }

        DB::transaction(function () use ($kader) {
            $kader->tokens()->delete();
            $kader->kader()->delete();
            $kader->syncRoles([]);
            $kader->delete();
        });

        return redirect()
            ->route('admin.kader.index')
            ->with('success', 'Data kader berhasil dihapus.');
    }

    /**
     * Mengambil wilayah kerja dalam Puskesmas Admin.
     * Dipertahankan untuk kebutuhan halaman lama.
     */
<<<<<<< Updated upstream
    private function wilayahs(int $puskesmasId)
    {
        return WilayahKerja::query()
            ->with([
                'kecamatan',
                'puskesmas',
                'kelurahanDesa',
            ])
            ->where('puskesmas_id', $puskesmasId)
            ->orderBy('id')
            ->get();
    }
=======
        private function wilayahs(int $puskesmasId)
        {
            return WilayahKerja::query()
                ->with([
                    'masterKecamatan',
                    'puskesmas',
                    'kelurahanDesa',
                    'rw.rt',
                ])
                ->where('puskesmas_id', $puskesmasId)
                ->orderBy('id')
                ->get();
        }
>>>>>>> Stashed changes

    /**
     * Mengambil daftar Kelurahan/Desa dalam Puskesmas Admin.
     */
    private function kelurahans(int $puskesmasId)
    {
        return KelurahanDesa::query()
            ->where('puskesmas_id', $puskesmasId)
            ->orderBy('nama_kelurahan_desa')
            ->get();
    }

    /**
     * Memastikan Kelurahan/Desa berada di Puskesmas Admin.
     */
    private function pastikanKelurahanMilikPuskesmas(
        int $kelurahanId,
        int $puskesmasId
    ): void {
        $sesuai = KelurahanDesa::query()
            ->whereKey($kelurahanId)
            ->where('puskesmas_id', $puskesmasId)
            ->exists();

        if (! $sesuai) {
            throw ValidationException::withMessages([
                'kelurahan_desa_id' =>
                    'Kelurahan/Desa yang dipilih tidak termasuk Puskesmas Anda.',
            ]);
        }
    }

    /**
     * Mengambil salah satu RW sebagai penghubung sementara.
     */
private function ambilWilayahJembatan(int $kelurahanId): ?int
{
    return WilayahKerja::query()
        ->where('kelurahan_desa_id', $kelurahanId)
        ->orderBy('id')
        ->value('id');
}

    /**
     * Memastikan Kader yang dikelola berada di Puskesmas Admin.
     */
    private function pastikanKaderMilikPuskesmas(
        User $kader,
        int $puskesmasId
    ): void {
        $sesuai = Kader::query()
            ->where('user_id', $kader->id)
            ->whereHas('kelurahanDesa', function ($query) use ($puskesmasId) {
                $query->where('puskesmas_id', $puskesmasId);
            })
            ->exists();

        abort_unless($sesuai, 403);
    }

    /**
     * Memastikan satu Kelurahan tidak memiliki lebih dari 5 Kader.
     *
     * Harus dipanggil di dalam DB::transaction().
     */
    private function pastikanKapasitasKader(
        int $kelurahanId,
        ?int $excludeKaderId = null
    ): void {
        $jumlahKader = Kader::query()
            ->where('kelurahan_desa_id', $kelurahanId)
            ->when(
                $excludeKaderId !== null,
                fn ($query) => $query->where('id', '!=', $excludeKaderId)
            )
            ->count();

        if ($jumlahKader >= 5) {
            throw ValidationException::withMessages([
                'kelurahan_desa_id' =>
                    'Kelurahan/Desa ini sudah mencapai batas maksimal 5 kader.',
            ]);
        }
    }
}