@php
    $ibu = $anak->ibu;

    $riwayatPemeriksaan  = $riwayatPemeriksaan ?? collect();
    $pemeriksaanTerakhir = $pemeriksaanTerakhir ?? null;

    $isAdmin = $base === 'admin';
    $isIbu   = $base === 'ibu';
    $isBidan = $base === 'bidan';
    $isKader = $base === 'kader';
    $isStaf  = $isBidan || $isKader; // Kader memakai tampilan yang sama dengan Bidan

    $formatTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $angka = fn ($v) => ($v === null || $v === '') ? '-' : number_format((float) $v, 1, ',', '.');
    $satuan = fn ($v, $s) => ($v === null || $v === '') ? '-' : number_format((float) $v, 1, ',', '.') . ' ' . $s;

    // Mengambil kolom secara aman: bila kolom tidak ada, hasilnya null
    $ambil = function ($model, array $kolom) {
        if (! $model) return null;

        $atribut = $model->getAttributes();

        foreach ($kolom as $k) {
            if (array_key_exists($k, $atribut) && $atribut[$k] !== null && $atribut[$k] !== '') {
                return $atribut[$k];
            }
        }

        return null;
    };

    $relasi = function ($model, string $nama) {
        if (! $model) return null;
        if ($model->relationLoaded($nama)) return $model->getRelation($nama);
        return method_exists($model, $nama) ? $model->{$nama}()->first() : null;
    };

    // Alamat ibu
    $alamatDari = function ($w) use ($relasi) {
        if (! $w) return '-';

        $kec  = $relasi($w, 'kecamatan');
        $desa = $relasi($w, 'kelurahanDesa');
        $rw   = $relasi($w, 'rw');
        $rt   = $relasi($w, 'rt');

        $kolomKec  = $w->getAttribute('kecamatan');
        $kolomDesa = $w->getAttribute('kelurahan');
        $namaKec   = $kec?->nama_kecamatan ?? (is_string($kolomKec) && $kolomKec !== '' ? $kolomKec : null);

        // Satu awalan saja: "Desa X" atau "Kelurahan X"
        $bersih = fn ($n) => preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim((string) $n));

        $bagian = [];
        if ($namaKec) $bagian[] = 'Kec. ' . $namaKec;

        if ($desa?->nama_kelurahan_desa) {
            $bagian[] = (strtolower((string) $desa->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ') . $bersih($desa->nama_kelurahan_desa);
        } elseif (is_string($kolomDesa) && $kolomDesa !== '') {
            $bagian[] = 'Desa ' . $bersih($kolomDesa);
        }

        $nomor = array_filter([
            $rt?->nomor_rt ? 'RT ' . $rt->nomor_rt : null,
            $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : null,
        ]);
        if ($nomor) $bagian[] = implode('/', $nomor);

        return $bagian ? implode(', ', $bagian) : ($w->getAttribute('nama_wilayah') ?: '-');
    };

    // Nama Posyandu (RW) dari wilayah kerja ibu
    $posyanduDari = function ($w) use ($relasi) {
        $rw   = $relasi($w, 'rw');
        $desa = $relasi($w, 'kelurahanDesa');

        if (! $rw?->nomor_rw) return '-';

        return trim('Posyandu RW ' . $rw->nomor_rw . ' ' . ($desa?->nama_kelurahan_desa ?? ''));
    };

    // Status kesehatan umum
    $labelStatus = fn ($s) => match ($s) {
        'normal' => 'Normal',
        'perlu_perhatian' => 'Perlu Perhatian',
        default => 'Belum ada status',
    };

    $badge = fn ($s) => match ($s) {
        'normal' => 'bg-green-100 text-green-700',
        'perlu_perhatian' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    // Status gizi: Normal, Normal (Waspada), Pendek (Stunting), Sangat Pendek (Stunting Berat)
    $kunciStatus = function ($s) {
        $t = strtolower(str_replace('_', ' ', (string) $s));

        return match (true) {
            $t === '' => '',
            str_contains($t, 'sangat') => 'sangat_pendek',
            str_contains($t, 'waspada') => 'waspada',
            str_contains($t, 'pendek') => 'pendek',
            str_contains($t, 'normal') => 'normal',
            default => $t,
        };
    };

    $labelStunting = fn ($s) => match ($kunciStatus($s)) {
        'normal' => 'Normal',
        'waspada' => 'Normal (Waspada)',
        'pendek' => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
        '' => 'Belum ada status',
        default => \Illuminate\Support\Str::headline((string) $s),
    };

    $warnaStunting = fn ($s) => match ($kunciStatus($s)) {
        'normal' => 'bg-green-100 text-green-700',
        'waspada' => 'bg-yellow-100 text-yellow-700',
        'pendek' => 'bg-orange-100 text-orange-700',
        'sangat_pendek' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $labelRisiko = fn ($s) => match ($s) {
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        default => null,
    };

    $warnaRisiko = fn ($s) => match ($s) {
        'rendah' => 'bg-green-100 text-green-700',
        'sedang' => 'bg-yellow-100 text-yellow-700',
        'tinggi' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    // Status untuk Admin, Bidan, dan Kader: status gizi bila ada, jika tidak status kesehatan
    $statusGizi = function ($item) use ($labelStunting, $warnaStunting, $labelStatus, $badge) {
        if ($item && $item->status_stunting) {
            return [$labelStunting($item->status_stunting), $warnaStunting($item->status_stunting)];
        }

        if ($item && $item->status_kesehatan) {
            return [$labelStatus($item->status_kesehatan), $badge($item->status_kesehatan)];
        }

        return [null, null];
    };

    // Ringkasan imunisasi dan vitamin pada satu pemeriksaan (aman bila kolom/relasi belum ada)
    $ringkasImunVit = function ($pemeriksaan) use ($ambil) {
        if (! $pemeriksaan) return [null, null];

        $dariRelasi = function (array $daftarRelasi, array $jalurNama) use ($pemeriksaan) {
            foreach ($daftarRelasi as $nama) {
                if (! method_exists($pemeriksaan, $nama)) continue;

                $hasil = rescue(function () use ($pemeriksaan, $nama, $jalurNama) {
                    $data = $pemeriksaan->relationLoaded($nama)
                        ? $pemeriksaan->getRelation($nama)
                        : $pemeriksaan->{$nama}()->get();

                    $data = $data instanceof \Illuminate\Support\Collection ? $data : collect([$data]);

                    return $data->filter()->map(function ($m) use ($jalurNama) {
                        foreach ($jalurNama as $jalur) {
                            $nilai = data_get($m, $jalur);
                            if (filled($nilai)) return $nilai;
                        }
                        return null;
                    })->filter()->unique()->implode(', ');
                }, null, false);

                if (filled($hasil)) return $hasil;
            }

            return null;
        };

        $imunisasi = $ambil($pemeriksaan, ['imunisasi', 'vaksin'])
            ?? $dariRelasi(
                ['imunisasi', 'imunisasiAnak', 'riwayatImunisasi'],
                ['jenis_vaksin', 'nama_vaksin', 'jadwalImunisasi.jenis_vaksin', 'jadwal.jenis_vaksin', 'vaksin.jenis_vaksin']
            );

        $vitamin = $ambil($pemeriksaan, ['vitamin'])
            ?? $dariRelasi(
                ['vitamin', 'pemberianVitamin', 'riwayatVitamin'],
                ['jenis_vitamin', 'nama_vitamin', 'jadwalVitamin.jenis_vitamin', 'jadwal.jenis_vitamin']
            );

        return [$imunisasi, $vitamin];
    };

    // Pemeriksaan terakhir
    $statusTerakhir  = $pemeriksaanTerakhir?->status_kesehatan;
    $beratTerakhir   = $pemeriksaanTerakhir?->berat_badan;
    $tinggiTerakhir  = $pemeriksaanTerakhir?->tinggi_badan;
    $tanggalTerakhir = $pemeriksaanTerakhir?->tgl_pemeriksaan ?? $pemeriksaanTerakhir?->kegiatan?->tanggal;

    $statusStunting = $pemeriksaanTerakhir?->status_stunting;
    $zScoreTbu      = $pemeriksaanTerakhir?->z_score_tbu;
    $risikoTerakhir = $pemeriksaanTerakhir?->tingkat_risiko;

    [$statusGiziLabel, $statusGiziWarna] = $statusGizi($pemeriksaanTerakhir);

    // Imunisasi dan vitamin terakhir (dapat juga dikirim controller lewat $imunisasiTerakhir / $vitaminTerakhir)
    [$imunTerakhir, $vitTerakhir] = $ringkasImunVit($pemeriksaanTerakhir);
    $imunTerakhir = $imunisasiTerakhir ?? $imunTerakhir;
    $vitTerakhir  = $vitaminTerakhir ?? $vitTerakhir;

    // Identitas anak
    $nikAnak          = $ambil($anak, ['nik_anak', 'nik']);
    $tanggalLahirAnak = $ambil($anak, ['tanggal_lahir', 'tgl_lahir']);
    $tempatLahirAnak  = $ambil($anak, ['tempat_lahir']);
    $jenisKelaminAnak = match (strtoupper((string) $ambil($anak, ['jenis_kelamin', 'jk']))) {
        'L', 'LAKI-LAKI' => 'Laki-laki',
        'P', 'PEREMPUAN' => 'Perempuan',
        default => '-',
    };

    // Usia anak saat ini
    $tglLahir  = $tanggalLahirAnak ? \Carbon\Carbon::parse($tanggalLahirAnak) : null;
    $totalBln  = $tglLahir ? (int) $tglLahir->diffInMonths(now()) : null;
    $labelUsia = $totalBln === null
        ? '-'
        : ((intdiv($totalBln, 12) > 0 ? intdiv($totalBln, 12) . ' th ' : '') . ($totalBln % 12) . ' bln');

    // Identitas ibu
    $nikIbu          = $ambil($ibu, ['nik']);
    $tanggalLahirIbu = $ambil($ibu, ['tanggal_lahir', 'tgl_lahir']);
    $keysHp          = ['nomor_hp', 'no_hp', 'no_telepon', 'telepon', 'phone'];
    $nomorHp         = $ambil($ibu, $keysHp) ?? $ambil($ibu?->user, $keysHp);

    // Isi kartu identitas per role
    if ($isAdmin) {
        $judulIdentitas = 'Data Anak';
        $dataIdentitas = [
            'NIK'           => $nikAnak ?: '-',
            'Nama'          => $anak->nama_anak ?: '-',
            'Tanggal Lahir' => $formatTanggal($tanggalLahirAnak),
            'Tempat Lahir'  => $tempatLahirAnak ?: '-',
            'JK'            => $jenisKelaminAnak,
        ];
    } elseif ($isIbu) {
        $judulIdentitas = 'Identitas Anak';
        $dataIdentitas = [
            'Nama Anak'     => $anak->nama_anak ?: '-',
            'Usia'          => $labelUsia,
            'Jenis Kelamin' => $jenisKelaminAnak,
            'Posyandu'      => $posyanduDari($ibu?->wilayahKerja),
        ];
    } else {
        // Bidan dan Kader
        $judulIdentitas = 'Identitas';
        $dataIdentitas = [
            'Nama Anak' => $anak->nama_anak ?: '-',
            'Usia'      => $labelUsia,
            'Nama Ibu'  => $ibu?->user?->name ?? '-',
            'Alamat'    => $alamatDari($ibu?->wilayahKerja),
            'Posyandu'  => $posyanduDari($ibu?->wilayahKerja),
        ];
    }

    $dataIbu = [
        'NIK'           => $nikIbu ?: '-',
        'Nama'          => $ibu?->user?->name ?? '-',
        'Tanggal Lahir' => $formatTanggal($tanggalLahirIbu),
        'Nomor HP'      => $nomorHp ?: '-',
        'Alamat'        => $alamatDari($ibu?->wilayahKerja),
    ];

    // Data grafik
    $kolomGrafik = [
        'berat_badan'  => ['label' => 'Berat Badan',  'satuan' => 'kg', 'warna' => '#C9517E'],
        'tinggi_badan' => ['label' => 'Tinggi Badan', 'satuan' => 'cm', 'warna' => '#3F8F8B'],
    ];

    $adaPengukuran = $riwayatPemeriksaan->contains(
        fn ($item) => $item->berat_badan !== null || $item->tinggi_badan !== null
    );

    $dataGrafik = [];

    foreach ($kolomGrafik as $kolom => $konfigurasi) {
        $data = $riwayatPemeriksaan
            ->filter(fn ($item) => $item->{$kolom} !== null)
            ->values()
            ->take(-12)
            ->values();

        $jumlah   = $data->count();
        $minimum  = $jumlah > 0 ? (float) $data->min($kolom) : 0;
        $maksimum = $jumlah > 0 ? (float) $data->max($kolom) : 0;
        $rentang  = max($maksimum - $minimum, 1);

        $xKiri = 70; $xKanan = 570; $yAtas = 40; $yBawah = 170;

        $points = [];

        foreach ($data as $index => $item) {
            $x = $jumlah > 1
                ? $xKiri + ($index * (($xKanan - $xKiri) / ($jumlah - 1)))
                : ($xKiri + $xKanan) / 2;

            $nilai = (float) $item->{$kolom};

            $y = $maksimum === $minimum
                ? ($yAtas + $yBawah) / 2
                : $yBawah - ((($nilai - $minimum) / $rentang) * ($yBawah - $yAtas));

            $points[] = [
                'x' => round($x, 1),
                'y' => round($y, 1),
                'nilai' => $nilai,
                'tanggal' => $item->kegiatan?->tanggal,
                'status' => $item->status_kesehatan,
            ];
        }

        $dataGrafik[$kolom] = $konfigurasi + [
            'jumlah' => $jumlah,
            'minimum' => $minimum,
            'maksimum' => $maksimum,
            'points' => $points,
        ];
    }

    // Riwayat terbaru di atas
    $riwayatTerbaru = $riwayatPemeriksaan
        ->sortByDesc(fn ($item) => $item->kegiatan?->tanggal)
        ->values();

    $perHalaman  = 10;
    $jumlahKolom = $isIbu ? 5 : ($isAdmin ? 6 : 7);

    $filterPeriode = ! empty($tampilanGabungan);

    $daftarPeriode = $riwayatTerbaru
        ->map(fn ($item) => $item->kegiatan?->tanggal
            ? \Carbon\Carbon::parse($item->kegiatan->tanggal)->format('Y-m')
            : null)
        ->filter()->unique()->values();

    // Gaya bersama (hover sama dengan detail ibu)
    $kartu  = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
    $kepala = 'flex flex-wrap items-center justify-between gap-3 border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-3.5';
    $ikon   = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#C9517E] shadow-sm';
    $selectClass = 'rounded-xl border-2 border-[#E99AB7] bg-white px-3 py-2 text-sm font-semibold text-[#542D3D] outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $btnKembali  = 'inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 active:scale-[0.98]';
    $btnEdit     = 'inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-[#E99AB7] px-5 py-2.5 text-sm font-semibold text-[#542D3D] shadow-sm transition hover:border-[#DD87A8] hover:bg-[#DD87A8] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98]';

    $remahRoti = $isAdmin ? 'Data Master / Data Anak' : ($isBidan ? 'Posyandu Anak' : 'Pendataan Posyandu');
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul halaman: tombol Kembali di kanan atas (Admin, Bidan, Kader) --}}
    @if (empty($tampilanGabungan))
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Detail {{ $anak->nama_anak }}</h1>
                <p class="mt-1 text-sm font-medium text-slate-600">{{ $remahRoti }} / Detail</p>
            </div>

            @unless ($isIbu)
                <div class="flex gap-2">
<<<<<<< Updated upstream
                    <a href="{{ route($base.'.data-anak.index') }}" class="{{ $btnKembali }}">Kembali</a>
=======
                    <a href="{{ $urlKembali }}" class="{{ $btnKembali }}">Kembali</a>
>>>>>>> Stashed changes

                    @if ($isAdmin)
                        @can('anak.update')
                            <a href="{{ route('admin.data-anak.edit', $anak) }}" class="{{ $btnEdit }}">Edit</a>
                        @endcan
                    @endif
                </div>
            @endunless
        </div>
    @elseif (($jumlahAnak ?? 1) > 1)
        <h2 class="text-xl font-bold text-[#542D3D]">Detail {{ $anak->nama_anak }}</h2>
    @endif

    {{-- Identitas (kiri) dan Status (kanan) --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <section class="{{ $kartu }} lg:col-span-2">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6"/></svg></span>
                    <h2 class="text-base font-bold text-[#542D3D]">{{ $judulIdentitas }}</h2>
                </div>
            </div>

            <dl class="divide-y divide-[#F7E6ED] px-5">
                @foreach ($dataIdentitas as $label => $nilai)
                    <div class="flex flex-col gap-0.5 py-3 text-sm sm:flex-row sm:justify-between sm:gap-4">
                        <dt class="font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="font-semibold text-[#542D3D] sm:text-right">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <h2 class="text-base font-bold text-[#542D3D]">
                    {{ $isIbu ? 'Status Stunting' : ($isAdmin ? 'Status Terkini' : 'Status Gizi') }}
                </h2>
            </div>

            <div class="space-y-4 p-5 text-sm">
                @if ($isIbu)
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $warnaStunting($statusStunting) }}">{{ $labelStunting($statusStunting) }}</span>

                        @if ($labelRisiko($risikoTerakhir))
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $warnaRisiko($risikoTerakhir) }}">{{ $labelRisiko($risikoTerakhir) }}</span>
                        @endif
                    </div>

                    <dl class="space-y-2.5 text-slate-700">
                        <div class="flex justify-between gap-3">
                            <dt>Z-score TBU</dt>
                            <dd class="font-semibold text-[#542D3D]">{{ $zScoreTbu !== null ? number_format((float) $zScoreTbu, 2, '.', '') : '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt>Pemeriksaan terakhir</dt>
                            <dd class="font-semibold text-[#542D3D]">{{ $formatTanggal($tanggalTerakhir) }}</dd>
                        </div>
                    </dl>
                @else
                    @if ($isAdmin)
                        @if ($statusGiziLabel)
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusGiziWarna }}">{{ $statusGiziLabel }}</span>
                        @else
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $badge($statusTerakhir) }}">{{ $labelStatus($statusTerakhir) }}</span>
                        @endif
                    @endif

                    <dl class="space-y-2.5 text-slate-700">
                        <div class="flex justify-between gap-3">
                            <dt>Berat badan</dt>
                            <dd class="font-semibold text-[#542D3D]">{{ $satuan($beratTerakhir, 'kg') }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt>Tinggi badan</dt>
                            <dd class="font-semibold text-[#542D3D]">{{ $satuan($tinggiTerakhir, 'cm') }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt>{{ $isAdmin ? 'Pemeriksaan' : 'Pengukuran terakhir' }}</dt>
                            <dd class="font-semibold text-[#542D3D]">{{ $formatTanggal($tanggalTerakhir) }}</dd>
                        </div>

                        @if ($isStaf)
                            <div class="flex justify-between gap-3">
                                <dt>Imunisasi</dt>
                                <dd class="text-right font-semibold text-[#542D3D]">{{ $imunTerakhir ?: 'Belum Diberikan' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt>Pemberian vitamin</dt>
                                <dd class="text-right font-semibold text-[#542D3D]">{{ $vitTerakhir ?: 'Belum Diberikan' }}</dd>
                            </div>
                        @endif
                    </dl>
                @endif

<<<<<<< Updated upstream
                <a href="{{ route($base . '.data-anak.detail-status', $anak) }}"
                   class="inline-flex w-full items-center justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-4 py-2 text-xs font-bold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
=======
                <dl class="grid flex-1 auto-rows-fr grid-cols-2 gap-2 text-slate-600">

                    <div class="flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>Berat badan</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $satuan($beratTerakhir, 'kg') }}
                        </dd>
                    </div>

                    <div class="flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>Tinggi badan</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $satuan($tinggiTerakhir, 'cm') }}
                        </dd>
                    </div>

                    <div class="col-span-2 flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>{{ $isAdmin ? 'Pemeriksaan' : 'Pengukuran terakhir' }}</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $formatTanggal($tanggalTerakhir) }}
                        </dd>
                    </div>

                    <div class="col-span-2 flex min-w-0 flex-col justify-center gap-1 rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3 text-xs">
                        <dt>Alasan</dt>
                        <dd class="break-words text-base font-bold text-[#542D3D]">
                            {{ $alasanStatusAnak($statusStunting) }}
                        </dd>
                    </div>

                </dl>

                <a href="{{ $urlDetailStatus }}"
                   class="mt-auto inline-flex w-full items-center justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-4 py-2 text-xs font-bold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
>>>>>>> Stashed changes
                    Lihat Detail Status
                </a>
            </div>
        </section>
    </div>

    {{-- Data Ibu (khusus admin) --}}
    @if ($isAdmin)
        <section class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0"/></svg></span>
                    <h2 class="text-base font-bold text-[#542D3D]">Data Ibu</h2>
                </div>
            </div>

            <dl class="divide-y divide-[#F7E6ED] px-5">
                @foreach ($dataIbu as $label => $nilai)
                    <div class="flex flex-col gap-0.5 py-3 text-sm sm:flex-row sm:justify-between sm:gap-4">
                        <dt class="font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="font-semibold text-[#542D3D] sm:text-right">{{ $nilai ?: '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- Grafik pertumbuhan --}}
    <section data-grafik-box class="{{ $kartu }}">
        <div class="{{ $kepala }}">
            <h2 class="text-base font-bold text-[#542D3D]">Grafik Pertumbuhan</h2>

<<<<<<< Updated upstream
            <select data-pilihan-grafik aria-label="Pilih indikator grafik" class="{{ $selectClass }}">
=======
            <select
                data-pilihan-grafik
                aria-label="Pilih indikator grafik"
                class="{{ $selectClass }}"
            >
>>>>>>> Stashed changes
                <option value="berat_badan">Berat Badan (kg)</option>
                <option value="tinggi_badan">Tinggi Badan (cm)</option>
            </select>
        </div>

        <div class="p-5">
            @if (! $adaPengukuran)
                <div class="flex min-h-40 flex-col items-center justify-center rounded-xl bg-[#FFF5F8] px-4 text-center">
                    <p class="text-sm font-semibold text-slate-600">Belum ada riwayat pengukuran</p>
                    <p class="mt-1 text-xs text-slate-500">Grafik akan tampil setelah data pengukuran tersimpan.</p>
                </div>
            @else
                @foreach ($dataGrafik as $kolom => $grafik)
                    <div data-grafik="{{ $kolom }}" class="{{ $kolom === 'tinggi_badan' ? 'hidden' : '' }}">
                        @if ($grafik['jumlah'] < 2)
                            <div class="flex min-h-40 flex-col items-center justify-center rounded-xl bg-[#FFF5F8] px-4 text-center">
                                <p class="text-sm font-semibold text-slate-600">Data belum cukup untuk grafik</p>
                                <p class="mt-1 text-xs text-slate-500">Diperlukan minimal 2 hasil pengukuran {{ strtolower($grafik['label']) }}.</p>
                            </div>
                        @else
                            <div class="w-full overflow-x-auto">
                                <svg viewBox="0 0 600 222" class="w-full min-w-[480px]" role="img" aria-label="Grafik {{ strtolower($grafik['label']) }} anak">
                                    @foreach ([40, 82, 126, 170] as $gy)
                                        <line x1="60" y1="{{ $gy }}" x2="580" y2="{{ $gy }}" stroke="#F1D5E0" stroke-dasharray="4 4"/>
                                    @endforeach

                                    @foreach ($grafik['points'] as $i => $p)
                                        @if ($i > 0)
                                            <line x1="{{ $grafik['points'][$i - 1]['x'] }}" y1="{{ $grafik['points'][$i - 1]['y'] }}"
                                                  x2="{{ $p['x'] }}" y2="{{ $p['y'] }}"
                                                  stroke="{{ $grafik['warna'] }}" stroke-width="2.5" stroke-linecap="round"/>
                                        @endif
                                    @endforeach

                                    @foreach ($grafik['points'] as $i => $p)
                                        <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="5" fill="{{ $grafik['warna'] }}" stroke="white" stroke-width="2">
                                            <title>{{ $formatTanggal($p['tanggal']) }} · {{ $p['nilai'] }} {{ $grafik['satuan'] }} · {{ $labelStatus($p['status']) }}</title>
                                        </circle>

                                        @if ($grafik['jumlah'] <= 8)
                                            <text x="{{ $p['x'] }}" y="{{ $p['y'] - 12 }}" font-size="11" font-weight="700" text-anchor="middle" fill="#542D3D">{{ $angka($p['nilai']) }}</text>
                                        @endif

                                        @if ($grafik['jumlah'] <= 8 || $i % 2 === 0)
                                            <text x="{{ $p['x'] }}" y="192" font-size="10" text-anchor="middle" fill="#64748B">
                                                {{ $p['tanggal'] ? \Carbon\Carbon::parse($p['tanggal'])->translatedFormat('M') : '' }}
                                            </text>
                                        @endif
                                    @endforeach

                                    <text x="4" y="20" font-size="11" font-weight="700" fill="#64748B">{{ $grafik['label'] }} ({{ $grafik['satuan'] }})</text>
                                    <text x="54" y="44" font-size="11" text-anchor="end" fill="#64748B">{{ $angka($grafik['maksimum']) }}</text>
                                    <text x="54" y="174" font-size="11" text-anchor="end" fill="#64748B">{{ $angka($grafik['minimum']) }}</text>
                                </svg>
                            </div>

                            <p class="mt-2 text-xs text-slate-500">
                                Grafik menunjukkan perubahan {{ strtolower($grafik['label']) }} berdasarkan hasil pemeriksaan yang tersimpan.
                            </p>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </section>

<<<<<<< Updated upstream
    {{-- Riwayat pemeriksaan (paginasi 10 baris) --}}
    <section id="riwayat-pemeriksaan" data-pager data-per-page="{{ $perHalaman }}" class="{{ $kartu }}">
        <div class="{{ $kepala }}">
            <h2 class="text-base font-bold text-[#542D3D]">{{ $isIbu ? 'Riwayat Pengukuran' : 'Riwayat Pemeriksaan' }}</h2>
=======
    {{-- Riwayat Posyandu Anak --}}
    <section
        id="riwayat-pemeriksaan-{{ $anak->id }}"
        data-riwayat
        data-pager
        data-per-page="{{ $perHalaman }}"
        class="{{ $kartu }}"
    >
        {{-- Header --}}
        <div class="border-b border-[#F1D5E0] bg-white px-5 pb-4 pt-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E]">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 12h3l3-8 4 16 3-8h5"
                                />
                            </svg>
                        </span>

                        <h2 class="text-base font-bold text-[#542D3D]">
                            Riwayat Posyandu Anak
                        </h2>
                    </div>

                    <p class="mt-2 text-sm text-slate-500">
                        Riwayat Pemeriksaan
                        · {{ $anak->nama_anak }}
                        · {{ $usiaBulanAnak }} bulan
                        · Ibu: {{ $ibu?->user?->name ?? '-' }}
                    </p>
                </div>

                @if ($filterPeriode && $daftarPeriode->isNotEmpty())
                    <select
                        data-periode-filter
                        aria-label="Filter periode"
                        class="{{ $selectClass }}"
                    >
                        <option value="">Semua Periode</option>

                        @foreach ($daftarPeriode as $periode)
                            <option value="{{ $periode }}">
                                {{ \Carbon\Carbon::createFromFormat('Y-m-d', $periode . '-01')->translatedFormat('F Y') }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            {{-- Tab Riwayat --}}
            <div class="mt-4 flex flex-wrap items-center gap-2" role="tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected="true"
                    data-riwayat-tab="pengukuran"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabAktif }}"
                >
                    Pengukuran
                </button>

                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    data-riwayat-tab="imunisasi"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabNonaktif }}"
                >
                    Imunisasi
                </button>

                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    data-riwayat-tab="vitamin"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabNonaktif }}"
                >
                    Vitamin
                </button>
            </div>

            {{-- Pilihan Sudah / Belum: hanya tampil di tab Imunisasi dan Vitamin --}}
            <div data-status-bar class="mt-3 hidden flex-wrap items-center justify-start gap-2">
                <button
                    type="button"
                    data-status-riwayat="sudah"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabAktif }}"
                >
                    Sudah
                </button>

                <button
                    type="button"
                    data-status-riwayat="belum"
                    data-kelas-aktif="{{ $tabAktif }}"
                    data-kelas-nonaktif="{{ $tabNonaktif }}"
                    class="{{ $tabNonaktif }}"
                >
                    Belum
                </button>
            </div>
        </div>

        {{-- Panel: Pengukuran --}}
        <div data-riwayat-panel="pengukuran">
            @if ($riwayatTerbaru->isNotEmpty())

                @php
                    $jumlahKolom = 7;
                @endphp

                <div class="overflow-x-auto px-5 pb-4">
                    <table class="w-full min-w-[850px] text-left text-sm">

                        <thead>
                            <tr class="border-b border-gray-200 text-xs font-semibold uppercase text-gray-600">
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3 text-center">BB</th>
                                <th class="px-3 py-3 text-center">TB</th>
                                <th class="px-3 py-3 text-center">Lingkar Kepala</th>
                                <th class="px-3 py-3 text-center">LILA</th>
                                <th class="px-3 py-3 text-center">Status Stunting</th>
                                <th class="px-3 py-3 text-center">Detail</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($riwayatTerbaru as $item)
                                @php
                                    $tglRow = $item->tgl_pemeriksaan
                                        ?? $item->kegiatan?->tanggal;

                                    $lk = $ambil($item, [
                                        'lingkar_kepala',
                                        'lk'
                                    ]);

                                    $lila = $ambil($item, [
                                        'lila',
                                        'lingkar_lengan_atas',
                                        'lingkar_lengan'
                                    ]);

                                    $zRow = $ambil($item, [
                                        'z_score_tbu'
                                    ]);

                                    [$statusLabelRow, $statusWarnaRow] = $statusGizi($item);

                                    $catatanRow = $ambil($item, [
                                        'catatan',
                                        'keterangan',
                                        'catatan_pemeriksaan'
                                    ]);

                                    $detailId = 'detail-pemeriksaan-' . $item->getKey();

                                    $kegiatan = $item->kegiatan;

                                    $namaKegiatan = $kegiatan?->nama_kegiatan
                                        ?? $kegiatan?->nama
                                        ?? $kegiatan?->jenis_kegiatan
                                        ?? 'Posyandu';

                                    // RW kegiatan Posyandu
                                    $rw = $kegiatan?->rw;
                                    $labelRw = $rw?->nomor_rw !== null
                                        ? 'RW ' . $rw->nomor_rw
                                        : '-';

                                    $lokasi = $kegiatan?->lokasi
                                        ?? $kegiatan?->tempat
                                        ?? '-';

                                    // Petugas yang mencatat pemeriksaan
                                    $petugas = collect([
                                        $item->bidan?->user?->name
                                            ? 'Bidan ' . $item->bidan->user->name
                                            : null,

                                        $item->kader?->user?->name
                                            ? 'Kader ' . $item->kader->user->name
                                            : null,
                                    ])->filter()->unique()->values();

                                    $pencatat = $petugas->isNotEmpty()
                                        ? $petugas->implode(' dan ')
                                        : ($item->user?->name ?? $item->petugas?->user?->name ?? '-');
                                @endphp

                                {{-- Baris utama --}}
                                <tr
                                    data-row
                                    data-periode="{{ $tglRow ? \Carbon\Carbon::parse($tglRow)->format('Y-m') : '' }}"
                                    class="border-b border-gray-100 text-slate-700 transition-colors hover:bg-[#FCE7F0]/40"
                                >
                                    <td class="whitespace-nowrap px-3 py-3">
                                        {{ $formatTanggal($tglRow) }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        {{ $item->berat_badan !== null ? $item->berat_badan . ' kg' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        {{ $item->tinggi_badan !== null ? $item->tinggi_badan . ' cm' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        {{ $lk !== null ? $lk . ' cm' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        {{ $lila !== null ? $lila . ' cm' : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusWarnaRow }}">
                                            {{ $statusLabelRow }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        <button
                                            type="button"
                                            data-detail-toggle="{{ $detailId }}"
                                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#E99AB7] px-3 py-1.5 text-xs font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0]"
                                        >
                                            Detail

                                            <svg
                                                class="h-4 w-4 transition-transform {{ $loop->first ? 'rotate-180' : '' }}"
                                                xmlns="http://www.w3.org/2000/svg"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="m19 9-7 7-7-7"
                                                />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>

                                {{-- Baris detail --}}
                                <tr
                                    id="{{ $detailId }}"
                                    data-detail-row
                                    class="{{ $loop->first ? '' : 'hidden' }} bg-[#FFFBFC]"
                                >
                                    <td colspan="{{ $jumlahKolom }}" class="px-3 py-4">
                                        <div class="rounded-xl border border-[#F1D5E0] bg-white p-4">

                                            <h3 class="mb-3 font-bold text-[#542D3D]">
                                                Detail Pemeriksaan
                                            </h3>

                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                                                {{-- Kegiatan dan wilayah --}}
                                                <div class="rounded-lg bg-[#FFF5F8] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Kegiatan
                                                    </p>

                                                    <p class="mt-1 text-sm font-semibold text-[#542D3D]">
                                                        {{ $namaKegiatan }}
                                                    </p>

                                                    <p class="mt-1 text-xs text-slate-600">
                                                        {{ $labelRw }}
                                                    </p>
                                                </div>

                                                {{-- Lokasi --}}
                                                <div class="rounded-lg bg-[#FFF5F8] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Lokasi
                                                    </p>

                                                    <p class="mt-1 text-sm font-semibold text-[#542D3D]">
                                                        {{ $lokasi }}
                                                    </p>
                                                </div>

                                                {{-- Petugas --}}
                                                <div class="rounded-lg bg-[#FFF5F8] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Dicatat oleh
                                                    </p>

                                                    <p class="mt-1 text-sm font-semibold text-[#542D3D]">
                                                        {{ $pencatat }}
                                                    </p>
                                                </div>

                                            </div>

                                            @if ($catatanRow)
                                                <div class="mt-3 rounded-lg border border-[#F1D5E0] p-3">
                                                    <p class="text-xs font-medium text-gray-500">
                                                        Catatan Pemeriksaan
                                                    </p>

                                                    <p class="mt-1 text-sm text-gray-700">
                                                        {{ $catatanRow }}
                                                    </p>
                                                </div>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            {{-- Data tidak ditemukan saat filter digunakan --}}
                            <tr data-pager-empty class="hidden">
                                <td
                                    colspan="{{ $jumlahKolom }}"
                                    class="px-3 py-6 text-center text-sm text-gray-500"
                                >
                                    Data tidak ditemukan.
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3">

                    <p
                        data-pager-info
                        class="text-xs text-gray-500"
                    ></p>

                    <div
                        data-pager-nav
                        class="flex flex-wrap items-center gap-2"
                    ></div>

                </div>

            @else

                <div class="px-5 py-8 text-center">
                    <p class="text-sm text-gray-500">
                        Belum ada riwayat pemeriksaan anak.
                    </p>
                </div>
>>>>>>> Stashed changes

            @if ($filterPeriode && $daftarPeriode->isNotEmpty())
                <select data-periode-filter aria-label="Filter periode" class="{{ $selectClass }}">
                    <option value="">Semua Periode</option>
                    @foreach ($daftarPeriode as $periode)
                        <option value="{{ $periode }}">{{ \Carbon\Carbon::createFromFormat('Y-m-d', $periode.'-01')->translatedFormat('F Y') }}</option>
                    @endforeach
                </select>
            @endif
        </div>

        @if ($riwayatTerbaru->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-[#FFF5F8] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-4 py-3 text-center">BB</th>
                            <th class="px-4 py-3 text-center">TB</th>
                            @if ($isIbu)
                                <th class="px-4 py-3 text-center">Z-score</th>
                            @else
                                <th class="px-4 py-3 text-center">Lingkar Kepala</th>
                                @if ($isStaf)
                                    <th class="px-4 py-3 text-center">LILA</th>
                                @endif
                            @endif
                            <th class="px-4 py-3 text-center">Status</th>
                            @unless ($isIbu)
                                <th class="px-4 py-3">Imunisasi / Vitamin</th>
                            @endunless
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @foreach ($riwayatTerbaru as $item)
                            @php
                                $tglRow = $item->kegiatan?->tanggal;
                                $lk     = $ambil($item, ['lingkar_kepala', 'lk']);
                                $lila   = $ambil($item, ['lila', 'lingkar_lengan_atas', 'lingkar_lengan']);
                                $zRow   = $ambil($item, ['z_score_tbu']);

                                [$statusLabelRow, $statusWarnaRow] = $statusGizi($item);

                                $imunVitRow = '-';

                                if (! $isIbu) {
                                    [$imunRow, $vitRow] = $ringkasImunVit($item);
                                    $imunVitRow = collect([$imunRow, $vitRow])->filter()->implode(' / ') ?: '-';
                                }
                            @endphp

                            <tr data-row
                                data-periode="{{ $tglRow ? \Carbon\Carbon::parse($tglRow)->format('Y-m') : '' }}"
                                class="text-slate-700 transition-colors hover:bg-[#FCE7F0]/40">
                                <td class="whitespace-nowrap px-5 py-3">{{ $formatTanggal($tglRow) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">{{ $satuan($item->berat_badan, 'kg') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">{{ $satuan($item->tinggi_badan, 'cm') }}</td>

                                @if ($isIbu)
                                    <td class="whitespace-nowrap px-4 py-3 text-center">{{ $zRow !== null ? number_format((float) $zRow, 2, '.', '') : '-' }}</td>
                                @else
                                    <td class="whitespace-nowrap px-4 py-3 text-center">{{ $satuan($lk, 'cm') }}</td>
                                    @if ($isStaf)
                                        <td class="whitespace-nowrap px-4 py-3 text-center">{{ $satuan($lila, 'cm') }}</td>
                                    @endif
                                @endif

                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    @if ($isIbu)
                                        @if ($item->status_stunting)
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $warnaStunting($item->status_stunting) }}">{{ $labelStunting($item->status_stunting) }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    @else
                                        @if ($statusLabelRow)
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusWarnaRow }}">{{ $statusLabelRow }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    @endif
                                </td>

                                @unless ($isIbu)
                                    <td class="px-4 py-3">{{ $imunVitRow }}</td>
                                @endunless
                            </tr>
                        @endforeach

                        <tr data-pager-empty class="hidden">
                            <td colspan="{{ $jumlahKolom }}" class="px-5 py-10 text-center text-sm font-medium text-slate-600">Data tidak ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col items-center justify-between gap-3 border-t border-[#F1D5E0] bg-white px-4 py-3 sm:flex-row">
                <p data-pager-info class="text-xs font-medium text-slate-600"></p>
                <div data-pager-nav class="inline-flex items-center gap-1"></div>
            </div>
        @else
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-slate-600">Tidak ada riwayat pemeriksaan anak.</p>
                <p class="mt-1 text-xs text-slate-500">Data akan ditampilkan setelah pemeriksaan tersimpan.</p>
            </div>
        @endif
    </section>

</div>

@once
    @push('scripts')
        <script>
            // Pilihan grafik: hanya memengaruhi kartu grafik milik anak yang bersangkutan
            document.addEventListener('change', function (e) {
                const sel = e.target.closest('[data-pilihan-grafik]');
                if (!sel) return;

                const box = sel.closest('[data-grafik-box]');
                box.querySelectorAll('[data-grafik]').forEach(function (g) {
                    g.classList.toggle('hidden', g.dataset.grafik !== sel.value);
                });
            });

            // Paginasi riwayat (sisi tampilan saja, data tetap dari backend).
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
                    if (label) el.setAttribute('aria-label', label);
                    if (aksi) { el.type = 'button'; el.addEventListener('click', aksi); }
                    else if (kelas === BTN_OFF) { el.setAttribute('aria-disabled', 'true'); }
                    return el;
                }

                function mulai(box) {
                    var per    = parseInt(box.dataset.perPage || '10', 10);
                    var rows   = [].slice.call(box.querySelectorAll('[data-row]'));
                    var info   = box.querySelector('[data-pager-info]');
                    var nav    = box.querySelector('[data-pager-nav]');
                    var kosong = box.querySelector('[data-pager-empty]');
                    var pilih  = box.querySelector('[data-periode-filter]');
                    var state  = { page: 1, filter: '' };

                    function gambar() {
                        var daftar = rows.filter(function (r) { return state.filter === '' || r.dataset.periode === state.filter; });
                        var total = daftar.length;
                        var halaman = Math.max(1, Math.ceil(total / per));
                        if (state.page > halaman) state.page = halaman;

                        var awal = (state.page - 1) * per;
                        var akhir = Math.min(awal + per, total);

                        rows.forEach(function (r) { r.classList.add('hidden'); });
                        daftar.slice(awal, akhir).forEach(function (r) { r.classList.remove('hidden'); });

                        if (kosong) kosong.classList.toggle('hidden', total > 0);
                        if (info) info.textContent = total ? 'Menampilkan ' + (awal + 1) + '–' + akhir + ' dari ' + total + ' data' : 'Tidak ada data';
                        if (!nav) return;

                        nav.innerHTML = '';
                        if (halaman <= 1) return;

                        var ke = function (p) { return function () { state.page = p; gambar(); }; };

                        nav.appendChild(state.page === 1
                            ? tombol('‹', BTN_OFF)
                            : tombol('‹', BTN + ' text-lg text-[#C9517E]', ke(state.page - 1), 'Halaman sebelumnya'));

                        var dari = Math.max(state.page - 1, 1);
                        var sampai = Math.min(state.page + 1, halaman);

                        if (dari > 1) {
                            nav.appendChild(tombol('1', BTN, ke(1)));
                            if (dari > 2) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                        }
                        for (var i = dari; i <= sampai; i++) {
                            nav.appendChild(i === state.page ? tombol(String(i), BTN_ON) : tombol(String(i), BTN, ke(i)));
                        }
                        if (sampai < halaman) {
                            if (sampai < halaman - 1) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                            nav.appendChild(tombol(String(halaman), BTN, ke(halaman)));
                        }

                        nav.appendChild(state.page === halaman
                            ? tombol('›', BTN_OFF)
                            : tombol('›', BTN + ' text-lg text-[#C9517E]', ke(state.page + 1), 'Halaman berikutnya'));
                    }

                    if (pilih) {
                        pilih.addEventListener('change', function () { state.filter = pilih.value; state.page = 1; gambar(); });
                    }
                    gambar();
                }

                document.addEventListener('DOMContentLoaded', function () {
                    document.querySelectorAll('[data-pager]').forEach(mulai);
                });
            })();
        </script>
    @endpush
@endonce