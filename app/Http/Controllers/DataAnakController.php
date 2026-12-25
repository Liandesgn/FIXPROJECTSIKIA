<?php

namespace App\Http\Controllers;

use App\Models\Rw;
use App\Models\JadwalImunisasi;
use App\Models\ImunisasiAnak;
use App\Models\JadwalVitamin;
use App\Models\PemberianVitaminAnak;
use Illuminate\Support\Facades\DB;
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
                ->with('kegiatan.rw.kelurahanDesa')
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
                $riwayatPemeriksaan = (
                    $riwayatSemuaAnak->get($anak->id) ?? collect()
                )->values();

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

        //filter data anak
        $anaks = Anak::query()
    ->visibleTo($user)
    ->with(['ibu.user', 'ibu.wilayahKerja'])

    // Pencarian berdasarkan nama atau NIK anak.
    ->when($request->filled('search'), function ($query) use ($request) {
        $search = trim($request->input('search'));

        $query->where(function ($q) use ($search) {
            $q->where('nama_anak', 'like', "%{$search}%")
                ->orWhere('nik_anak', 'like', "%{$search}%");
        });
    })

            // Filter Posyandu untuk Bidan dan Kader.
            ->when(
                ($user->hasRole('kader') || $user->hasRole('bidan'))
                    && $request->filled('rw_id'),
                function ($query) use ($request, $user) {
                    $user->loadMissing(['bidan', 'kader']);

                    $wilayahTugasId = $user->bidan?->wilayah_kerja_id
                        ?? $user->kader?->wilayah_kerja_id
                        ?? $user->wilayah_kerja_id;

                    $kelurahanId = $wilayahTugasId
                        ? WilayahKerja::whereKey($wilayahTugasId)
                            ->value('kelurahan_desa_id')
                        : null;

                    $rw = $kelurahanId
                        ? Rw::whereKey($request->integer('rw_id'))
                            ->where('kelurahan_desa_id', $kelurahanId)
                            ->first()
                        : null;

                    $rwValid = $rw
                        && (int) $rw->nomor_rw >= 1
                        && (int) $rw->nomor_rw <= 5;

                    if (! $rwValid) {
                        $query->whereRaw('1 = 0');
                        return;
                    }

                    $query->whereHas('ibu.rt', function ($rtQuery) use ($rw) {
                        $rtQuery->where('rw_id', $rw->id);
                    });
                }
            )

            // Filter Desa/Kelurahan untuk Admin dan Super Admin.
            ->when(
                ! ($user->hasRole('kader') || $user->hasRole('bidan'))
                    && $request->filled('wilayah_kerja_id'),
                function ($query) use ($request, $user) {
                    $wilayah = $this->wilayahFilterQuery($user)
                        ->whereKey($request->integer('wilayah_kerja_id'))
                        ->first();

                    $wilayahIds = $wilayah
                        ? WilayahKerja::where(
                            'kelurahan_desa_id',
                            $wilayah->kelurahan_desa_id
                        )->whereIn(
                            'id',
                            $this->wilayahQuery($user)->pluck('id')
                        )->pluck('id')
                        : collect();

                    $query->whereHas('ibu', function ($ibuQuery) use ($wilayahIds) {
                        $ibuQuery->whereIn('wilayah_kerja_id', $wilayahIds);
                    });
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $tampilkanStatusPerhatian = $user->isAdmin()
            || $user->hasRole('bidan')
            || $user->hasRole('kader');

        if ($tampilkanStatusPerhatian) {
            // Ambil pemeriksaan terakhir untuk anak-anak di halaman ini saja.
            $pemeriksaanTerakhirAnak = PemeriksaanPosyandu::query()
                ->whereIn('anak_id', $anaks->getCollection()->modelKeys())
                ->orderByDesc('tgl_pemeriksaan')
                ->orderByDesc('id')
                ->get()
                ->unique('anak_id')
                ->keyBy('anak_id');

            foreach ($anaks as $anak) {
                $status = strtolower(trim(
                    (string) $pemeriksaanTerakhirAnak->get($anak->id)?->status_stunting
                ));

                $statusPerhatian = match ($status) {
                    'normal' => 'Tidak Perlu Perhatian',
                    'waspada', 'normal (waspada)' => 'Perlu Perhatian',
                    'pendek', 'pendek (stunting)' => 'Perlu Perhatian',
                    'sangat_pendek', 'sangat pendek' => 'Perlu Perhatian',
                    default => 'Belum Ada Pemeriksaan',
                };

                $alasanPerhatian = match ($status) {
                    'normal' => '-',
                    'waspada', 'normal (waspada)' => 'Pertumbuhan perlu dipantau',
                    'pendek', 'pendek (stunting)' => 'Tinggi badan di bawah standar',
                    'sangat_pendek', 'sangat pendek' => 'Tinggi badan jauh di bawah standar',
                    default => '-',
                };

                $anak->setAttribute('status_perhatian', $statusPerhatian);
                $anak->setAttribute('alasan_perhatian', $alasanPerhatian);
            }
        }

        return view('data-anak.index', [
            'anaks' => $anaks,
            'wilayahs' => $this->wilayahs($user),
            'base' => $this->base($request),
            'tampilkanStatusPerhatian' => $tampilkanStatusPerhatian,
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
            'jadwalImunisasi' => JadwalImunisasi::query()
                ->orderBy('usia_min_bulan')
                ->orderBy('jenis_vaksin')
                ->get(),
            'riwayatVaksin' => collect(),
            'jadwalVitamin' => $this->jadwalVitamin(),
            'riwayatVitamin' => collect(),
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

        $riwayatVaksin = collect($data['riwayat_vaksin'] ?? [])
            ->filter(fn ($item) => !empty($item['id_jadwal_imunisasi']))
            ->values();

        unset($data['riwayat_vaksin'], $data['riwayat_vitamin']);

        $riwayatVitamin = $this->validasiVitamin($request);

        $anak = DB::transaction(function () use ($data, $riwayatVaksin, $riwayatVitamin) {
            $anak = Anak::create($data);

            foreach ($riwayatVaksin as $vaksin) {
                ImunisasiAnak::create([
                    'anak_id' => $anak->id,
                    'id_pemeriksaan' => null,
                    'id_jadwal_imunisasi' => $vaksin['id_jadwal_imunisasi'],
                    'tanggal_pemberian' => $vaksin['tanggal_pemberian'],
                    'tempat_pemberian' => $vaksin['tempat_pemberian'],
                ]);
            }

            $this->simpanVitamin($anak, $riwayatVitamin);

            return $anak;
        });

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
            'ibu.rt.rw.kelurahanDesa.kecamatan',
        ]);

        // Ambil semua pemeriksaan, termasuk kegiatan_posyandu_id NULL.
        $riwayatPemeriksaan = PemeriksaanPosyandu::query()
            ->with([
                'kegiatan.rw.kelurahanDesa',
                'imunisasiAnak.jadwalImunisasi',
                'pemberianVitaminAnak.jadwalVitamin',
            ])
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
            'jadwalImunisasi' => JadwalImunisasi::query()
                ->orderBy('usia_min_bulan')
                ->orderBy('jenis_vaksin')
                ->get(),
            'riwayatVaksin' => ImunisasiAnak::query()
                ->with('jadwalImunisasi')
                ->where('anak_id', $anak->id)
                ->whereNull('id_pemeriksaan')
                ->orderBy('tanggal_pemberian')
                ->get(),
            'jadwalVitamin' => $this->jadwalVitamin(),
            'riwayatVitamin' => PemberianVitaminAnak::query()
                ->where('anak_id', $anak->id)
                ->whereNull('id_pemeriksaan')
                ->orderBy('tanggal_pemberian')
                ->get(),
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

        $data['tgl_lahir'] = $anak->tgl_lahir?->format('Y-m-d');

        $riwayatVaksin = collect($data['riwayat_vaksin'] ?? [])
            ->filter(fn ($item) => !empty($item['id_jadwal_imunisasi']))
            ->values();

        unset($data['riwayat_vaksin'], $data['riwayat_vitamin']);

        $riwayatVitamin = $this->validasiVitamin($request);

        DB::transaction(function () use ($anak, $data, $riwayatVaksin, $riwayatVitamin) {
            $anak->update($data);

            $idVaksinTersimpan = [];

            foreach ($riwayatVaksin as $vaksin) {
                $isiVaksin = [
                    'anak_id' => $anak->id,
                    'id_pemeriksaan' => null,
                    'id_jadwal_imunisasi' => $vaksin['id_jadwal_imunisasi'],
                    'tanggal_pemberian' => $vaksin['tanggal_pemberian'],
                    'tempat_pemberian' => $vaksin['tempat_pemberian'],
                ];

                if (!empty($vaksin['id_imunisasi'])) {
                    $catatan = ImunisasiAnak::query()
                        ->where('id_imunisasi', $vaksin['id_imunisasi'])
                        ->where('anak_id', $anak->id)
                        ->whereNull('id_pemeriksaan')
                        ->firstOrFail();

                    $catatan->update($isiVaksin);
                    $idVaksinTersimpan[] = $catatan->id_imunisasi;
                } else {
                    $catatan = ImunisasiAnak::create($isiVaksin);
                    $idVaksinTersimpan[] = $catatan->id_imunisasi;
                }
            }

            // Hanya menghapus catatan awal milik Admin yang dihilangkan dari form.
            ImunisasiAnak::query()
                ->where('anak_id', $anak->id)
                ->whereNull('id_pemeriksaan')
                ->whereNotIn('id_imunisasi', $idVaksinTersimpan)
                ->delete();

            $this->simpanVitamin($anak, $riwayatVitamin);
        });

        return redirect()
            ->route($this->base($request) . '.data-anak.index')
            ->with('success', 'Data anak berhasil diperbarui.');
    }

    private function jadwalVitamin()
    {
        return JadwalVitamin::query()
            ->orderBy('usia_min_bulan')
            ->orderBy('jenis_vitamin')
            ->get();
    }

    private function validasiVitamin(Request $request): array
    {
        $data = $request->validate([
            'riwayat_vitamin' => ['nullable', 'array'],
            'riwayat_vitamin.*.id' => ['nullable', 'integer'],
            'riwayat_vitamin.*.id_jadwal_vitamin' => [
                'required',
                'distinct',
                'exists:jadwal_vitamin,id_jadwal_vitamin',
            ],
            'riwayat_vitamin.*.tanggal_pemberian' => [
                'required',
                'date',
                'after_or_equal:tgl_lahir',
                'before_or_equal:today',
            ],
            'riwayat_vitamin.*.tempat_pemberian' => [
                'nullable',
                'string',
                'max:150',
            ],
        ], [], [
            'riwayat_vitamin.*.tanggal_pemberian' => 'tanggal pemberian vitamin',
            'riwayat_vitamin.*.tempat_pemberian' => 'tempat pemberian vitamin',
        ]);

        return $data['riwayat_vitamin'] ?? [];
    }

    /**
     * Menyimpan catatan vitamin awal dari Admin (tanpa pemeriksaan).
     */
    private function simpanVitamin(Anak $anak, array $riwayat): void
    {
        $idTersimpan = [];

        foreach ($riwayat as $vitamin) {
            $jadwal = JadwalVitamin::findOrFail(
                $vitamin['id_jadwal_vitamin']
            );

            $tanggal = \Carbon\Carbon::parse(
                $vitamin['tanggal_pemberian']
            );

            // Menentukan periode berdasarkan jenis vitamin.
            if ($jadwal->jenis_vitamin === 'Vitamin A Biru') {
                $periode = $tanggal->format('Y') . '-tahunan';
            } else {
                $periode = $tanggal->format('Y-m');
            }

            $isi = [
                'anak_id' => $anak->id,
                'id_pemeriksaan' => null,
                'id_jadwal_vitamin' => $vitamin['id_jadwal_vitamin'],
                'periode' => $periode,
                'tanggal_pemberian' => $vitamin['tanggal_pemberian'],
                'tempat_pemberian' => $vitamin['tempat_pemberian'] ?? null,
            ];

            if (!empty($vitamin['id'])) {
                $catatan = PemberianVitaminAnak::query()
                    ->whereKey($vitamin['id'])
                    ->where('anak_id', $anak->id)
                    ->whereNull('id_pemeriksaan')
                    ->firstOrFail();

                $catatan->update($isi);
            } else {
                $catatan = PemberianVitaminAnak::query()->create($isi);
            }

            $idTersimpan[] = $catatan->getKey();
        }

        PemberianVitaminAnak::query()
            ->where('anak_id', $anak->id)
            ->whereNull('id_pemeriksaan')
            ->whereNotIn('id', $idTersimpan)
            ->delete();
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

    private function wilayahFilterQuery(User $user): Builder
    {
        if (!$user->hasRole('kader')) {
            return $this->wilayahQuery($user);
        }

        $user->loadMissing('kader');

        $wilayahId = $user->kader?->wilayah_kerja_id
            ?? $user->wilayah_kerja_id;

        $kelurahanId = $wilayahId
            ? WilayahKerja::query()
                ->whereKey($wilayahId)
                ->value('kelurahan_desa_id')
            : null;

        return $kelurahanId
            ? WilayahKerja::query()->where('kelurahan_desa_id', $kelurahanId)
            : WilayahKerja::query()->whereRaw('1 = 0');
    }

    /**
     * Mengambil daftar Posyandu atau wilayah sesuai hak akses pengguna.
     */
    private function wilayahs(User $user)
    {
        // Bidan dan Kader mendapatkan Posyandu RW 001 sampai RW 005
        // hanya dari Kelurahan/Desa tempat mereka bertugas.
        if ($user->hasRole('kader') || $user->hasRole('bidan')) {
            $user->loadMissing(['kader', 'bidan']);

            $wilayahId = $user->bidan?->wilayah_kerja_id
                ?? $user->kader?->wilayah_kerja_id
                ?? $user->wilayah_kerja_id;

            $kelurahanId = $wilayahId
                ? WilayahKerja::whereKey($wilayahId)
                    ->value('kelurahan_desa_id')
                : null;

            return $kelurahanId
                ? Rw::where('kelurahan_desa_id', $kelurahanId)
                    ->get()
                    ->filter(function ($rw) {
                        return (int) $rw->nomor_rw >= 1
                            && (int) $rw->nomor_rw <= 5;
                    })
                    ->sortBy(fn ($rw) => (int) $rw->nomor_rw)
                    ->values()
                : collect();
        }

        // Admin dan Super Admin tetap mendapatkan daftar Desa/Kelurahan.
        return $this->wilayahQuery($user)
            ->with('kelurahanDesa')
            ->whereNotNull('kelurahan_desa_id')
            ->orderBy('kelurahan_desa_id')
            ->get()
            ->unique('kelurahan_desa_id')
            ->values();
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
