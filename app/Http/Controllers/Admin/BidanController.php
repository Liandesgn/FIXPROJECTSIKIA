<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleEnum;
use App\Enums\UserStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePetugasRequest;
use App\Http\Requests\Admin\UpdatePetugasRequest;
use App\Models\Bidan;
use App\Models\KelurahanDesa;
use App\Models\User;
use App\Models\WilayahKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BidanController extends Controller
{
    public function index(Request $request): View
    {
        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if($puskesmasId === null, 403, 'Admin belum memiliki Puskesmas.');

        $search = trim((string) $request->query('search', ''));

        $bidans = User::query()
            ->role(RoleEnum::Bidan->value)
            ->with([
                'bidan.kelurahanDesa',
                'bidan.wilayahKerja.kelurahanDesa',
                'bidan.wilayahKerja.puskesmas',
            ])
            ->whereHas('bidan.kelurahanDesa', function ($query) use ($puskesmasId) {
                $query->where('puskesmas_id', $puskesmasId);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('bidan.kelurahanDesa', function ($desaQuery) use ($search) {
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
                    $query->whereHas('bidan.kelurahanDesa', function ($desaQuery) use ($request, $puskesmasId) {
                        $desaQuery
                            ->where('puskesmas_id', $puskesmasId)
                            ->where('id', $request->integer('kelurahan_desa_id'));
                    });
                }
            )
            ->when(
                ! $request->filled('kelurahan_desa_id') && $request->filled('wilayah_kerja_id'),
                function ($query) use ($request, $puskesmasId) {
                    $query->whereHas('bidan.wilayahKerja', function ($wilayahQuery) use ($request, $puskesmasId) {
                        $wilayahQuery
                            ->where('puskesmas_id', $puskesmasId)
                            ->where('id', $request->integer('wilayah_kerja_id'));
                    });
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.bidan.index', [
            'bidans' => $bidans,
            'wilayahs' => $this->wilayahs($puskesmasId),
            'kelurahans' => $this->kelurahans($puskesmasId),
        ]);
    }

    public function create(Request $request): View
    {
        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if($puskesmasId === null, 403, 'Admin belum memiliki Puskesmas.');

        return view('admin.bidan.create', [
            'bidan' => new User(),
            'wilayahs' => $this->wilayahs($puskesmasId),
            'kelurahans' => $this->kelurahans($puskesmasId),
        ]);
    }

    public function store(StorePetugasRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if($puskesmasId === null, 403, 'Admin belum memiliki Puskesmas.');

        $kelurahanId = (int) $data['kelurahan_desa_id'];

        $this->pastikanKelurahanMilikPuskesmas($kelurahanId, $puskesmasId);

        DB::transaction(function () use ($data, $kelurahanId) {

            // Mengunci Kelurahan agar tidak terjadi penambahan Bidan bersamaan.
            KelurahanDesa::query()
                ->whereKey($kelurahanId)
                ->lockForUpdate()
                ->firstOrFail();

            $sudahAdaBidan = Bidan::query()
                ->where('kelurahan_desa_id', $kelurahanId)
                ->exists();

            if ($sudahAdaBidan) {
                throw ValidationException::withMessages([
                    'kelurahan_desa_id' =>
                        'Kelurahan/Desa ini sudah memiliki bidan penanggung jawab.',
                ]);
            }

            // Mengambil salah satu RW sebagai penghubung fitur lama.
            $wilayahId = $this->ambilWilayahJembatan($kelurahanId);

            $bidan = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'status' => UserStatusEnum::Active->value,
            ]);

            $bidan->assignRole(RoleEnum::Bidan->value);

            $bidan->bidan()->updateOrCreate(
                [],
                [
                    'kelurahan_desa_id' => $kelurahanId,
                    'wilayah_kerja_id' => $wilayahId,
                ]
            );

            // Jembatan sementara untuk fitur lama.
            $bidan->forceFill([
                'wilayah_kerja_id' => $wilayahId,
            ])->save();
        });

        return redirect()
            ->route('admin.bidan.index')
            ->with('success', 'Data bidan berhasil ditambahkan.');
    }

    public function edit(Request $request, User $bidan): View
    {
        abort_unless($bidan->hasRole(RoleEnum::Bidan->value), 404);

        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if($puskesmasId === null, 403, 'Admin belum memiliki Puskesmas.');

        $this->pastikanBidanMilikPuskesmas($bidan, $puskesmasId);

        return view('admin.bidan.edit', [
            'bidan' => $bidan->load([
                'bidan.kelurahanDesa',
                'bidan.wilayahKerja.kelurahanDesa',
                'bidan.wilayahKerja.puskesmas',
            ]),
            'bidans' => $bidan,
            'wilayahs' => $this->wilayahs($puskesmasId),
            'kelurahans' => $this->kelurahans($puskesmasId),
        ]);
    }

    public function update(
        UpdatePetugasRequest $request,
        User $bidan
    ): RedirectResponse {
        abort_unless($bidan->hasRole(RoleEnum::Bidan->value), 404);

        $puskesmasId = $request->user()->managedPuskesmasId();

        abort_if($puskesmasId === null, 403, 'Admin belum memiliki Puskesmas.');

        $this->pastikanBidanMilikPuskesmas($bidan, $puskesmasId);

        $data = $request->validated();
        $kelurahanId = (int) $data['kelurahan_desa_id'];

        $this->pastikanKelurahanMilikPuskesmas($kelurahanId, $puskesmasId);

        DB::transaction(function () use ($data, $bidan, $kelurahanId) {

            // Mengunci Kelurahan tujuan sebelum memeriksa kapasitas.
            KelurahanDesa::query()
                ->whereKey($kelurahanId)
                ->lockForUpdate()
                ->firstOrFail();

            $currentBidanId = $bidan->bidan?->id;

            $sudahAdaBidan = Bidan::query()
                ->where('kelurahan_desa_id', $kelurahanId)
                ->when(
                    $currentBidanId,
                    fn ($query) => $query->where('id', '!=', $currentBidanId)
                )
                ->exists();

            if ($sudahAdaBidan) {
                throw ValidationException::withMessages([
                    'kelurahan_desa_id' =>
                        'Kelurahan/Desa ini sudah memiliki bidan penanggung jawab.',
                ]);
            }

            $wilayahId = $this->ambilWilayahJembatan($kelurahanId);

            $bidan->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            if (! empty($data['password'])) {
                $bidan->password = $data['password'];
            }

            $bidan->save();

            $bidan->bidan()->updateOrCreate(
                [],
                [
                    'kelurahan_desa_id' => $kelurahanId,
                    'wilayah_kerja_id' => $wilayahId,
                ]
            );

            // Perbarui jembatan sementara.
            $bidan->forceFill([
                'wilayah_kerja_id' => $wilayahId,
            ])->save();
        });

        return redirect()
            ->route('admin.bidan.index')
            ->with('success', 'Data bidan berhasil diperbarui.');
    }

    public function destroy(User $bidan)
{
    $puskesmasId = request()->user()->managedPuskesmasId();

    abort_unless($bidan->hasRole('bidan'), 404);

    $this->pastikanBidanMilikPuskesmas($bidan, $puskesmasId);

    // Cek apakah Bidan masih digunakan pada jadwal Posyandu.
    $masihDigunakan = DB::table('jadwal_posyandu')
        ->where('id_bidan', $bidan->bidan->id)
        ->exists();

    if ($masihDigunakan) {
        return redirect()
            ->route('admin.bidan.index')
            ->with('error', 'Bidan tidak dapat dihapus karena masih terhubung dengan jadwal Posyandu.');
    }

    DB::transaction(function () use ($bidan) {
        $bidan->tokens()->delete();
        $bidan->bidan()->delete();
        $bidan->syncRoles([]);
        $bidan->delete();
    });

    return redirect()
        ->route('admin.bidan.index')
        ->with('success', 'Data bidan berhasil dihapus.');
}

    /**
     * Mengambil wilayah kerja dalam Puskesmas Admin.
     * Dipertahankan untuk kebutuhan halaman lama.
     */
    private function wilayahs(int $puskesmasId)
    {
        return WilayahKerja::query()
            ->with([
                'kecamatan',
                'puskesmas',
                'kelurahanDesa',
                'rw.rt',
            ])
            ->where('puskesmas_id', $puskesmasId)
            ->orderBy('id')
            ->get();
    }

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
     * Memastikan Bidan yang dikelola berada di Puskesmas Admin.
     */
    private function pastikanBidanMilikPuskesmas(
        User $bidan,
        int $puskesmasId
    ): void {
        $sesuai = Bidan::query()
            ->where('user_id', $bidan->id)
            ->whereHas('kelurahanDesa', function ($query) use ($puskesmasId) {
                $query->where('puskesmas_id', $puskesmasId);
            })
            ->exists();

        abort_unless($sesuai, 403);
    }
}