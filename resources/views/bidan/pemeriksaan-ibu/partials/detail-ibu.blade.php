
@php
    $riwayatPemeriksaanIbu = $riwayatPemeriksaanIbu ?? collect();
    $filterPeriode = $filterPeriode ?? false;
    $base = $base ?? 'bidan';

    // Konteks asal halaman.
    $dariDataIbu = $dariDataIbu ?? (request('dari') === 'data-ibu');

    $formatTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '-';
    $angka = fn ($v) => ($v === null || $v === '') ? '-' : number_format((float) $v, 1, ',', '.');

    // Mengambil nilai kolom secara aman.
    $ambil = function ($model, array $kolom) {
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

    $warnaStatus = fn ($s) => $s === 'normal' ? '#16a34a' : '#dc2626';
    $labelStatus = fn ($s) => $s === 'normal' ? 'Normal' : 'Perlu Perhatian';

    // Menghitung usia kehamilan berdasarkan tanggal masing-masing pemeriksaan.
    $formatUsiaKehamilan = function ($tanggal) use ($ibu) {
        if (
            $ibu->usia_kehamilan === null ||
            !$ibu->tanggal_pemeriksaan_awal ||
            !$tanggal
        ) {
            return '-';
        }

        $awal = \Carbon\Carbon::parse($ibu->tanggal_pemeriksaan_awal)->startOfDay();
        $acuan = \Carbon\Carbon::parse($tanggal)->startOfDay();

        if ($acuan->lt($awal)) {
            return '-';
        }

        $selisihHari = (int) $awal->diffInDays($acuan);
        $totalHari = ((int) $ibu->usia_kehamilan * 7) + $selisihHari;

        $minggu = intdiv($totalHari, 7);
        $hari = $totalHari % 7;

        return $minggu . ' minggu ' . $hari . ' hari';
    };

    // Identitas sesuai wireframe.
    $wk   = $ibu->wilayahKerja;
    $desa = $relasi($wk, 'kelurahanDesa');
    $rw   = $relasi($wk, 'rw');
    $rt   = $relasi($wk, 'rt');

    $bersihDesa = fn ($n) => preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim((string) $n));

    $labelDesa = $desa?->nama_kelurahan_desa
        ? (strtolower((string) $desa->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ') . $bersihDesa($desa->nama_kelurahan_desa)
        : null;

    $rtRw = collect([
        $rt?->nomor_rt ? 'RT ' . $rt->nomor_rt : null,
        $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : null,
    ])->filter()->implode('/');

    $dataIbu = [
        'Nama Ibu'       => $ibu->user?->name,
        'NIK'            => $ibu->nik,
        'Alamat'         => collect([$ibu->alamat_lengkap ?? null, $rtRw])->filter()->implode(', '),
        'Kelurahan/Desa' => $labelDesa,
        'Posyandu'       => $rw?->nomor_rw
            ? trim('Posyandu RW ' . $rw->nomor_rw . ($labelDesa ? ', ' . $labelDesa : ''))
            : null,
    ];

    // Tingkat risiko dan penyebab dari pemeriksaan terakhir.
    $risikoTerakhir = data_get($pemeriksaanTerakhir ?? null, 'tingkat_risiko');

    $penyebabRisiko = collect(explode(';', (string) data_get($pemeriksaanTerakhir ?? null, 'faktor_risiko', '')))
        ->map(fn ($f) => trim($f))
        ->filter()
        ->implode(', ');

    $alasanRisikoTerakhir = match (strtolower((string) $risikoTerakhir)) {
        'tinggi' => 'Indikasi preeklamsia',
        'sedang' => 'Tekanan darah meningkat',
        'rendah' => '-',
        default => '-',
    };

    $warnaRisikoTerakhir = match (strtolower((string) $risikoTerakhir)) {
        'tinggi' => 'bg-red-100 text-red-700',
        'sedang' => 'bg-amber-100 text-amber-700',
        'rendah' => 'bg-green-100 text-green-700',
        default  => 'bg-slate-100 text-slate-600',
    };

    // Riwayat pemeriksaan terbaru di atas.
    $riwayat = collect($riwayatPemeriksaanIbu)->map(function ($p) use ($ambil, $formatUsiaKehamilan) {
        $sistol  = $ambil($p, ['tekanan_sistolik']);
        $diastol = $ambil($p, ['tekanan_diastolik']);

        $tekananDarah = ($sistol !== null && $diastol !== null)
            ? $sistol . '/' . $diastol
            : null;

        $statusPemeriksaan = strtolower(trim((string) $ambil($p, [
            'status_kesehatan',
            'status',
            'status_pemeriksaan',
        ])));

        $tingkatRisiko = $ambil($p, [
            'tingkat_risiko',
            'status_risiko',
            'risiko_kehamilan',
        ]);

        if (in_array($statusPemeriksaan, ['normal', 'perlu_perhatian'], true)) {
            $statusGrafik = $statusPemeriksaan;
        } else {
            $risikoNormal = ['normal', 'rendah', 'risiko rendah'];

            $statusGrafik = $tingkatRisiko !== null
                ? (in_array(strtolower(trim((string) $tingkatRisiko)), $risikoNormal, true)
                    ? 'normal'
                    : 'perlu_perhatian')
                : null;
        }

        return [
            'tanggal'            => $p->tgl_pemeriksaan,
            'usia'               => $ambil($p, ['usia_kehamilan']),
            'usia_tampilan'      => $formatUsiaKehamilan($p->tgl_pemeriksaan),
            'bb'                 => $ambil($p, ['berat_badan']),
            'tinggi_badan'       => $ambil($p, ['tinggi_badan']),
            'lila'               => $ambil($p, ['lila']),
            'tekanan_darah'      => $tekananDarah,
            'proteinuria'        => $ambil($p, ['proteinuria']),
            'hb'                 => $ambil($p, ['hb']),
            'gejala_berat'       => $ambil($p, ['gejala_berat']),
            'keluhan'            => $ambil($p, ['keluhan']),
            'kondisi_kehamilan'  => $ambil($p, ['kondisi_kehamilan']),
            'skor_risiko'        => $ambil($p, ['skor_risiko']),
            'risiko'             => $tingkatRisiko,
            'faktor_risiko'      => $ambil($p, ['faktor_risiko']),
            'status_kesehatan'   => $ambil($p, ['status_kesehatan']),
            'status'             => $statusGrafik,
        ];
    })->sortByDesc('tanggal')->values();

    $perHalaman = 10;

    $daftarPeriode = $riwayat
        ->map(fn ($r) => $r['tanggal'] ? \Carbon\Carbon::parse($r['tanggal'])->format('Y-m') : null)
        ->filter()
        ->unique()
        ->values();

    $tampilGrafik = true;

    $dataGrafik = $riwayat
        ->filter(fn ($r) => in_array($r['status'], ['normal', 'perlu_perhatian'], true))
        ->when(
            $riwayat->contains(fn ($r) => $r['bb'] !== null),
            fn ($c) => $c->filter(fn ($r) => $r['bb'] !== null)
        )
        ->sortBy('tanggal')
        ->values()
        ->take(-12)
        ->values();

    $adaBB = $dataGrafik->isNotEmpty()
        && $dataGrafik->contains(fn ($r) => $r['bb'] !== null);

    $jumlahGrafik = $dataGrafik->count();

    $xKiri = $adaBB ? 70 : 130;
    $xKanan = 570;
    $yAtas = 40;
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
            ? $xKiri + ($i * (($xKanan - $xKiri) / ($jumlahGrafik - 1)))
            : ($xKiri + $xKanan) / 2;

        if ($adaBB && $r['bb'] !== null) {
            $y = $bbMax === $bbMin
                ? ($yAtas + $yBawah) / 2
                : $yBawah - ((((float) $r['bb'] - $bbMin) / ($bbMax - $bbMin)) * ($yBawah - $yAtas));
        } else {
            $y = $r['status'] === 'normal' ? 150 : 60;
        }

        $titik[] = [
            'x'       => round($x, 1),
            'y'       => round($y, 1),
            'bb'      => $r['bb'],
            'usia'    => $r['usia'],
            'tanggal' => $r['tanggal'],
            'status'  => $r['status'],
        ];
    }

    // Grafik tetap menggunakan angka minggu agar sumbu X tetap numerik.
    $titikIbu = $dataGrafik
        ->filter(fn ($r) => $r['bb'] !== null && is_numeric($r['usia']) && is_numeric($r['bb']))
        ->map(fn ($r) => [
            'x'       => (float) $r['usia'],
            'y'       => (float) $r['bb'],
            'warna'   => $warnaStatus($r['status']),
            'tooltip' => $formatTanggal($r['tanggal']) . ' · ' . $r['usia_tampilan']
                . ' · ' . number_format((float) $r['bb'], 1, ',', '.') . ' kg · ' . $labelStatus($r['status']),
        ])
        ->sortBy('x')
        ->values();

    $grafikBaru = $titikIbu->isNotEmpty();

    if ($grafikBaru) {
        $xMinIbu  = (int) min(4, floor($titikIbu->min('x') / 4) * 4);
        $xMaxIbu  = (int) max(40, ceil($titikIbu->max('x') / 4) * 4);
        $xTicksIbu = range(max($xMinIbu, 0), $xMaxIbu, 4);

        $awalIbu  = $titikIbu->first();
        $akhirIbu = $titikIbu->last();
        $selisihBB = $akhirIbu['y'] - $awalIbu['y'];
    }

    // Gaya komponen.
    $kartu = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';

    $kepala = 'flex flex-wrap items-center justify-between gap-3 border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-3.5';

    $ikon = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#C9517E] shadow-sm';
@endphp


<div class="space-y-6">

    {{-- Identitas dan Status Kehamilan --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Identitas --}}
        <div class="{{ $kartu }} lg:col-span-2">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0"/>
                        </svg>
                    </span>
                    <h2 class="text-base font-bold text-[#542D3D]">Identitas</h2>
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
        </div>

        {{-- Status Kehamilan --}}
        <div class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11Z"/>
                        </svg>
                    </span>
                    <h2 class="text-base font-bold text-[#542D3D]">Status Kehamilan</h2>
                </div>
            </div>

            <div class="space-y-4 p-5 text-sm">
                @if ($ibu->sedangHamil())
                    <div class="space-y-2.5 text-slate-700">
                        <p class="flex justify-between gap-3">
                            <span>Usia kehamilan</span>
                            <span class="font-semibold text-[#542D3D]">
                                {{ $ibu->usia_kehamilan_sekarang !== null ? $ibu->usia_kehamilan_sekarang . ' minggu' : '0 minggu' }}
                            </span>
                        </p>

                        <p class="flex justify-between gap-3">
                            <span>HPL</span>
                            <span class="font-semibold text-[#542D3D]">{{ $formatTanggal($ibu->hpl) }}</span>
                        </p>

                        @if ($risikoTerakhir)
                            <p class="flex items-center justify-between gap-3">
                                <span>Tingkat risiko</span>
                                <span class="inline-flex rounded-full px-3 py-0.5 text-xs font-bold {{ $warnaRisikoTerakhir }}">
                                    {{ ucfirst($risikoTerakhir) }}
                                </span>
                            </p>

                            <p class="flex justify-between gap-3">
                                <span>Alasan</span>
                                <span class="text-right font-semibold text-[#542D3D]">
                                    {{ $alasanRisikoTerakhir }}
                                </span>
                            </p>
                        @endif
                    </div>

                    {{-- Tombol di bawah isi kartu: ukuran, warna, dan posisi sama dengan "Lihat Detail Status" pada Data Anak --}}
                    @if ($base === 'bidan')
                        <a href="{{ route('bidan.pemeriksaan-ibu.status', $ibu->id) }}{{ $dariDataIbu ? '?dari=data-ibu' : '' }}"
                           class="inline-flex w-full items-center justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-4 py-2 text-xs font-bold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
                            Lihat Detail Status
                        </a>
                    @endif
                @else
                    <p class="text-sm text-slate-600">
                        Ibu saat ini sudah melahirkan.
                    </p>
                @endif
            </div>
        </div>

    </div>


    {{-- Data Anak: ditampilkan jika ibu sudah memiliki anak --}}
    @php
        $daftarAnak = $ibu->anak ?? collect();
    @endphp

    @if ($daftarAnak->isNotEmpty())
        <div class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div class="flex items-center gap-3">
                    <span class="{{ $ikon }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0"/>
                        </svg>
                    </span>
                    <h2 class="text-base font-bold text-[#542D3D]">
                        Data Anak
                    </h2>
                </div>

                <span class="rounded-full bg-[#FCE7F0] px-3 py-1 text-xs font-bold text-[#C9517E]">
                    {{ $daftarAnak->count() }} Anak
                </span>
            </div>

            <div class="overflow-x-auto">
              
<table class="w-full min-w-[1800px] text-left text-sm">
    <thead class="bg-[#FFF5F8] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
        <tr>
            <th class="px-5 py-3">Tanggal</th>
            <th class="px-5 py-3">Usia Kehamilan</th>
            <th class="px-5 py-3 text-center">Berat Badan</th>
            <th class="px-5 py-3 text-center">Tinggi Badan</th>
            <th class="px-5 py-3 text-center">LILA</th>
            <th class="px-5 py-3 text-center">Hb</th>
            <th class="px-5 py-3 text-center">Tekanan Darah</th>
            <th class="px-5 py-3 text-center">Proteinuria</th>
            <th class="px-5 py-3">Gejala Berat</th>
            <th class="px-5 py-3">Keluhan</th>
            <th class="px-5 py-3">Kondisi Kehamilan</th>
            <th class="px-5 py-3 text-center">Skor Risiko</th>
            <th class="px-5 py-3 text-center">Tingkat Risiko</th>
            <th class="px-5 py-3">Faktor Risiko</th>
            <th class="px-5 py-3 text-center">Status Kesehatan</th>
        </tr>
    </thead>

    <tbody class="divide-y divide-[#F7E6ED]">
        @foreach ($riwayat as $r)
            @php
                $risiko = $r['risiko'];
                $risikoLower = strtolower(trim((string) $risiko));

                $statusKesehatan = $r['status_kesehatan'];
            @endphp

            <tr data-row
                data-periode="{{ $r['tanggal'] ? \Carbon\Carbon::parse($r['tanggal'])->format('Y-m') : '' }}"
                class="text-slate-700 transition-colors hover:bg-[#FCE7F0]/40">

                <td class="whitespace-nowrap px-5 py-3">
                    {{ $formatTanggal($r['tanggal']) }}
                </td>

                <td class="whitespace-nowrap px-5 py-3">
                    {{ $r['usia_tampilan'] ?? '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['bb'] !== null ? $angka($r['bb']) . ' kg' : '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['tinggi_badan'] !== null ? $angka($r['tinggi_badan']) . ' cm' : '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['lila'] !== null ? $angka($r['lila']) . ' cm' : '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['hb'] !== null && $r['hb'] !== '' ? $r['hb'] : '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['tekanan_darah'] ?: '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['proteinuria'] ?: '-' }}
                </td>

                <td class="px-5 py-3">
                    {{ $r['gejala_berat'] ?: '-' }}
                </td>

                <td class="px-5 py-3">
                    {{ $r['keluhan'] ?: '-' }}
                </td>

                <td class="px-5 py-3">
                    {{ $r['kondisi_kehamilan'] ?: '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    {{ $r['skor_risiko'] ?? '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    @if ($risiko !== null && $risiko !== '')
                        @if (in_array($risikoLower, ['normal', 'rendah', 'risiko rendah'], true))
                            <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">{{ $risiko }}</span>
                        @elseif (in_array($risikoLower, ['sedang', 'risiko sedang'], true))
                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">{{ $risiko }}</span>
                        @elseif (in_array($risikoLower, ['tinggi', 'risiko tinggi'], true))
                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">{{ $risiko }}</span>
                        @else
                            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $risiko }}</span>
                        @endif
                    @else
                        -
                    @endif
                </td>

                <td class="px-5 py-3">
                    {{ $r['faktor_risiko'] ?: '-' }}
                </td>

                <td class="whitespace-nowrap px-5 py-3 text-center">
                    @if ($statusKesehatan === 'NORMAL')
                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">
                            Rendah
                        </span>
                    @elseif ($statusKesehatan === 'PERLU_PERHATIAN')
                        <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                            Perlu Perhatian
                        </span>
                    @else
                        {{ $statusKesehatan ?: '-' }}
                    @endif
                </td>
            </tr>
        @endforeach

        <tr data-pager-empty class="hidden">
            <td colspan="15" class="px-5 py-10 text-center text-sm font-medium text-slate-600">
                Data tidak ditemukan.
            </td>
        </tr>
    </tbody>
</table>

            </div>
        </div>
    @endif

    {{-- Grafik Perkembangan Kehamilan --}}
    @if ($tampilGrafik)
        <div class="{{ $kartu }}">
            <div class="{{ $kepala }}">
                <div>
                    <h2 class="text-base font-bold text-[#542D3D]">
                        Grafik Perkembangan Kehamilan - Berat Badan (kg)
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-600">
                        Hijau berarti normal, merah berarti perlu perhatian.
                    </p>
                </div>
            </div>

            <div class="p-5">
                @if ($jumlahGrafik > 0)
                    @if ($grafikBaru)
                        {{-- Angka utama --}}
                        <div class="mb-4 flex flex-wrap items-end gap-x-3 gap-y-1">
                            <p class="text-3xl font-extrabold leading-none text-[#542D3D] sm:text-4xl">
                                {{ number_format($akhirIbu['y'], 1, ',', '.') }} kg
                            </p>
                            <p class="pb-0.5 text-sm font-medium text-slate-600">
                                berat badan terakhir · usia kehamilan {{ (int) $akhirIbu['x'] }} minggu
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                            <div class="rounded-xl border border-[#F1D5E0] bg-[#FFFBFC] p-3 sm:p-4 lg:col-span-2">
                                <h3 class="mb-2 text-sm font-bold text-[#542D3D] sm:text-base">Perubahan Berat Badan Ibu</h3>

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
                                <h3 class="text-sm font-bold text-[#542D3D] sm:text-base">Keterangan</h3>

                                <p class="mt-3 text-sm leading-relaxed text-slate-700">
                                    @if ($titikIbu->count() > 1)
                                        Sejak minggu ke-{{ (int) $awalIbu['x'] }} sampai minggu ke-{{ (int) $akhirIbu['x'] }},
                                        berat badan ibu
                                        {{ abs($selisihBB) < 0.05 ? 'tetap' : ($selisihBB > 0 ? 'naik' : 'turun') }}
                                        @if (abs($selisihBB) >= 0.05)
                                            <strong class="text-[#542D3D]">{{ number_format(abs($selisihBB), 1, ',', '.') }} kg</strong>.
                                        @else
                                            .
                                        @endif
                                    @else
                                        Baru ada satu hasil penimbangan. Grafik akan membentuk garis setelah ada pemeriksaan berikutnya.
                                    @endif
                                </p>

                                <ul class="mt-3 space-y-1.5 text-sm text-slate-700">
                                    <li>Garis naik berarti berat badan bertambah.</li>
                                    <li><span class="font-bold text-green-700">Titik hijau</span>: pemeriksaan normal.</li>
                                    <li><span class="font-bold text-red-700">Titik merah</span>: perlu perhatian.</li>
                                </ul>

                                <p class="mt-3 text-xs leading-relaxed text-slate-500">
                                    Kenaikan berat badan yang ideal berbeda untuk setiap ibu. Tanyakan pada bidan untuk penilaian yang sesuai.
                                </p>
                            </aside>
                        </div>
                    @else
                    <div class="w-full overflow-x-auto">
                        <svg viewBox="0 0 600 222" class="w-full min-w-[480px]" role="img" aria-label="Grafik perkembangan kehamilan">

                            {{-- Sumbu Y (tegak) dan sumbu X (mendatar) --}}
                            <line x1="{{ $xKiri - 10 }}" y1="34" x2="{{ $xKiri - 10 }}" y2="178" stroke="#94A3B8" stroke-width="1.5"/>
                            <line x1="{{ $xKiri - 10 }}" y1="178" x2="{{ $xKanan + 10 }}" y2="178" stroke="#94A3B8" stroke-width="1.5"/>

                            @if ($adaBB)
                                @foreach ([40, 82, 126, 170] as $gy)
                                    <line x1="{{ $xKiri - 10 }}" y1="{{ $gy }}" x2="{{ $xKanan + 10 }}" y2="{{ $gy }}" stroke="#F1D5E0" stroke-dasharray="4 4"/>

                                    {{-- Angka pada sumbu Y --}}
                                    @if ($bbMax !== $bbMin)
                                        <text x="{{ $xKiri - 16 }}" y="{{ $gy + 4 }}" font-size="11" text-anchor="end" fill="#64748B">{{ number_format($bbMin + (($yBawah - $gy) / ($yBawah - $yAtas)) * ($bbMax - $bbMin), 1) }}</text>
                                    @endif
                                @endforeach

                                @if ($bbMax === $bbMin)
                                    <text x="{{ $xKiri - 16 }}" y="109" font-size="11" text-anchor="end" fill="#64748B">{{ number_format($bbMax, 1) }}</text>
                                @endif

                                {{-- Judul sumbu Y --}}
                                <text transform="rotate(-90 12 105)" x="12" y="105" font-size="11" font-weight="700" text-anchor="middle" fill="#542D3D">Berat badan (kg)</text>
                            @else
                                <line x1="{{ $xKiri - 10 }}" y1="60" x2="{{ $xKanan + 10 }}" y2="60" stroke="#FECACA" stroke-dasharray="4 4"/>
                                <line x1="{{ $xKiri - 10 }}" y1="150" x2="{{ $xKanan + 10 }}" y2="150" stroke="#BBF7D0" stroke-dasharray="4 4"/>
                                <text x="{{ $xKiri - 16 }}" y="64" font-size="11" font-weight="700" text-anchor="end" fill="#dc2626">Perlu Perhatian</text>
                                <text x="{{ $xKiri - 16 }}" y="154" font-size="11" font-weight="700" text-anchor="end" fill="#16a34a">Normal</text>

                                {{-- Judul sumbu Y --}}
                                <text transform="rotate(-90 12 105)" x="12" y="105" font-size="11" font-weight="700" text-anchor="middle" fill="#542D3D">Status pemeriksaan</text>
                            @endif

                            {{-- Tanda pada sumbu X untuk tiap pemeriksaan --}}
                            @foreach ($titik as $p)
                                <line x1="{{ $p['x'] }}" y1="178" x2="{{ $p['x'] }}" y2="183" stroke="#94A3B8" stroke-width="1.5"/>
                            @endforeach

                            @foreach ($titik as $i => $p)
                                @if ($i > 0)
                                    <line x1="{{ $titik[$i - 1]['x'] }}" y1="{{ $titik[$i - 1]['y'] }}"
                                          x2="{{ $p['x'] }}" y2="{{ $p['y'] }}"
                                          stroke="{{ $warnaStatus($p['status']) }}" stroke-width="3" stroke-linecap="round"/>
                                @endif
                            @endforeach

                            @foreach ($titik as $i => $p)
                                <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="6"
                                        fill="{{ $warnaStatus($p['status']) }}" stroke="white" stroke-width="2">
                                    <title>{{ $formatTanggal($p['tanggal']) }}{{ $p['bb'] !== null ? ' · ' . $p['bb'] . ' kg' : '' }} · {{ $labelStatus($p['status']) }}</title>
                                </circle>

                                @if ($adaBB && $jumlahGrafik <= 8)
                                    <text x="{{ $p['x'] }}" y="{{ $p['y'] - 12 }}" font-size="11" font-weight="700"
                                          text-anchor="middle" fill="#542D3D">{{ $p['bb'] }}</text>
                                @endif

                                @if ($jumlahGrafik <= 8 || $i % 2 === 0)
                                    <text x="{{ $p['x'] }}" y="192" font-size="10" text-anchor="middle" fill="#64748B">
                                        {{ $p['usia'] !== null ? $p['usia'] . ' mgg' : ($p['tanggal'] ? \Carbon\Carbon::parse($p['tanggal'])->format('d/m') : '') }}
                                    </text>
                                @endif
                            @endforeach

                            <text x="{{ ($xKiri + $xKanan) / 2 }}" y="214" font-size="11" text-anchor="middle" fill="#64748B">
                                Usia kehamilan saat diperiksa (minggu)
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
                            Cara membaca: garis tegak (kiri) menunjukkan berat badan ibu dalam kg, garis mendatar (bawah) menunjukkan usia kehamilan saat diperiksa dalam minggu. Titik yang naik berarti berat badan bertambah.
                        @else
                            Cara membaca: garis tegak (kiri) menunjukkan status pemeriksaan, garis mendatar (bawah) menunjukkan usia kehamilan saat diperiksa dalam minggu.
                        @endif
                    </p>
                    @endif
                @else
                    <div class="flex min-h-48 flex-col items-center justify-center rounded-xl bg-[#FFF5F8]">
                        <p class="text-sm font-semibold text-slate-600">Belum ada data pemeriksaan untuk grafik.</p>
                        <p class="mt-1 text-sm text-slate-500">
                            Grafik akan tampil jika data pemeriksaan memiliki status yang dapat dipetakan.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Riwayat Pemeriksaan (paginasi 10 baris) --}}

{{-- Riwayat Pemeriksaan --}}
<div data-pager data-per-page="{{ $perHalaman }}" class="{{ $kartu }}">
    <div class="flex flex-wrap items-center justify-between gap-3 p-5">
        <h3 class="font-bold text-[#542D3D]">Riwayat Pemeriksaan</h3>
    </div>

    @if ($riwayat->isNotEmpty())
        <div class="overflow-x-auto px-5 pb-4">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-semibold uppercase text-gray-600">
                        <th class="px-3 py-3">Tanggal</th>
                        <th class="px-3 py-3">Usia Kehamilan</th>
                        <th class="px-3 py-3">BB</th>
                        <th class="px-3 py-3">TB</th>
                        <th class="px-3 py-3">LILA</th>
                        <th class="px-3 py-3">Status Perhatian</th>
                        <th class="px-3 py-3"></th>
                    </tr>
                </thead>

                @foreach ($riwayat as $r)
                    @php
                        $idDetail = 'detail-pemeriksaan-ibu-' . $loop->index;
                        $tanggalPeriode = $r['tanggal']
                            ? \Carbon\Carbon::parse($r['tanggal'])->format('Y-m')
                            : '';
                    @endphp

                    <tbody data-row data-periode="{{ $tanggalPeriode }}">
                        {{-- Baris utama --}}
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3 whitespace-nowrap">
                                {{ $formatTanggal($r['tanggal']) }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                {{ $r['usia_tampilan'] ?? '-' }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                {{ $r['bb'] !== null ? $r['bb'] . ' kg' : '-' }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                {{ $r['tinggi_badan'] !== null ? $r['tinggi_badan'] . ' cm' : '-' }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                {{ $r['lila'] !== null ? $r['lila'] . ' cm' : '-' }}
                            </td>
                            <td class="px-3 py-3">
                                @php
                                    $warnaStatus = match (strtolower($r['risiko'] ?? '')) {
                                        'rendah' => 'bg-green-100 text-green-700',
                                        'sedang' => 'bg-yellow-100 text-yellow-700',
                                        'tinggi' => 'bg-red-100 text-red-700',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp

                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warnaStatus }}">
                                    {{ ucfirst($r['risiko'] ?? '-') }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <button
                                    type="button"
                                    onclick="document.getElementById('{{ $idDetail }}').classList.toggle('hidden'); this.querySelector('svg').classList.toggle('rotate-180')"
                                    class="rounded p-1 text-gray-600 hover:bg-gray-100"
                                    aria-label="Lihat detail pemeriksaan"
                                >
                                    <svg class="h-4 w-4 transition-transform" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="m19 9-7 7-7-7" />
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        {{-- Detail pemeriksaan --}}
                        <tr id="{{ $idDetail }}" class="hidden bg-gray-50">
                            <td colspan="7" class="px-4 py-4">
                                <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">

                                    <div>
                                        <p class="text-xs text-gray-500">Hb (g/dL)</p>
                                        <p class="font-medium text-gray-800">{{ $r['hb'] ?? '-' }}</p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Tekanan Darah - Sistolik (mmHg)</p>
                                        <p class="font-medium text-gray-800">
                                            {{ $r['tekanan_darah'] ? explode('/', $r['tekanan_darah'])[0] : '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Tekanan Darah - Diastolik (mmHg)</p>
                                        <p class="font-medium text-gray-800">
                                            {{ $r['tekanan_darah'] && str_contains($r['tekanan_darah'], '/') ? explode('/', $r['tekanan_darah'])[1] : '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Proteinuria</p>
                                        <p class="font-medium text-gray-800">{{ $r['proteinuria'] ?? '-' }}</p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Gejala Berat</p>
                                        <p class="font-medium text-gray-800">{{ $r['gejala_berat'] ?? '-' }}</p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Keluhan</p>
                                        <p class="font-medium text-gray-800">{{ $r['keluhan'] ?? '-' }}</p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500">Kondisi Kehamilan</p>
                                        <p class="font-medium text-gray-800">{{ $r['kondisi_kehamilan'] ?? '-' }}</p>
                                    </div>

                                </div>
                            </td>
                        </tr>
                    </tbody>
                @endforeach
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3">
            <p data-pager-info class="text-xs text-gray-500"></p>
            <div data-pager-controls class="flex items-center gap-1"></div>
        </div>
    @else
        <div class="px-5 pb-5 text-sm text-gray-500">
            Belum ada riwayat pemeriksaan.
        </div>
    @endif
</div>


</div>

@once
    @push('scripts')
        <script>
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