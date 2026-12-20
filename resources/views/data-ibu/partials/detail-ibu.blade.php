@php
    $riwayatPemeriksaanIbu = $riwayatPemeriksaanIbu ?? collect();
    $filterPeriode = $filterPeriode ?? false;
    $dari = $dari ?? null;

    $pemeriksaanIbuTerakhir = collect($riwayatPemeriksaanIbu)
        ->sortByDesc('tgl_pemeriksaan')
        ->first();

    $formatTanggal = fn ($t) => $t
        ? \Carbon\Carbon::parse($t)->format('d/m/Y')
        : '-';

    $angka = fn ($v) => ($v === null || $v === '')
        ? '-'
        : number_format((float) $v, 1, ',', '.');

    // Mengambil nilai kolom secara aman.
    $ambil = function ($model, array $kolom) {
        if (! $model) {
            return null;
        }

        $atribut = $model->getAttributes();

        foreach ($kolom as $k) {
            if (
                array_key_exists($k, $atribut) &&
                $atribut[$k] !== null &&
                $atribut[$k] !== ''
            ) {
                return $atribut[$k];
            }
        }

        return null;
    };

    // Menyusun alamat wilayah ibu.
    $alamatDari = function ($w) {
        if (! $w) {
            return '-';
        }

        $relasi = function (string $nama) use ($w) {
            if ($w->relationLoaded($nama)) {
                return $w->getRelation($nama);
            }

            return method_exists($w, $nama)
                ? $w->{$nama}()->first()
                : null;
        };

        $bersih = fn ($n) => preg_replace(
            '/^(?:(?:Desa|Kelurahan)\s+)+/i',
            '',
            trim((string) $n)
        );

        $kec  = $relasi('kecamatan');
        $desa = $relasi('kelurahanDesa');
        $rw   = $relasi('rw');
        $rt   = $relasi('rt');

        $kolomKec  = $w->getAttribute('kecamatan');
        $kolomDesa = $w->getAttribute('kelurahan');

        $namaKec = $kec?->nama_kecamatan
            ?? (is_string($kolomKec) && $kolomKec !== ''
                ? $kolomKec
                : null);

        $bagian = [];

        if ($namaKec) {
            $bagian[] = $namaKec;
        }

        if ($desa?->nama_kelurahan_desa) {
            $jenis = strtolower((string) $desa->jenis) === 'kelurahan'
                ? 'Kelurahan '
                : 'Desa ';

            $bagian[] = $jenis . $bersih($desa->nama_kelurahan_desa);
        } elseif (is_string($kolomDesa) && $kolomDesa !== '') {
            $bagian[] = 'Desa ' . $bersih($kolomDesa);
        }

        $nomor = array_filter([
            $rt?->nomor_rt ? 'RT ' . $rt->nomor_rt : null,
            $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : null,
        ]);

        if ($nomor) {
            $bagian[] = implode('/', $nomor);
        }

        return $bagian
            ? implode(', ', $bagian)
            : ($w->getAttribute('nama_wilayah') ?: '-');
    };

    $alasanRisiko = fn ($tingkat) => match (strtolower((string) $tingkat)) {
        'rendah' => '-',
        'sedang' => 'Tekanan darah meningkat',
        'tinggi' => 'Indikasi preeklamsia',
        default => '-',
    };

    $warnaStatus = fn ($s) => $s === 'normal'
        ? '#16a34a'
        : '#dc2626';

    $labelStatus = fn ($s) => $s === 'normal'
        ? 'Normal'
        : 'Perlu Perhatian';

    $rtIbu  = $ibu->rt;
    $rwIbu  = $rtIbu?->rw;
    $kelIbu = $rwIbu?->kelurahanDesa;
    $kecIbu = $kelIbu?->kecamatan;

    $bersihNama = fn ($n) => preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim((string) $n));

    $alamatBagian = [];
    $namaKecIbu = $kecIbu?->nama_kecamatan;

    if ($namaKecIbu) {
        $alamatBagian[] = $namaKecIbu;
    }

    if ($kelIbu?->nama_kelurahan_desa) {
        $jenisKel = strtolower((string) $kelIbu->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ';
        $alamatBagian[] = $jenisKel . $bersihNama($kelIbu->nama_kelurahan_desa);
    }

    $nomorWilayah = array_filter([
        $rtIbu?->nomor_rt ? 'RT ' . $rtIbu->nomor_rt : null,
        $rwIbu?->nomor_rw ? 'RW ' . $rwIbu->nomor_rw : null,
    ]);

    if ($nomorWilayah) {
        $alamatBagian[] = implode('/', $nomorWilayah);
    }

    $alamatIbu = $alamatBagian ? implode(', ', $alamatBagian) : $alamatDari($ibu->wilayahKerja);

    $namaAyah = $ibu->anak
        ->pluck('nama_ayah')
        ->map(fn ($n) => trim((string) $n))
        ->filter()
        ->unique()
        ->values()
        ->implode(', ');

    $namaAnak = $ibu->anak
        ->pluck('nama_anak')
        ->map(fn ($n) => trim((string) $n))
        ->filter()
        ->values()
        ->implode(', ');

    $isMelahirkan = ($ibu->status_kehamilan?->value ?? $ibu->status_kehamilan) === \App\Enums\StatusKehamilanEnum::Melahirkan->value;

    // Data identitas ibu.
    $dataIbu = [
        'NIK'           => $ibu->nik,
        'Nama'          => $ibu->user?->name,
        'Tanggal Lahir' => $formatTanggal($ibu->tgl_lahir),
        'Usia'          => $ibu->tgl_lahir
            ? \Carbon\Carbon::parse($ibu->tgl_lahir)->age . ' tahun'
            : '-',
        'Nomor HP'      => $ibu->user?->phone,
    ];

    if ($isMelahirkan) {
        $dataIbu['Nama Anak'] = $namaAnak !== '' ? $namaAnak : '-';
    }

    $dataIbu['Alamat'] = $alamatIbu;
    $dataIbu['Catatan Alamat'] = filled($ibu->alamat_lengkap) ? $ibu->alamat_lengkap : '-';

    // Menghitung usia kehamilan berdasarkan tanggal pemeriksaan.
    $formatUsiaKehamilan = function ($tanggal) use ($ibu) {
        if (
            ! $tanggal ||
            $ibu->usia_kehamilan === null ||
            ! $ibu->tanggal_pemeriksaan_awal
        ) {
            return '-';
        }

        $tanggalAwal = \Carbon\Carbon::parse(
            $ibu->tanggal_pemeriksaan_awal
        )->startOfDay();

        $tanggalPemeriksaan = \Carbon\Carbon::parse(
            $tanggal
        )->startOfDay();

        if ($tanggalPemeriksaan->lt($tanggalAwal)) {
            return '-';
        }

        $totalHari = ((int) $ibu->usia_kehamilan * 7)
            + (int) $tanggalAwal->diffInDays($tanggalPemeriksaan);

        $minggu = intdiv($totalHari, 7);
        $hari = $totalHari % 7;

        return "{$minggu} minggu {$hari} hari";
    };

    // Menyusun riwayat pemeriksaan, terbaru di atas.
    $riwayat = collect($riwayatPemeriksaanIbu)
        ->map(function ($p) use ($ambil, $formatUsiaKehamilan) {
            $sistol = $ambil($p, [
                'tekanan_sistolik',
                'sistol',
                'sistolik',
            ]);

            $diastol = $ambil($p, [
                'tekanan_diastolik',
                'diastol',
                'diastolik',
            ]);

            return [
                'tanggal' => $p->tgl_pemeriksaan,
                'waktu' => $ambil($p, [
                    'waktu_pemeriksaan',
                    'jam_pemeriksaan',
                ]),

                'usia' => $ambil($p, [
                    'usia_kehamilan',
                    'usia_kehamilan_minggu',
                ]),

                'usia_tampilan' => $formatUsiaKehamilan(
                    $p->tgl_pemeriksaan
                ),

                'bb' => $ambil($p, ['berat_badan', 'bb']),
                'tb' => $ambil($p, ['tinggi_badan', 'tb']),
                'lila' => $ambil($p, [
                    'lila',
                    'lingkar_lengan_atas',
                ]),
                'hb' => $ambil($p, ['hb', 'hemoglobin']),
                'sistol' => $sistol,
                'diastol' => $diastol,

                'td' => $ambil($p, ['tekanan_darah'])
                    ?? (
                        $sistol !== null && $diastol !== null
                            ? $sistol . '/' . $diastol
                            : null
                    ),

                'proteinuria' => $ambil($p, ['proteinuria']),
                'gejala_berat' => $ambil($p, ['gejala_berat']),
                'keluhan' => $ambil($p, ['keluhan']),
                'kondisi_kehamilan' => $ambil($p, [
                    'kondisi_kehamilan',
                ]),
                'status' => $p->status_kesehatan,
            ];
        })
        ->sortByDesc('tanggal')
        ->values();

    $perHalaman = 10;

    // Daftar periode pemeriksaan untuk dropdown.
    $daftarPeriode = $riwayat
        ->map(fn ($r) => $r['tanggal']
            ? \Carbon\Carbon::parse($r['tanggal'])->format('Y-m')
            : null
        )
        ->filter()
        ->unique()
        ->values();

    // Data grafik perkembangan kehamilan.
    $tampilGrafik = true;

    $adaBB = $riwayat->contains(
        fn ($r) => $r['bb'] !== null
    );

    $dataGrafik = $riwayat
        ->sortBy('tanggal')
        ->values()
        ->filter(fn ($r) => in_array(
            $r['status'],
            ['normal', 'perlu_perhatian'],
            true
        ))
        ->when(
            $adaBB,
            fn ($c) => $c->filter(
                fn ($r) => $r['bb'] !== null
            )
        )
        ->values()
        ->take(-12)
        ->values();

    $jumlahGrafik = $dataGrafik->count();

    $xKiri  = $adaBB ? 70 : 130;
    $xKanan = 570;
    $yAtas  = 40;
    $yBawah = 170;

    $bbMin = $adaBB && $jumlahGrafik > 0
        ? (float) $dataGrafik->min(fn ($r) => (float) $r['bb'])
        : 0;

    $bbMax = $adaBB && $jumlahGrafik > 0
        ? (float) $dataGrafik->max(fn ($r) => (float) $r['bb'])
        : 0;

    $titik = [];

    foreach ($dataGrafik as $i => $r) {
        $x = $jumlahGrafik > 1
            ? $xKiri + (
                $i * (($xKanan - $xKiri) / ($jumlahGrafik - 1))
            )
            : ($xKiri + $xKanan) / 2;

        if ($adaBB) {
            $y = $bbMax === $bbMin
                ? ($yAtas + $yBawah) / 2
                : $yBawah - (
                    (
                        ((float) $r['bb'] - $bbMin)
                        / ($bbMax - $bbMin)
                    ) * ($yBawah - $yAtas)
                );
        } else {
            $y = $r['status'] === 'normal' ? 150 : 60;
        }

        $titik[] = [
            'x' => round($x, 1),
            'y' => round($y, 1),
            'bb' => $r['bb'],
            'usia' => $r['usia'],
            'tanggal' => $r['tanggal'],
            'waktu' => $r['waktu'],
            'status' => $r['status'],
            'usia_tampilan' => $r['usia_tampilan'],
        ];
    }

    // Grafik baru: sumbu X usia kehamilan, sumbu Y berat badan.
    $titikIbu = $dataGrafik
        ->filter(fn ($r) => (
            $r['bb'] !== null &&
            is_numeric($r['usia']) &&
            is_numeric($r['bb'])
        ))
        ->map(fn ($r) => [
            'x' => (float) $r['usia'],
            'y' => (float) $r['bb'],
            'warna' => $warnaStatus($r['status']),
            'tooltip' => $formatTanggal($r['tanggal'])
                . ' · ' . $r['usia_tampilan']
                . ' · ' . number_format(
                    (float) $r['bb'],
                    1,
                    ',',
                    '.'
                )
                . ' kg · ' . $labelStatus($r['status']),
        ])
        ->sortBy('x')
        ->values();

    $grafikBaru = $titikIbu->isNotEmpty();

    if ($grafikBaru) {
        $xMinIbu = (int) min(
            4,
            floor($titikIbu->min('x') / 4) * 4
        );

        $xMaxIbu = (int) max(
            40,
            ceil($titikIbu->max('x') / 4) * 4
        );

        $xTicksIbu = range(
            max($xMinIbu, 0),
            $xMaxIbu,
            4
        );

        $awalIbu  = $titikIbu->first();
        $akhirIbu = $titikIbu->last();

        $selisihBB = $akhirIbu['y'] - $awalIbu['y'];
    }

    // Gaya tampilan bersama.
    $kartu = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';

    $kepala = 'flex flex-wrap items-center justify-between gap-3 border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-3.5';

    $ikon = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#C9517E] shadow-sm';

    $tabAktif    = 'rounded-full bg-[#C9517E] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition';
    $tabNonaktif = 'rounded-full px-5 py-2.5 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';

    // ------------------------------------------------------------------
    // Riwayat anak: pengukuran, imunisasi, vitamin
    // ------------------------------------------------------------------

    // Jadwal dimuat sekali untuk semua anak.
    $jadwalImunisasi = \App\Models\JadwalImunisasi::query()
        ->orderBy('usia_min_bulan')
        ->get();

    $jadwalVitamin = \App\Models\JadwalVitamin::query()
        ->orderBy('usia_min_bulan')
        ->get();

    // Nama petugas pemeriksaan.
    $namaPetugas = fn ($p) => $p->pencatat?->name
        ?? $p->bidan?->user?->name
        ?? $p->kader?->user?->name
        ?? '-';

    // Peran petugas.
    $peranPetugas = fn ($p) => $p->bidan
        ? 'Bidan'
        : ($p->kader ? 'Kader' : '-');

    // "Bidan Ratna", "Kader Sari", atau "Admin" bila bukan dari pemeriksaan.
    $pencatatDari = function ($p) {
        if (! $p) {
            return 'Admin';
        }

        if ($p->bidan?->user?->name) {
            return 'Bidan ' . $p->bidan->user->name;
        }

        if ($p->kader?->user?->name) {
            return 'Kader ' . $p->kader->user->name;
        }

        return $p->pencatat?->name ?: '-';
    };

    // Label status stunting.
    $labelStunting = fn ($status) => match ($status) {
        'normal' => 'Normal',
        'waspada' => 'Normal (Waspada)',
        'pendek' => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
        default => '-',
    };

    $warnaStunting = fn ($status) => match ($status) {
        'normal' => 'bg-green-100 text-green-700',
        'waspada' => 'bg-yellow-100 text-yellow-700',
        'pendek' => 'bg-orange-100 text-orange-700',
        'sangat_pendek' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    // Dosis dan cara pemberian dari data jadwal.
    $dosisDari = function ($jadwal) use ($ambil) {
        $teks = collect([
            $ambil($jadwal, ['dosis']),
            $ambil($jadwal, ['cara_pemberian', 'rute_pemberian', 'rute']),
        ])->filter()->implode(', ');

        return $teks !== '' ? $teks : '-';
    };

    // Baris riwayat pemberian (imunisasi atau vitamin), terbaru di atas.
    $susunBaris = function ($koleksi, string $relasiJadwal, string $kolomNama, $pemeriksaanById) use ($pencatatDari, $dosisDari) {
        return $koleksi
            ->unique(fn ($item) => implode('|', [
                $item->id_jadwal_imunisasi ?? $item->id_jadwal_vitamin,
                optional($item->tanggal_pemberian)->format('Y-m-d'),
                $item->tempat_pemberian,
            ]))
            ->map(function ($item) use ($pemeriksaanById, $pencatatDari, $dosisDari, $relasiJadwal, $kolomNama) {
                $p      = $item->id_pemeriksaan ? $pemeriksaanById->get($item->id_pemeriksaan) : null;
                $jadwal = $item->{$relasiJadwal};

                return [
                    'tanggal'  => $item->tanggal_pemberian,
                    'kegiatan' => $p?->kegiatan?->jenis_kegiatan,
                    'lokasi'   => $p?->kegiatan?->lokasi,
                    'nama'     => $jadwal?->{$kolomNama} ?? '-',
                    'dosis'    => $dosisDari($jadwal),
                    'sumber'   => $p ? 'Posyandu' : 'Admin',
                    'petugas'  => $pencatatDari($p),
                ];
            })
            ->sortByDesc('tanggal')
            ->values();
    };

    // Jadwal yang sudah jatuh tempo menurut usia anak tetapi belum tercatat.
    $susunBelum = function ($jadwal, $sudahId, int $usiaBulan, int $usiaHari = 0) use ($ambil) {
        return $jadwal
            ->filter(function ($j) use ($ambil, $sudahId, $usiaBulan, $usiaHari) {
                if ((int) ($ambil($j, ['usia_min_bulan']) ?? 0) > $usiaBulan) return false;
                if ($sudahId->contains($j->getKey())) return false;

                // Hepatitis B tidak lagi dihitung "belum" setelah anak lebih dari 7 hari.
                $namaVaksin = (string) ($ambil($j, ['jenis_vaksin']) ?? '');
                if (preg_match('/^\s*(hepatitis|hb[\s\-]*0)/i', $namaVaksin) && $usiaHari > 7) return false;

                return true;
            })
            ->values();
    };
@endphp

<div class="space-y-6">

    {{-- Data Ibu dan Status Kehamilan --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Data Ibu --}}
        <div class="{{ $kartu }} lg:col-span-2">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0"/>
                        </svg>
                    </span>

                    <h2 class="text-base font-bold text-[#542D3D]">
                        Data Ibu
                    </h2>
                </div>
            </div>

            <dl class="divide-y divide-[#F7E6ED] px-5">
                @foreach ($dataIbu as $label => $nilai)
                    <div class="flex flex-col gap-0.5 py-3 text-sm sm:flex-row sm:justify-between sm:gap-4">
                        <dt class="font-semibold text-slate-600">
                            {{ $label }}
                        </dt>

                        <dd class="font-semibold text-[#542D3D] sm:text-right">
                            {{ $nilai ?: '-' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Status Kehamilan --}}
        <div class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11Z"/>
                        </svg>
                    </span>

                    <h2 class="text-base font-bold text-[#542D3D]">
                        {{ $base === 'ibu'
                            ? 'Status Kehamilan & Risiko'
                            : 'Status Kehamilan' }}
                    </h2>
                </div>
            </div>

            <div class="p-5">

                {{-- Status kehamilan --}}
                <div class="mb-4">
                    @include('data-ibu.partials.badge', [
                        'status' => $ibu->status_kehamilan
                    ])
                </div>

                {{-- Informasi risiko hanya untuk ibu yang masih hamil --}}
                @if ($ibu->sedangHamil())
                    @php
                        $tingkatRisiko = $pemeriksaanIbuTerakhir?->tingkat_risiko;

                        $warnaRisiko = match (strtolower((string) $tingkatRisiko)) {
                            'rendah' => 'bg-green-100 text-green-700',
                            'sedang' => 'bg-yellow-100 text-yellow-700',
                            'tinggi' => 'bg-red-100 text-red-700',
                            default => 'bg-slate-100 text-slate-600',
                        };
                    @endphp

                    <div class="mb-4 text-sm">
                        <p class="font-semibold text-slate-600">Usia Kehamilan</p>
                        <p class="mt-0.5 font-bold text-[#542D3D]">
                            {{ $ibu->usia_kehamilan_sekarang !== null
                                ? $ibu->usia_kehamilan_sekarang . ' minggu'
                                : '-' }}
                        </p>
                    </div>

                    @if ($ibu->hpl)
                        <div class="mb-4 text-sm">
                            <p class="font-semibold text-slate-600">HPL</p>
                            <p class="mt-0.5 font-bold text-[#542D3D]">{{ $formatTanggal($ibu->hpl) }}</p>
                        </div>
                    @endif

                    <h3 class="mb-3 text-sm font-bold text-[#542D3D]">
                        Tingkat Risiko Kehamilan
                    </h3>

                    <div class="mb-4">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warnaRisiko }}">
                            {{ $tingkatRisiko
                                ? ucfirst($tingkatRisiko)
                                : 'Belum diperiksa' }}
                        </span>
                    </div>

                    <div class="space-y-3 text-sm text-slate-700">

                        <div>
                            <p class="font-medium text-slate-500">
                                Alasan
                            </p>

                            <p class="mt-1 font-semibold text-[#542D3D]">
                                {{ $alasanRisiko($pemeriksaanIbuTerakhir?->tingkat_risiko) }}
                            </p>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span>Skor risiko</span>

                            <span class="font-semibold text-[#542D3D]">
                                {{ $pemeriksaanIbuTerakhir?->skor_risiko ?? '-' }}
                            </span>
                        </div>

                        <div class="flex justify-between gap-3">
                            <span>Pemeriksaan terakhir</span>

                            <span class="font-semibold text-[#542D3D]">
                                {{ $pemeriksaanIbuTerakhir?->tgl_pemeriksaan
                                    ? $formatTanggal($pemeriksaanIbuTerakhir->tgl_pemeriksaan)
                                    : '-' }}
                            </span>
                        </div>

                        <div class="pt-2">
                            <a href="{{ route($base . '.data-ibu.status-kehamilan', $ibu->id) . ($dari ? '?dari=' . $dari : '') }}"
                               class="inline-flex w-full items-center justify-center rounded-xl bg-[#C9517E] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40">
                                Detail Status
                            </a>
                        </div>

                    </div>
                @else
                    <p class="text-sm font-semibold text-[#542D3D]">
                        Ibu saat ini sudah melahirkan
                    </p>
                @endif

            </div>
        </div>

    </div>

    {{-- Data Anak --}}
    <div class="{{ $kartu }}">
        <div class="{{ $kepala }}">
            <div class="flex items-center gap-3">
                <span class="{{ $ikon }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6"/>
                    </svg>
                </span>

                <h2 class="text-base font-bold text-[#542D3D]">
                    Data Anak
                </h2>
            </div>

            @if ($base === 'admin')
                @if ($ibu->status_kehamilan === \App\Enums\StatusKehamilanEnum::Melahirkan)
                    @can('anak.create')
                        <a href="{{ route('admin.data-anak.create', ['ibu_id' => $ibu->id]) }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-[#C9517E] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98]">
                            <span class="text-lg leading-none">+</span>
                            Tambah Data Anak
                        </a>
                    @endcan
                @else
                    <span class="rounded-xl bg-slate-100 px-4 py-2 text-xs font-medium text-slate-500">
                        Menunggu ibu melahirkan
                    </span>
                @endif
            @endif
        </div>

        @if ($ibu->anak->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-sm">
                    <thead class="bg-[#FFF5F8] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                        <tr>
                            <th class="px-5 py-3">No</th>
                            <th class="px-5 py-3">NIK Anak</th>
                            <th class="px-5 py-3">Nama Anak</th>
                            <th class="px-5 py-3">Tanggal Lahir</th>
                            <th class="px-5 py-3">Jenis Kelamin</th>
                            <th class="px-5 py-3">Usia</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @foreach ($ibu->anak as $anak)
                            <tr class="transition-colors hover:bg-[#FCE7F0]/40">
                                <td class="px-5 py-3 font-semibold text-slate-700">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-5 py-3">
                                    {{ $anak->nik_anak ?: '-' }}
                                </td>

                                <td class="px-5 py-3 font-semibold text-[#542D3D]">
                                    {{ $anak->nama_anak ?: '-' }}
                                </td>

                                <td class="px-5 py-3">
                                    {{ $formatTanggal($anak->tgl_lahir) }}
                                </td>

                                <td class="px-5 py-3">
                                    {{ $anak->jenis_kelamin === 'L'
                                        ? 'Laki-laki'
                                        : ($anak->jenis_kelamin === 'P'
                                            ? 'Perempuan'
                                            : '-') }}
                                </td>

                                <td class="px-5 py-3">
                                    @php
                                        $usiaAnak = '-';

                                        if ($anak->tgl_lahir) {
                                            $lahir = \Carbon\Carbon::parse($anak->tgl_lahir)->startOfDay();
                                            $hariIni = now()->startOfDay();

                                            if ($lahir->gt($hariIni)) {
                                                $usiaAnak = 'Belum lahir';
                                            } else {
                                                $selisih = $lahir->diff($hariIni);
                                                $bagian = [];

                                                if ($selisih->y > 0 || $selisih->m > 0) {
                                                    // 1 bulan ke atas: tahun, bulan, hari.
                                                    if ($selisih->y > 0) $bagian[] = $selisih->y . ' tahun';
                                                    if ($selisih->m > 0) $bagian[] = $selisih->m . ' bulan';
                                                    if ($selisih->d > 0) $bagian[] = $selisih->d . ' hari';
                                                } else {
                                                    // Di bawah 1 bulan: minggu dan sisa hari.
                                                    $minggu = intdiv($selisih->d, 7);
                                                    $hari = $selisih->d % 7;

                                                    if ($minggu > 0) $bagian[] = $minggu . ' minggu';
                                                    if ($hari > 0) $bagian[] = $hari . ' hari';
                                                }

                                                $usiaAnak = implode(' ', $bagian) ?: '0 hari';
                                            }
                                        }
                                    @endphp

                                    {{ $usiaAnak }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center justify-center px-5 py-8 text-center">
                <p class="text-sm font-medium text-slate-600">
                    Belum ada data anak.
                </p>

                @if ($base === 'admin' && auth()->user()->can('anak.create'))
                    <p class="mt-1 text-xs text-slate-500">
                        Klik tombol Tambah Data Anak untuk memasukkan data anak ibu ini.
                    </p>
                @endif
            </div>
        @endif
    </div>

    {{-- Grafik Perkembangan Kehamilan --}}
    @if ($tampilGrafik)
        <div class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div>
                    <h2 class="text-base font-bold text-[#542D3D]">
                        Grafik Perkembangan Kehamilan
                        ({{ $adaBB ? 'Berat Badan' : 'Status Pemeriksaan' }})
                    </h2>

                    <p class="mt-0.5 text-sm text-slate-600">
                        Hijau berarti normal, merah berarti perlu perhatian.
                    </p>
                </div>
            </div>

            <div class="p-5">
                @if ($jumlahGrafik > 0)

                    @if ($grafikBaru)

                        {{-- Angka utama grafik --}}
                        <div class="mb-4 flex flex-wrap items-end gap-x-3 gap-y-1">
                            <p class="text-3xl font-extrabold leading-none text-[#542D3D] sm:text-4xl">
                                {{ number_format($akhirIbu['y'], 1, ',', '.') }} kg
                            </p>

                            <p class="pb-0.5 text-sm font-medium text-slate-600">
                                berat badan terakhir · usia kehamilan
                                {{ (int) $akhirIbu['x'] }} minggu
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

                            <div class="rounded-xl border border-[#F1D5E0] bg-[#FFFBFC] p-3 sm:p-4 lg:col-span-2">
                                <h3 class="mb-2 text-sm font-bold text-[#542D3D] sm:text-base">
                                    Perubahan Berat Badan Ibu
                                </h3>

                                <x-grafik-garis
                                    :titik="$titikIbu->all()"
                                    :x-ticks="$xTicksIbu"
                                    :x-min="$xMinIbu"
                                    :x-max="$xMaxIbu"
                                    x-title="Usia kehamilan (minggu)"
                                    y-title="Berat badan (kg)"
                                    satuan="kg"
                                    warna="#8B6BB5"
                                    label-hasil="Berat badan ibu"
                                    :legenda-titik="[
                                        ['warna' => '#16a34a', 'teks' => 'Pemeriksaan normal'],
                                        ['warna' => '#dc2626', 'teks' => 'Perlu perhatian'],
                                    ]"
                                    aria="Grafik berat badan ibu menurut usia kehamilan dalam minggu"
                                />
                            </div>

                            <aside class="rounded-xl border border-[#F1D5E0] bg-[#FFF5F8] p-4">
                                <h3 class="text-sm font-bold text-[#542D3D] sm:text-base">
                                    Keterangan
                                </h3>

                                <p class="mt-3 text-sm leading-relaxed text-slate-700">
                                    @if ($titikIbu->count() > 1)
                                        Sejak minggu ke-{{ (int) $awalIbu['x'] }}
                                        sampai minggu ke-{{ (int) $akhirIbu['x'] }},
                                        berat badan ibu
                                        {{ abs($selisihBB) < 0.05
                                            ? 'tetap'
                                            : ($selisihBB > 0 ? 'naik' : 'turun') }}

                                        @if (abs($selisihBB) >= 0.05)
                                            <strong class="text-[#542D3D]">
                                                {{ number_format(abs($selisihBB), 1, ',', '.') }} kg
                                            </strong>.
                                        @else
                                            .
                                        @endif
                                    @else
                                        Baru ada satu hasil penimbangan.
                                        Grafik akan membentuk garis setelah ada pemeriksaan berikutnya.
                                    @endif
                                </p>

                                <ul class="mt-3 space-y-1.5 text-sm text-slate-700">
                                    <li>Garis naik berarti berat badan bertambah.</li>
                                    <li>
                                        <span class="font-bold text-green-700">Titik hijau</span>:
                                        pemeriksaan normal.
                                    </li>
                                    <li>
                                        <span class="font-bold text-red-700">Titik merah</span>:
                                        perlu perhatian.
                                    </li>
                                </ul>

                                <p class="mt-3 text-xs leading-relaxed text-slate-500">
                                    Kenaikan berat badan yang ideal berbeda untuk setiap ibu.
                                    Tanyakan pada bidan untuk penilaian yang sesuai.
                                </p>
                            </aside>

                        </div>

                    @else

                        <div class="w-full overflow-x-auto">
                            <svg viewBox="0 0 600 250"
                                 class="w-full min-w-[480px]"
                                 role="img"
                                 aria-label="Grafik perkembangan kehamilan">

                                {{-- Sumbu grafik --}}
                                <line
                                    x1="{{ $xKiri - 10 }}"
                                    y1="34"
                                    x2="{{ $xKiri - 10 }}"
                                    y2="178"
                                    stroke="#94A3B8"
                                    stroke-width="1.5"
                                />

                                <line
                                    x1="{{ $xKiri - 10 }}"
                                    y1="178"
                                    x2="{{ $xKanan + 10 }}"
                                    y2="178"
                                    stroke="#94A3B8"
                                    stroke-width="1.5"
                                />

                                @if ($adaBB)

                                    @foreach ([40, 82, 126, 170] as $gy)
                                        <line
                                            x1="{{ $xKiri - 10 }}"
                                            y1="{{ $gy }}"
                                            x2="{{ $xKanan + 10 }}"
                                            y2="{{ $gy }}"
                                            stroke="#F1D5E0"
                                            stroke-dasharray="4 4"
                                        />

                                        @if ($bbMax !== $bbMin)
                                            <text
                                                x="{{ $xKiri - 16 }}"
                                                y="{{ $gy + 4 }}"
                                                font-size="11"
                                                text-anchor="end"
                                                fill="#64748B"
                                            >
                                                {{ number_format(
                                                    $bbMin + (
                                                        (($yBawah - $gy) / ($yBawah - $yAtas))
                                                        * ($bbMax - $bbMin)
                                                    ),
                                                    1
                                                ) }}
                                            </text>
                                        @endif
                                    @endforeach

                                    @if ($bbMax === $bbMin)
                                        <text
                                            x="{{ $xKiri - 16 }}"
                                            y="109"
                                            font-size="11"
                                            text-anchor="end"
                                            fill="#64748B"
                                        >
                                            {{ number_format($bbMax, 1) }}
                                        </text>
                                    @endif

                                    <text
                                        transform="rotate(-90 12 105)"
                                        x="12"
                                        y="105"
                                        font-size="11"
                                        font-weight="700"
                                        text-anchor="middle"
                                        fill="#542D3D"
                                    >
                                        Berat badan (kg)
                                    </text>

                                @else

                                    <line
                                        x1="{{ $xKiri - 10 }}"
                                        y1="60"
                                        x2="{{ $xKanan + 10 }}"
                                        y2="60"
                                        stroke="#FECACA"
                                        stroke-dasharray="4 4"
                                    />

                                    <line
                                        x1="{{ $xKiri - 10 }}"
                                        y1="150"
                                        x2="{{ $xKanan + 10 }}"
                                        y2="150"
                                        stroke="#BBF7D0"
                                        stroke-dasharray="4 4"
                                    />

                                    <text
                                        x="{{ $xKiri - 16 }}"
                                        y="64"
                                        font-size="11"
                                        font-weight="700"
                                        text-anchor="end"
                                        fill="#dc2626"
                                    >
                                        Perlu Perhatian
                                    </text>

                                    <text
                                        x="{{ $xKiri - 16 }}"
                                        y="154"
                                        font-size="11"
                                        font-weight="700"
                                        text-anchor="end"
                                        fill="#16a34a"
                                    >
                                        Normal
                                    </text>

                                    <text
                                        transform="rotate(-90 12 105)"
                                        x="12"
                                        y="105"
                                        font-size="11"
                                        font-weight="700"
                                        text-anchor="middle"
                                        fill="#542D3D"
                                    >
                                        Status pemeriksaan
                                    </text>

                                @endif

                                {{-- Tanda pada sumbu X --}}
                                @foreach ($titik as $p)
                                    <line
                                        x1="{{ $p['x'] }}"
                                        y1="178"
                                        x2="{{ $p['x'] }}"
                                        y2="183"
                                        stroke="#94A3B8"
                                        stroke-width="1.5"
                                    />
                                @endforeach

                                {{-- Garis penghubung antartitik --}}
                                @foreach ($titik as $i => $p)
                                    @if ($i > 0)
                                        <line
                                            x1="{{ $titik[$i - 1]['x'] }}"
                                            y1="{{ $titik[$i - 1]['y'] }}"
                                            x2="{{ $p['x'] }}"
                                            y2="{{ $p['y'] }}"
                                            stroke="{{ $warnaStatus($p['status']) }}"
                                            stroke-width="3"
                                            stroke-linecap="round"
                                        />
                                    @endif
                                @endforeach

                                {{-- Titik pemeriksaan --}}
                                @foreach ($titik as $i => $p)
                                    <circle
                                        cx="{{ $p['x'] }}"
                                        cy="{{ $p['y'] }}"
                                        r="6"
                                        fill="{{ $warnaStatus($p['status']) }}"
                                        stroke="white"
                                        stroke-width="2"
                                    >
                                        <title>
                                            {{ $p['tanggal']
                                                ? \Carbon\Carbon::parse($p['tanggal'])->format('d/m/Y')
                                                : '-' }}

                                            {{ $p['waktu']
                                                ? \Carbon\Carbon::parse($p['waktu'])->format('H:i')
                                                : '-' }}

                                            | {{ $p['bb'] !== null ? $p['bb'] . ' kg' : '-' }}
                                            | {{ $labelStatus($p['status']) }}
                                        </title>
                                    </circle>

                                    @if ($adaBB && $jumlahGrafik <= 8)
                                        <text
                                            x="{{ $p['x'] }}"
                                            y="{{ $p['y'] - 12 }}"
                                            font-size="11"
                                            font-weight="700"
                                            text-anchor="middle"
                                            fill="#542D3D"
                                        >
                                            {{ $p['bb'] }}
                                        </text>
                                    @endif

                                    @if ($jumlahGrafik <= 8 || $i % 2 === 0)
                                        <text
                                            x="{{ $p['x'] }}"
                                            y="190"
                                            text-anchor="middle"
                                            font-size="9"
                                            fill="#64748b"
                                        >
                                            {{ $p['tanggal']
                                                ? \Carbon\Carbon::parse($p['tanggal'])->format('d/m/Y')
                                                : '-' }}
                                        </text>

                                        <text
                                            x="{{ $p['x'] }}"
                                            y="214"
                                            text-anchor="middle"
                                            font-size="9"
                                            fill="#542D3D"
                                        >
                                            {{ $p['usia_tampilan'] }}
                                        </text>
                                    @endif
                                @endforeach

                                {{-- Judul sumbu X --}}
                                <text
                                    x="{{ ($xKiri + $xKanan) / 2 }}"
                                    y="242"
                                    font-size="11"
                                    font-weight="700"
                                    text-anchor="middle"
                                    fill="#542D3D"
                                >
                                    Tanggal pemeriksaan (atas) dan usia kehamilan dalam minggu (bawah)
                                </text>

                            </svg>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold text-slate-700">
                            <span class="inline-flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-green-600"></span>
                                Normal
                            </span>

                            <span class="inline-flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-red-600"></span>
                                Perlu Perhatian
                            </span>
                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            @if ($adaBB)
                                Cara membaca: garis tegak (kiri) menunjukkan berat badan ibu dalam kg,
                                garis mendatar (bawah) menunjukkan tanggal pemeriksaan dan usia kehamilan
                                dalam minggu. Titik yang naik berarti berat badan bertambah.
                            @else
                                Cara membaca: garis tegak (kiri) menunjukkan status pemeriksaan,
                                garis mendatar (bawah) menunjukkan tanggal pemeriksaan dan usia
                                kehamilan dalam minggu.
                            @endif
                        </p>

                    @endif

                @else

                    <div class="flex min-h-48 flex-col items-center justify-center rounded-xl bg-[#FFF5F8]">
                        <p class="text-sm font-semibold text-slate-600">
                            Belum ada data pemeriksaan
                        </p>

                        <p class="mt-1 text-sm text-slate-500">
                            Grafik akan tampil setelah ada hasil pemeriksaan.
                        </p>
                    </div>

                @endif
            </div>
        </div>
    @endif

    {{-- Riwayat Pemeriksaan Kehamilan --}}
    <div
        data-pager
        data-per-page="{{ $perHalaman }}"
        class="{{ $kartu }}"
    >
        {{-- Judul dan identitas --}}
        <div class="border-b border-[#F1D5E0] bg-white px-5 pb-4 pt-5">
            <h2 class="text-lg font-bold text-[#542D3D]">
                Riwayat Pemeriksaan
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                {{ $ibu->user?->name ?? 'Nama Ibu' }}
                <span class="mx-1">·</span>
                {{ $ibu->status_kehamilan?->value
                    ?? $ibu->status_kehamilan
                    ?? '-' }}
                <span class="mx-1">·</span>
                Ibu
            </p>

            {{-- Tab pemeriksaan --}}
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="{{ $tabAktif }}">
                    Pemeriksaan Kehamilan
                </span>
            </div>
        </div>

        @if ($filterPeriode && $daftarPeriode->isNotEmpty())
            <div class="flex justify-end px-5 py-3">
                <select
                    data-periode-filter
                    aria-label="Filter periode pemeriksaan"
                    class="rounded-xl border border-[#E99AB7] bg-white px-3 py-2 text-sm font-semibold text-[#542D3D] outline-none focus:ring-2 focus:ring-[#E99AB7]/40"
                >
                    <option value="">Semua Periode</option>

                    @foreach ($daftarPeriode as $periode)
                        <option value="{{ $periode }}">
                            {{ \Carbon\Carbon::createFromFormat(
                                'Y-m-d',
                                $periode . '-01'
                            )->translatedFormat('F Y') }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($riwayat->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                        <tr>
                            <th class="px-5 py-4">Tanggal</th>
                            <th class="px-5 py-4">Usia Kehamilan</th>
                            <th class="px-5 py-4 text-center">BB</th>
                            <th class="px-5 py-4 text-center">TB</th>
                            <th class="px-5 py-4 text-center">LILA</th>
                            <th class="px-5 py-4 text-center">Status</th>
                            <th class="px-5 py-4 text-center">Detail</th>
                        </tr>
                    </thead>

                    @foreach ($riwayat as $i => $r)
                        <tbody
                            data-row
                            data-periode="{{ $r['tanggal']
                                ? \Carbon\Carbon::parse($r['tanggal'])->format('Y-m')
                                : '' }}"
                            class="divide-y divide-[#F7E6ED]"
                        >
                            {{-- Baris utama --}}
                            <tr class="text-slate-700 transition-colors hover:bg-[#FFF7FA]">
                                <td class="whitespace-nowrap px-5 py-4 font-medium">
                                    {{ $formatTanggal($r['tanggal']) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    {{ $r['usia_tampilan'] }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    {{ $angka($r['bb']) }}
                                    {{ $r['bb'] !== null ? 'kg' : '' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    {{ $angka($r['tb']) }}
                                    {{ $r['tb'] !== null ? 'cm' : '' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    {{ $angka($r['lila']) }}
                                    {{ $r['lila'] !== null ? 'cm' : '' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    @if ($r['status'] === 'normal')
                                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1.5 text-xs font-bold text-green-700">
                                            Normal
                                        </span>
                                    @elseif ($r['status'] === 'perlu_perhatian')
                                        <span class="inline-flex rounded-full bg-red-100 px-3 py-1.5 text-xs font-bold text-red-700">
                                            Perlu Perhatian
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <button
                                        type="button"
                                        onclick="
                                            const detail = document.getElementById('detail-pemeriksaan-{{ $i }}');
                                            const terbuka = detail.classList.toggle('hidden');
                                            this.querySelector('span').textContent = terbuka ? '⌄' : '⌃';
                                            this.setAttribute('aria-expanded', String(!terbuka));
                                        "
                                        aria-label="Lihat detail pemeriksaan"
                                        aria-expanded="false"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-full text-lg font-bold text-[#C9517E] transition hover:bg-[#FCE7F0]"
                                    >
                                        <span>⌄</span>
                                    </button>
                                </td>
                            </tr>

                            {{-- Detail pemeriksaan --}}
                            <tr
                                id="detail-pemeriksaan-{{ $i }}"
                                class="hidden bg-[#FFFBFC]"
                            >
                                <td colspan="7" class="px-5 py-5">
                                    <div class="rounded-2xl border border-[#F1D5E0] bg-white p-5">
                                        <h3 class="mb-4 text-base font-bold text-[#542D3D]">
                                            Detail Pemeriksaan
                                        </h3>

                                        @php
                                            $pecahTd = array_pad(explode('/', (string) ($r['td'] ?? '')), 2, null);
                                            $nilaiSistol = $r['sistol'] ?? ($pecahTd[0] ?: null);
                                            $nilaiDiastol = $r['diastol'] ?? ($pecahTd[1] ?: null);
                                        @endphp

                                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                                            {{-- Hemoglobin --}}
                                            <div class="rounded-xl border border-[#F7E6ED] bg-[#FFFBFC] p-4">
                                                <p class="text-xs font-bold uppercase tracking-wide text-[#C06A8B]">
                                                    Hemoglobin (Hb)
                                                </p>

                                                <p class="mt-2 font-semibold text-[#542D3D]">
                                                    {{ $r['hb'] !== null
                                                        ? $angka($r['hb']) . ' g/dL'
                                                        : '-' }}
                                                </p>
                                            </div>

                                            {{-- Tekanan darah: sistolik --}}
                                            <div class="rounded-xl border border-[#F7E6ED] bg-[#FFFBFC] p-4">
                                                <p class="text-xs font-bold uppercase tracking-wide text-[#C06A8B]">
                                                    Tekanan Darah - Sistolik (mmHg)
                                                </p>

                                                <p class="mt-2 font-semibold text-[#542D3D]">
                                                    {{ $nilaiSistol !== null ? $nilaiSistol . ' mmHg' : '-' }}
                                                </p>
                                            </div>

                                            {{-- Tekanan darah: diastolik --}}
                                            <div class="rounded-xl border border-[#F7E6ED] bg-[#FFFBFC] p-4">
                                                <p class="text-xs font-bold uppercase tracking-wide text-[#C06A8B]">
                                                    Tekanan Darah - Diastolik (mmHg)
                                                </p>

                                                <p class="mt-2 font-semibold text-[#542D3D]">
                                                    {{ $nilaiDiastol !== null ? $nilaiDiastol . ' mmHg' : '-' }}
                                                </p>
                                            </div>

                                            {{-- Proteinuria --}}
                                            <div class="rounded-xl border border-[#F7E6ED] bg-[#FFFBFC] p-4">
                                                <p class="text-xs font-bold uppercase tracking-wide text-[#C06A8B]">
                                                    Proteinuria
                                                </p>

                                                <p class="mt-2 font-semibold text-[#542D3D]">
                                                    {{ $r['proteinuria'] ?? '-' }}
                                                </p>
                                            </div>

                                            {{-- Gejala berat --}}
                                            <div class="rounded-xl border border-[#F7E6ED] bg-[#FFFBFC] p-4">
                                                <p class="text-xs font-bold uppercase tracking-wide text-[#C06A8B]">
                                                    Gejala Berat
                                                </p>

                                                <p class="mt-2 font-semibold text-[#542D3D]">
                                                    {{ $r['gejala_berat'] ?? '-' }}
                                                </p>
                                            </div>

                                        </div>

                                        {{-- Keterangan status --}}
                                        @if ($r['status'] === 'perlu_perhatian')
                                            <div class="mt-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm leading-relaxed text-red-800">
                                                Hasil pemeriksaan menunjukkan kondisi yang perlu diperhatikan. Lakukan evaluasi dan tindak lanjut bersama bidan.
                                            </div>
                                        @elseif ($r['status'] === 'normal')
                                            <div class="mt-4 rounded-xl border border-green-100 bg-green-50 px-4 py-3 text-sm text-green-800">
                                                Status pemeriksaan tercatat normal.
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach

                    {{-- Data kosong setelah filter --}}
                    <tbody>
                        <tr data-pager-empty class="hidden">
                            <td colspan="7" class="px-5 py-10 text-center text-sm font-medium text-slate-600">
                                Data tidak ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Navigasi halaman --}}
            <div class="flex flex-col items-center justify-between gap-3 border-t border-[#F1D5E0] bg-white px-5 py-4 sm:flex-row">
                <p
                    data-pager-info
                    class="text-xs font-medium text-slate-600"
                ></p>

                <div
                    data-pager-nav
                    class="inline-flex items-center gap-1"
                ></div>
            </div>

        @else
            <div class="flex flex-col items-center justify-center px-5 py-12 text-center">
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                    <svg
                        class="h-6 w-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z"
                        />
                    </svg>
                </div>

                <p class="text-sm font-bold text-[#542D3D]">
                    Belum ada riwayat pemeriksaan kehamilan
                </p>

                <p class="mt-1 text-sm text-slate-500">
                    Riwayat akan ditampilkan setelah pemeriksaan ibu tersimpan.
                </p>
            </div>
        @endif
    </div>

    {{-- Riwayat Posyandu Anak --}}
    <div class="{{ $kartu }}">
        <div class="{{ $kepala }}">
            <div class="flex items-center gap-3">
                <span class="{{ $ikon }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6"/>
                    </svg>
                </span>

                <h2 class="text-base font-bold text-[#542D3D]">
                    Riwayat Posyandu Anak
                </h2>
            </div>
        </div>

        @if ($ibu->anak->isNotEmpty())
            <div class="space-y-5 p-5">
                @foreach ($ibu->anak as $anak)
                    @php
                        $pemeriksaanAnak = $anak->pemeriksaanPosyandu
                            ->sortByDesc('tgl_pemeriksaan')
                            ->values();

                        $pemeriksaanById = $pemeriksaanAnak->keyBy(fn ($p) => $p->getKey());

                        $usiaBulan = $anak->tgl_lahir
                            ? (int) \Carbon\Carbon::parse($anak->tgl_lahir)->diffInMonths(now())
                            : 0;

                        $usiaHari = $anak->tgl_lahir
                            ? (int) \Carbon\Carbon::parse($anak->tgl_lahir)->startOfDay()->diffInDays(now()->startOfDay())
                            : 0;

                        $belumImun = $susunBelum(
                            $jadwalImunisasi,
                            $anak->imunisasiAnak->pluck('id_jadwal_imunisasi')->filter()->unique(),
                            $usiaBulan,
                            $usiaHari
                        );

                        $belumVit = $susunBelum(
                            $jadwalVitamin,
                            $anak->pemberianVitaminAnak->pluck('id_jadwal_vitamin')->filter()->unique(),
                            $usiaBulan
                        );

                        // Imunisasi dan vitamin diambil dari catatan anak (termasuk input Admin).
                        $panelPemberian = [
                            'imunisasi' => [
                                'kolomNama'   => 'Jenis Vaksin',
                                'atributNama' => 'jenis_vaksin',
                                'baris'       => $susunBaris($anak->imunisasiAnak, 'jadwalImunisasi', 'jenis_vaksin', $pemeriksaanById),
                                'belum'       => $belumImun,
                                'kosong'      => 'Belum ada riwayat pemberian imunisasi.',
                                'semuaSudah'  => 'Semua imunisasi yang jatuh tempo sudah diberikan.',
                            ],
                            'vitamin' => [
                                'kolomNama'   => 'Jenis Vitamin',
                                'atributNama' => 'jenis_vitamin',
                                'baris'       => $susunBaris($anak->pemberianVitaminAnak, 'jadwalVitamin', 'jenis_vitamin', $pemeriksaanById),
                                'belum'       => $belumVit,
                                'kosong'      => 'Belum ada riwayat pemberian vitamin.',
                                'semuaSudah'  => 'Semua vitamin yang jatuh tempo sudah diberikan.',
                            ],
                        ];
                    @endphp

                    <div data-riwayat-anak class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white">

                        {{-- Judul dan identitas --}}
                        <div class="border-b border-[#F1D5E0] bg-white px-5 pb-4 pt-5">
                            <h3 class="text-lg font-bold text-[#542D3D]">
                                Riwayat Pemeriksaan
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                {{ $anak->nama_anak }}
                                <span class="mx-1">-</span>
                                {{ $usiaBulan }} bulan
                                <span class="mx-1">-</span>
                                Ibu: {{ $ibu->user?->name ?? '-' }}
                            </p>

                            {{-- Tab --}}
                            <div class="mt-4 flex flex-wrap items-center gap-2" role="tablist">
                                @foreach (['pengukuran' => 'Pengukuran', 'imunisasi' => 'Imunisasi', 'vitamin' => 'Vitamin'] as $kunciTab => $teksTab)
                                    <button type="button" role="tab"
                                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                            data-anak-tab="{{ $kunciTab }}"
                                            data-kelas-aktif="{{ $tabAktif }}"
                                            data-kelas-nonaktif="{{ $tabNonaktif }}"
                                            class="{{ $loop->first ? $tabAktif : $tabNonaktif }}">
                                        {{ $teksTab }}
                                    </button>
                                @endforeach
                            </div>

                            {{-- Pilihan Sudah / Belum: hanya tampil di tab Imunisasi dan Vitamin --}}
                            <div data-anak-status-bar class="mt-3 hidden flex-wrap items-center justify-start gap-2">
                                <button type="button"
                                        data-anak-status-tab="sudah"
                                        data-kelas-aktif="{{ $tabAktif }}"
                                        data-kelas-nonaktif="{{ $tabNonaktif }}"
                                        aria-selected="true"
                                        class="{{ $tabAktif }}">
                                    Sudah
                                </button>

                                <button type="button"
                                        data-anak-status-tab="belum"
                                        data-kelas-aktif="{{ $tabAktif }}"
                                        data-kelas-nonaktif="{{ $tabNonaktif }}"
                                        aria-selected="false"
                                        class="{{ $tabNonaktif }}">
                                    Belum
                                </button>
                            </div>
                        </div>

                        {{-- Panel: Pengukuran --}}
                        <div data-anak-panel="pengukuran">
                            @if ($pemeriksaanAnak->isNotEmpty())
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[780px] text-left text-sm">
                                        <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                                            <tr>
                                                <th class="px-5 py-4">Tanggal</th>
                                                <th class="px-5 py-4">Kegiatan</th>
                                                <th class="px-5 py-4 text-center">BB</th>
                                                <th class="px-5 py-4 text-center">TB</th>
                                                <th class="px-5 py-4 text-center">Lingkar Kepala</th>
                                                <th class="px-5 py-4 text-center">LILA</th>
                                                <th class="px-5 py-4 text-center">Status</th>
                                                <th class="px-5 py-4 text-center">Detail</th>
                                            </tr>
                                        </thead>

                                        @foreach ($pemeriksaanAnak as $p)
                                            <tbody class="divide-y divide-[#F7E6ED]">
                                                <tr class="text-slate-700 transition-colors hover:bg-[#FFF7FA]">
                                                    <td class="whitespace-nowrap px-5 py-4 font-medium text-[#542D3D]">
                                                        {{ $formatTanggal($p->tgl_pemeriksaan) }}
                                                    </td>

                                                    <td class="px-5 py-4">
                                                        <p class="font-bold text-[#542D3D]">
                                                            {{ $p->kegiatan?->jenis_kegiatan ?? '-' }}
                                                        </p>

                                                        @if ($p->kegiatan?->lokasi)
                                                            <p class="mt-0.5 text-xs text-slate-500">
                                                                {{ $p->kegiatan->lokasi }}
                                                            </p>
                                                        @endif
                                                    </td>

                                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                                        {{ $angka($p->berat_badan) }}{{ $p->berat_badan !== null ? ' kg' : '' }}
                                                    </td>

                                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                                        {{ $angka($p->tinggi_badan) }}{{ $p->tinggi_badan !== null ? ' cm' : '' }}
                                                    </td>

                                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                                        {{ $angka($p->lingkar_kepala) }}{{ $p->lingkar_kepala !== null ? ' cm' : '' }}
                                                    </td>

                                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                                        {{ $angka($p->lila) }}{{ $p->lila !== null ? ' cm' : '' }}
                                                    </td>

                                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                                        @if ($p->status_stunting)
                                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $warnaStunting($p->status_stunting) }}">
                                                                {{ $labelStunting($p->status_stunting) }}
                                                            </span>
                                                        @else
                                                            <span class="text-slate-400">-</span>
                                                        @endif
                                                    </td>

                                                    <td class="px-5 py-4 text-center">
                                                        <button type="button"
                                                                data-anak-detail-toggle
                                                                aria-expanded="false"
                                                                aria-label="Lihat detail pemeriksaan"
                                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#C9517E] transition hover:bg-[#FCE7F0]">
                                                            <svg class="h-5 w-5 transition-transform" viewBox="0 0 24 24"
                                                                 fill="none" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                                                            </svg>
                                                        </button>
                                                    </td>
                                                </tr>

                                                <tr class="hidden bg-[#FFFBFC]" data-anak-detail>
                                                    <td colspan="8" class="px-5 py-4">
                                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                                            <div class="rounded-xl border border-[#F1D5E0] p-3">
                                                                <p class="text-xs text-slate-500">Kegiatan</p>
                                                                <p class="mt-1 font-semibold text-[#542D3D]">
                                                                    {{ $p->kegiatan?->jenis_kegiatan ?? '-' }}
                                                                </p>
                                                            </div>

                                                            <div class="rounded-xl border border-[#F1D5E0] p-3">
                                                                <p class="text-xs text-slate-500">Lokasi</p>
                                                                <p class="mt-1 font-semibold text-[#542D3D]">
                                                                    {{ $p->kegiatan?->lokasi ?? '-' }}
                                                                </p>
                                                            </div>

                                                            <div class="rounded-xl border border-[#F1D5E0] p-3">
                                                                <p class="text-xs text-slate-500">Wilayah</p>
                                                                <p class="mt-1 font-semibold text-[#542D3D]">
                                                                    RW {{ $p->kegiatan?->rw?->nomor_rw ?? '-' }},
                                                                    RT {{ $p->kegiatan?->rt?->nomor_rt ?? '-' }}
                                                                </p>
                                                            </div>

                                                            <div class="rounded-xl border border-[#F1D5E0] p-3">
                                                                <p class="text-xs text-slate-500">Petugas</p>
                                                                <p class="mt-1 font-semibold text-[#542D3D]">
                                                                    {{ $namaPetugas($p) }}
                                                                </p>
                                                                <p class="text-xs text-slate-500">
                                                                    {{ $peranPetugas($p) }}
                                                                </p>
                                                            </div>

                                                            <div class="rounded-xl border border-[#F1D5E0] p-3 sm:col-span-2">
                                                                <p class="text-xs text-slate-500">Status Stunting</p>
                                                                <p class="mt-1 font-semibold text-[#542D3D]">
                                                                    {{ $labelStunting($p->status_stunting) }}
                                                                </p>
                                                                <p class="mt-1 text-sm text-slate-600">
                                                                    @switch($p->status_stunting)
                                                                        @case('normal')
                                                                            Hasil pengukuran tinggi badan menurut umur tercatat normal.
                                                                            @break
                                                                        @case('waspada')
                                                                            Hasil pengukuran perlu dipantau pada pemeriksaan berikutnya.
                                                                            @break
                                                                        @case('pendek')
                                                                            Hasil pengukuran menunjukkan kategori pendek dan perlu tindak lanjut.
                                                                            @break
                                                                        @case('sangat_pendek')
                                                                            Hasil pengukuran menunjukkan kategori sangat pendek dan perlu tindak lanjut.
                                                                            @break
                                                                        @default
                                                                            Belum ada keterangan status stunting.
                                                                    @endswitch
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        @endforeach
                                    </table>
                                </div>
                            @else
                                <div class="px-5 py-10 text-center">
                                    <p class="text-sm font-semibold text-slate-600">
                                        Belum ada riwayat pengukuran.
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Data akan ditampilkan setelah pemeriksaan tersimpan.
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- Panel: Imunisasi dan Vitamin --}}
                        @foreach ($panelPemberian as $kunci => $panel)
                            <div data-anak-panel="{{ $kunci }}" class="hidden">

                                {{-- Sudah diberikan --}}
                                <div data-anak-status-panel="sudah" class="p-5">
                                    @if ($panel['baris']->isNotEmpty())
                                        <div class="overflow-x-auto rounded-xl border border-[#F1D5E0]">
                                            <table class="w-full min-w-[860px] text-left text-sm">
                                                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                                                    <tr>
                                                        <th class="px-5 py-4">Tanggal</th>
                                                        <th class="px-5 py-4">Kegiatan</th>
                                                        <th class="px-5 py-4">{{ $panel['kolomNama'] }}</th>
                                                        <th class="px-5 py-4">Dosis &amp; Cara Pemberian</th>
                                                        <th class="px-5 py-4">Sumber</th>
                                                        <th class="px-5 py-4">Dicatat Oleh</th>
                                                    </tr>
                                                </thead>

                                                <tbody class="divide-y divide-[#F7E6ED] bg-white">
                                                    @foreach ($panel['baris'] as $b)
                                                        <tr class="text-slate-700 transition-colors hover:bg-[#FFF7FA]">
                                                            <td class="whitespace-nowrap px-5 py-4 font-medium text-[#542D3D]">
                                                                {{ $formatTanggal($b['tanggal']) }}
                                                            </td>

                                                            <td class="px-5 py-4">
                                                                @if ($b['kegiatan'])
                                                                    <p class="font-bold text-[#542D3D]">
                                                                        {{ $b['kegiatan'] }}
                                                                    </p>

                                                                    @if ($b['lokasi'])
                                                                        <p class="mt-0.5 text-xs text-slate-500">
                                                                            {{ $b['lokasi'] }}
                                                                        </p>
                                                                    @endif
                                                                @else
                                                                    <span class="text-slate-500">
                                                                        Saat pendaftaran anak
                                                                    </span>
                                                                @endif
                                                            </td>

                                                            <td class="px-5 py-4 font-bold text-[#542D3D]">
                                                                {{ $b['nama'] }}
                                                            </td>

                                                            <td class="px-5 py-4">
                                                                {{ $b['dosis'] }}
                                                            </td>

                                                            <td class="whitespace-nowrap px-5 py-4">
                                                                @if ($b['sumber'] === 'Posyandu')
                                                                    <span class="inline-flex rounded-full bg-pink-100 px-3 py-1 text-xs font-bold text-pink-700">
                                                                        Posyandu
                                                                    </span>
                                                                @else
                                                                    <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">
                                                                        Admin
                                                                    </span>
                                                                @endif
                                                            </td>

                                                            <td class="whitespace-nowrap px-5 py-4">
                                                                {{ $b['petugas'] }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="rounded-xl bg-[#FFF5F8] px-4 py-6 text-center text-sm text-slate-500">
                                            {{ $panel['kosong'] }}
                                        </p>
                                    @endif
                                </div>

                                {{-- Belum diberikan: 1 baris = 1 jadwal --}}
                                <div data-anak-status-panel="belum" class="hidden p-5">
                                    @if ($panel['belum']->isNotEmpty())
                                        <div class="overflow-x-auto rounded-xl border border-[#F1D5E0]">
                                            <table class="w-full min-w-[600px] text-left text-sm">
                                                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                                                    <tr>
                                                        <th class="px-5 py-4">{{ $panel['kolomNama'] }}</th>
                                                        <th class="px-5 py-4">Dosis &amp; Cara Pemberian</th>
                                                        <th class="px-5 py-4">Usia Pemberian</th>
                                                        <th class="px-5 py-4">Status</th>
                                                    </tr>
                                                </thead>

                                                <tbody class="divide-y divide-[#F7E6ED] bg-white">
                                                    @foreach ($panel['belum'] as $jadwal)
                                                        <tr class="text-slate-700 transition-colors hover:bg-[#FFF7FA]">
                                                            <td class="px-5 py-4 font-bold text-[#542D3D]">
                                                                {{ $jadwal->{$panel['atributNama']} ?? '-' }}
                                                            </td>

                                                            <td class="px-5 py-4">
                                                                {{ $dosisDari($jadwal) }}
                                                            </td>

                                                            <td class="whitespace-nowrap px-5 py-4">
                                                                {{ $ambil($jadwal, ['usia_min_bulan']) ?? 0 }} bulan
                                                            </td>

                                                            <td class="px-5 py-4">
                                                                <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-bold text-yellow-700">
                                                                    Belum diberikan
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="rounded-xl bg-green-50 px-4 py-4 text-center text-sm font-medium text-green-700">
                                            {{ $panel['semuaSudah'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                    </div>{{-- tutup data-riwayat-anak --}}
                @endforeach
            </div>
        @else
            <div class="px-5 py-10 text-center text-sm text-slate-500">
                Belum ada data anak untuk menampilkan riwayat Posyandu.
            </div>
        @endif
    </div>
</div>

{{-- Script paginasi dan tab --}}
@once
    @push('scripts')
        <script>
            (function () {
                if (window.__sikiaPager) return;

                window.__sikiaPager = true;

                var BTN = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';

                var BTN_ON = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm';

                var BTN_OFF = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';

                function tombol(teks, kelas, aksi, label) {
                    var el = document.createElement(aksi ? 'button' : 'span');

                    el.className = kelas;
                    el.textContent = teks;

                    if (label) {
                        el.setAttribute('aria-label', label);
                    }

                    if (aksi) {
                        el.type = 'button';
                        el.addEventListener('click', aksi);
                    } else if (kelas === BTN_OFF) {
                        el.setAttribute('aria-disabled', 'true');
                    }

                    return el;
                }

                function mulai(box) {
                    var per = parseInt(box.dataset.perPage || '10', 10);

                    var rows   = [].slice.call(box.querySelectorAll('[data-row]'));
                    var info   = box.querySelector('[data-pager-info]');
                    var nav    = box.querySelector('[data-pager-nav]');
                    var kosong = box.querySelector('[data-pager-empty]');
                    var pilih  = box.querySelector('[data-periode-filter]');

                    var state = { page: 1, filter: '' };

                    function gambar() {
                        var daftar = rows.filter(function (r) {
                            return state.filter === '' || r.dataset.periode === state.filter;
                        });

                        var total   = daftar.length;
                        var halaman = Math.max(1, Math.ceil(total / per));

                        if (state.page > halaman) {
                            state.page = halaman;
                        }

                        var awal  = (state.page - 1) * per;
                        var akhir = Math.min(awal + per, total);

                        rows.forEach(function (r) {
                            r.classList.add('hidden');
                        });

                        daftar.slice(awal, akhir).forEach(function (r) {
                            r.classList.remove('hidden');
                        });

                        if (kosong) {
                            kosong.classList.toggle('hidden', total > 0);
                        }

                        if (info) {
                            info.textContent = total
                                ? 'Menampilkan ' + (awal + 1) + '–' + akhir + ' dari ' + total + ' data'
                                : 'Tidak ada data';
                        }

                        if (!nav) return;

                        nav.innerHTML = '';

                        if (halaman <= 1) return;

                        var ke = function (p) {
                            return function () {
                                state.page = p;
                                gambar();
                            };
                        };

                        nav.appendChild(
                            state.page === 1
                                ? tombol('‹', BTN_OFF)
                                : tombol('‹', BTN + ' text-lg text-[#C9517E]', ke(state.page - 1), 'Halaman sebelumnya')
                        );

                        var dari   = Math.max(state.page - 1, 1);
                        var sampai = Math.min(state.page + 1, halaman);

                        if (dari > 1) {
                            nav.appendChild(tombol('1', BTN, ke(1)));

                            if (dari > 2) {
                                nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                            }
                        }

                        for (var i = dari; i <= sampai; i++) {
                            nav.appendChild(
                                i === state.page
                                    ? tombol(String(i), BTN_ON)
                                    : tombol(String(i), BTN, ke(i))
                            );
                        }

                        if (sampai < halaman) {
                            if (sampai < halaman - 1) {
                                nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                            }

                            nav.appendChild(tombol(String(halaman), BTN, ke(halaman)));
                        }

                        nav.appendChild(
                            state.page === halaman
                                ? tombol('›', BTN_OFF)
                                : tombol('›', BTN + ' text-lg text-[#C9517E]', ke(state.page + 1), 'Halaman berikutnya')
                        );
                    }

                    if (pilih) {
                        pilih.addEventListener('change', function () {
                            state.filter = pilih.value;
                            state.page = 1;
                            gambar();
                        });
                    }

                    gambar();
                }

                function jalankan() {
                    document.querySelectorAll('[data-pager]').forEach(mulai);
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', jalankan);
                } else {
                    jalankan();
                }

                // Tab riwayat anak, tombol Sudah/Belum, dan detail pengukuran.
                document.addEventListener('click', function (event) {

                    // Tab Pengukuran, Imunisasi, Vitamin.
                    var tab = event.target.closest('[data-anak-tab]');

                    if (tab) {
                        var wadah = tab.closest('[data-riwayat-anak]');

                        if (!wadah) return;

                        wadah.querySelectorAll('[data-anak-tab]').forEach(function (t) {
                            var aktif = t === tab;

                            t.className = aktif
                                ? t.dataset.kelasAktif
                                : t.dataset.kelasNonaktif;

                            t.setAttribute('aria-selected', aktif ? 'true' : 'false');
                        });

                        wadah.querySelectorAll('[data-anak-panel]').forEach(function (panel) {
                            panel.classList.toggle(
                                'hidden',
                                panel.dataset.anakPanel !== tab.dataset.anakTab
                            );
                        });

                        // Sudah/Belum hanya muncul di tab Imunisasi dan Vitamin
                        var bar = wadah.querySelector('[data-anak-status-bar]');

                        if (bar) {
                            var bukanPengukuran = tab.dataset.anakTab !== 'pengukuran';

                            bar.classList.toggle('hidden', !bukanPengukuran);
                            bar.classList.toggle('flex', bukanPengukuran);
                        }

                        return;
                    }

                    // Tombol Sudah dan Belum pada panel imunisasi atau vitamin.
                    var tombolStatus = event.target.closest('[data-anak-status-tab]');

                    if (tombolStatus) {
                        var panelUtama = tombolStatus.closest('[data-riwayat-anak]');

                        if (!panelUtama) return;

                        panelUtama.querySelectorAll('[data-anak-status-tab]').forEach(function (t) {
                            var aktif = t === tombolStatus;

                            t.className = aktif
                                ? t.dataset.kelasAktif
                                : t.dataset.kelasNonaktif;

                            t.setAttribute('aria-selected', aktif ? 'true' : 'false');
                        });

                        panelUtama.querySelectorAll('[data-anak-status-panel]').forEach(function (panel) {
                            panel.classList.toggle(
                                'hidden',
                                panel.dataset.anakStatusPanel !== tombolStatus.dataset.anakStatusTab
                            );
                        });

                        return;
                    }

                    // Buka dan tutup detail pengukuran anak.
                    var tombolDetail = event.target.closest('[data-anak-detail-toggle]');

                    if (tombolDetail) {
                        var baris  = tombolDetail.closest('tr');
                        var detail = baris ? baris.nextElementSibling : null;

                        if (!detail || !detail.hasAttribute('data-anak-detail')) return;

                        var tertutup = detail.classList.toggle('hidden');

                        tombolDetail.setAttribute('aria-expanded', tertutup ? 'false' : 'true');

                        var ikon = tombolDetail.querySelector('svg');

                        if (ikon) {
                            ikon.classList.toggle('rotate-180', !tertutup);
                        }
                    }
                });
            })();
        </script>
    @endpush
@endonce