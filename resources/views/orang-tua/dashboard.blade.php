@extends('layouts.app')

@section('title', 'Dashboard Ibu')

@section('content')
@php
    // Warna = arti status. Hijau aman, kuning perlu perhatian, oranye/merah perlu tindak lanjut.
    $kRisiko = [
        'rendah' => ['label' => 'Risiko Rendah', 'singkat' => 'Rendah', 'warna' => '#5B9A6F', 'arti' => 'Kondisi baik, pantau rutin'],
        'sedang' => ['label' => 'Risiko Sedang', 'singkat' => 'Sedang', 'warna' => '#E0A63A', 'arti' => 'Perlu perhatian lebih'],
        'tinggi' => ['label' => 'Risiko Tinggi', 'singkat' => 'Tinggi', 'warna' => '#C9504A', 'arti' => 'Perlu penanganan segera'],
    ];
    $kStunting = [
        'normal'        => ['label' => 'Normal',           'singkat' => 'Normal',     'warna' => '#5B9A6F', 'arti' => 'Tinggi badan sesuai usia'],
        'waspada'       => ['label' => 'Normal (Waspada)', 'singkat' => 'Waspada',    'warna' => '#E0A63A', 'arti' => 'Mendekati batas, pantau ketat'],
        'pendek'        => ['label' => 'Pendek',           'singkat' => 'Pendek',     'warna' => '#DE7B3A', 'arti' => 'Stunting, perlu tindak lanjut'],
        'sangat_pendek' => ['label' => 'Sangat Pendek',    'singkat' => 'Sgt pendek', 'warna' => '#A63A3A', 'arti' => 'Stunting berat, segera ditangani'],
    ];

    $user = $user ?? auth()->user();
    $profil = $user?->ibu;
    $wk = $profil?->wilayahKerja;

    $bersih = fn ($n) => preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim((string) $n));

    $desa = $wk?->kelurahanDesa;
    $namaDesa = $desa?->nama_kelurahan_desa
        ? (strtolower((string) $desa->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ') . $bersih($desa->nama_kelurahan_desa)
        : null;
    $namaKec = $wk?->masterKecamatan?->nama_kecamatan;

    $alamatLabel = collect([$namaDesa, $namaKec ? 'Kec. ' . $namaKec : null])->filter()->implode(', ');
    $alamatLabel = $alamatLabel !== '' ? $alamatLabel : ($wk?->nama_wilayah ?: null);

    $hamil = $profil?->sedangHamil() ?? false;
    $anakList = $anakList ?? $profil?->anak ?? collect();

    $usiaKehamilan = $hamil && $profil?->usia_kehamilan_sekarang !== null ? $profil->usia_kehamilan_sekarang . ' minggu' : '-';
    $hplTeks = $hamil && $profil?->hpl ? $profil->hpl->translatedFormat('d M Y') : '-';

    $tingkatRisiko = match (strtolower((string) ($pemeriksaanIbuTerakhir?->tingkat_risiko ?? ''))) {
        'rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi', default => '-',
    };

    $cards = [
        ['label' => 'Usia kehamilan',        'value' => $usiaKehamilan,     'icon' => 'M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11Z'],
        ['label' => 'Perkiraan lahir (HPL)', 'value' => $hplTeks,           'icon' => 'M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z'],
        ['label' => 'Tingkat risiko',        'value' => $tingkatRisiko,     'icon' => 'M12 9v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z'],
        ['label' => 'Anak',                  'value' => $anakList->count(), 'icon' => 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6'],
    ];

    $kosongJadwal = $hamil ? 'Belum ada jadwal pemeriksaan ibu hamil mendatang.' : 'Belum ada jadwal Posyandu mendatang.';

    $daftarGrafik = [
        ['judul' => 'Risiko Kehamilan Ibu', 'deskripsi' => 'Sebaran tingkat risiko dari seluruh pemeriksaan kehamilan Ibu.', 'kategori' => $kRisiko,
         'data' => $grafikRisikoIbuSaya ?? [], 'satuan' => 'pemeriksaan', 'kosong' => 'Belum ada pemeriksaan kehamilan.'],
        ['judul' => 'Risiko Anak', 'deskripsi' => 'Sebaran tingkat risiko dari seluruh pemeriksaan tiap anak.', 'kategori' => $kRisiko,
         'data' => $grafikRisikoAnakSaya ?? [], 'satuan' => 'pemeriksaan', 'kosong' => 'Belum ada anak terdaftar.'],
        ['judul' => 'Status Stunting Anak', 'deskripsi' => 'Sebaran status tinggi badan menurut umur (TB/U) dari seluruh pemeriksaan tiap anak.', 'kategori' => $kStunting,
         'data' => $grafikStuntingAnakSaya ?? [], 'satuan' => 'pemeriksaan', 'kosong' => 'Belum ada anak terdaftar.'],
    ];
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Dashboard Ibu</h1>
        <p class="mt-1 text-sm font-medium text-slate-500">{{ $alamatLabel ?: 'Wilayah belum ditetapkan' }}</p>
    </div>

    @php
        $nama = $user?->name ?? 'Ibu';
        $teks = 'Pantau kesehatan Ibu dan anak, serta lihat jadwal Posyandu di wilayah Anda.';
        $lokasi = null;
    @endphp


<section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
    <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
    <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

    <div class="relative max-w-2xl">
        <h2 class="text-lg font-bold leading-tight sm:text-xl">
            <span data-greeting>Selamat datang</span>, {{ $nama }}!
        </h2>
        <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">{{ $teks }}</p>

        @if ($lokasi)
            <span class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-white/20 px-3 py-1 text-xs font-semibold">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>
                </svg>
                {{ $lokasi }}
            </span>
        @endif
    </div>
</section>


@php
    $kartu = 'group flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-3.5 shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transition-none';
    $ikon  = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition-colors duration-200 group-hover:bg-[#C9517E] group-hover:text-white motion-reduce:transition-none';
@endphp

<section class="grid gap-3 grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan data">
    @foreach ($cards as $card)
        @php $tag = isset($card['url']) ? 'a' : 'div'; @endphp

        <{{ $tag }} @if ($tag === 'a') href="{{ $card['url'] }}" aria-label="Lihat {{ $card['label'] }}" @endif
            class="{{ $kartu }} {{ $tag === 'a' ? 'cursor-pointer focus:outline-none focus-visible:ring-4 focus-visible:ring-[#E99AB7]/40' : '' }}">
            <div class="{{ $ikon }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold leading-snug text-[#542D3D]">{{ $card['label'] }}</p>
                <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                    {{ is_numeric($card['value']) ? number_format($card['value'], 0, ',', '.') : $card['value'] }}
                </p>
            </div>
        </{{ $tag }}>
    @endforeach
</section>

    <section class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0]/70 px-5 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">Grafik Status Kesehatan</h2>
            <p class="mt-1 text-sm text-slate-600">
                Gabungan seluruh pemeriksaan Ibu dan anak Ibu. Lencana “Terakhir” menunjukkan hasil pemeriksaan terbaru.
            </p>
        </div>

        <div class="grid grid-cols-1 divide-y divide-[#F1D5E0] lg:grid-cols-3 lg:divide-x lg:divide-y-0">
        @foreach ($daftarGrafik as $grafik)
        @php
            $judul     = $grafik['judul'];
            $deskripsi = $grafik['deskripsi'] ?? null;
            $periode   = $grafik['periode'] ?? null;
            $kategori  = $grafik['kategori'];
            $satuan    = $grafik['satuan'] ?? 'pemeriksaan';
            $kosong    = $grafik['kosong'] ?? 'Belum ada data untuk ditampilkan.';
            $kelompok  = collect($grafik['data'])->values();
            $skala     = [100, 75, 50, 25, 0];
        @endphp

<div class="min-w-0 space-y-4 p-5">
    <div>
        <h3 class="text-base font-bold text-[#542D3D]">{{ $judul }}</h3>
        @if ($deskripsi)
            <p class="mt-1 text-xs leading-5 text-slate-600">{{ $deskripsi }}</p>
        @endif
    </div>
    <div class="space-y-4">
        {{-- Legenda: tiap tanda punya ruang sendiri --}}
        <ul class="space-y-3 lg:min-h-[16rem]">
            @foreach ($kategori as $meta)
                <li class="flex items-start gap-3 rounded-xl border border-[#F7E6ED] bg-slate-50/70 px-3.5 py-2.5">
                    <span class="mt-0.5 h-3.5 w-3.5 shrink-0 rounded-md" style="background-color: {{ $meta['warna'] }}"></span>
                    <span class="min-w-0 text-xs leading-5">
                        <span class="block font-semibold text-[#542D3D]">{{ $meta['label'] }}</span>
                        <span class="block text-slate-500">{{ $meta['arti'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        @if ($kelompok->isEmpty())
            <p class="rounded-xl bg-slate-50 py-10 text-center text-sm text-slate-500">{{ $kosong }}</p>
        @else
            @if ($kelompok->count() > 1)
                <p class="text-[11px] text-slate-400 sm:hidden">Geser ke samping untuk melihat yang lain.</p>
            @endif

            <div class="overflow-x-auto pb-2" tabindex="0" role="region" aria-label="Grafik {{ $judul }}">
                <div class="flex w-full min-w-max gap-4">

                    {{-- Sumbu Y (menempel saat digeser) --}}
                    <div class="sticky left-0 z-20 w-9 shrink-0 bg-white">
                        <div class="relative mt-7 h-40">
                            @foreach ($skala as $s)
                                <span class="absolute right-1 translate-y-1/2 text-[10px] text-slate-400" style="bottom: {{ $s }}%">{{ $s }}%</span>
                            @endforeach
                        </div>
                    </div>

                    @foreach ($kelompok as $g)
                        @php
                            $nama = $g['nama'] ?? $g['nama_kelurahan_desa'] ?? $g['nama_rw'] ?? $g['nama_puskesmas'] ?? '-';
                            $total = (int) ($g['total'] ?? 0);
                            $byNilai = collect($g['items'] ?? [])->keyBy('nilai');
                            $terakhir = $g['terakhir'] ?? null;
                        @endphp

                        <div class="min-w-[10rem] flex-1">
                            {{-- Ruang kosong di atas supaya angka persen pada batang 100% tidak keluar area --}}
                            <div class="relative mt-7 h-40 border-b border-l border-t border-slate-300 border-t-[#F1D5E0]"
                                 style="background-image: linear-gradient(to top, #F1D5E0 1px, transparent 1px); background-size: 100% 25%;">

                                @if ($total === 0)
                                    <p class="absolute inset-0 flex items-center justify-center px-3 text-center text-[11px] text-slate-400">
                                        Belum ada pemeriksaan
                                    </p>
                                @endif

                                <div class="absolute inset-0 flex items-end justify-around px-1">
                                    @foreach ($kategori as $nilai => $meta)
                                        @php
                                            $item = $byNilai[$nilai] ?? ($nilai === 'waspada' ? ($byNilai['normal_waspada'] ?? null) : null);
                                            $p = (int) round($item['persentase'] ?? 0);
                                            $j = (int) ($item['jumlah'] ?? 0);
                                        @endphp

                                        @if ($total > 0)
                                            <div class="relative flex h-full w-9 items-end justify-center"
                                                 title="{{ $meta['label'] }}: {{ $j }} {{ $satuan }} ({{ $p }}%)">
                                                <span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap text-[11px] font-bold leading-none text-[#542D3D]"
                                                      style="bottom: calc({{ $p }}% + 4px)">{{ $p }}%</span>
                                                <div class="w-6 rounded-t-md transition-[height] duration-500 motion-reduce:transition-none"
                                                     style="height: {{ $p }}%; min-height: {{ $p > 0 ? '3px' : '0' }}; background-color: {{ $meta['warna'] }};"></div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            {{-- Label kategori + jumlah orang --}}
                            <div class="mt-2 flex justify-around gap-1 px-1">
                                @foreach ($kategori as $nilai => $meta)
                                    @php
                                        $item = $byNilai[$nilai] ?? ($nilai === 'waspada' ? ($byNilai['normal_waspada'] ?? null) : null);
                                    @endphp
                                    <span class="w-9 text-center text-[10px] leading-tight text-slate-600">
                                        {{ $meta['singkat'] }}
                                        <span class="block font-semibold text-[#542D3D]">{{ (int) ($item['jumlah'] ?? 0) }}</span>
                                    </span>
                                @endforeach
                            </div>

                            {{-- Identitas kelompok: di bawah grafik, tidak bertabrakan dengan label persen --}}
                            <div class="mt-3 border-t border-[#F7E6ED] pt-3 text-center">
                                <p class="truncate text-sm font-bold text-[#542D3D]" title="{{ $nama }}">{{ $nama }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Total {{ $total }} {{ $satuan }}</p>

                                @if ($terakhir && isset($kategori[$terakhir]))
                                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-[#542D3D]">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $kategori[$terakhir]['warna'] }}"></span>
                                        Terakhir: {{ $kategori[$terakhir]['singkat'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
        @endforeach
        </div>
    </section>


@php
    $jadwal = collect($jadwalTerdekat ?? [])->take(3); $kosong = $kosongJadwal ?? 'Belum ada jadwal Posyandu mendatang.'; $judul = 'Jadwal Terdekat';

    $labelRw = function ($rw) {
        $nilai = $rw?->nama_rw ?? $rw?->nomor_rw ?? null;
        if ($nilai === null || $nilai === '') return null;
        $nilai = (string) $nilai;
        return str_starts_with(strtoupper($nilai), 'RW') ? $nilai : 'RW ' . str_pad($nilai, 2, '0', STR_PAD_LEFT);
    };

    $th = 'whitespace-nowrap px-4 py-3 text-xs font-semibold text-slate-500';
    $td = 'px-4 py-3 text-sm text-slate-800';
@endphp

<section>
    <h2 class="mb-3 text-lg font-bold text-[#542D3D]">{{ $judul }}</h2>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        @if ($jadwal->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[22rem] text-left">
                    <thead class="border-b border-[#F1D5E0] bg-[#FCE7F0]/40">
                        <tr>
                            <th class="{{ $th }}">Kegiatan</th>
                            <th class="{{ $th }}">Tanggal</th>
                            <th class="{{ $th }}">Lokasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F7E6ED]">
                        @foreach ($jadwal as $j)
                            @php
                                $rw = $labelRw($j->rw ?? null);
                                $nama = $j->nama_posyandu ?? ($rw ? 'Posyandu ' . $rw : null) ?? $j->jenis_kegiatan ?? 'Kegiatan Posyandu';
                                $tgl = $j->tanggal ? \Carbon\Carbon::parse($j->tanggal)->translatedFormat('d M Y') : '-';
                                $jam = !empty($j->waktu) ? \Carbon\Carbon::parse($j->waktu)->format('H:i') : null;
                            @endphp
                            <tr class="transition-colors hover:bg-[#FCE7F0]/40">
                                <td class="{{ $td }} font-semibold text-[#542D3D]">{{ $nama }}</td>
                                <td class="{{ $td }} whitespace-nowrap">{{ $tgl }}@if ($jam)<span class="text-slate-500"> pukul {{ $jam }}</span>@endif</td>
                                <td class="{{ $td }}">{{ $j->lokasi ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="px-4 py-8 text-center text-sm text-slate-500">{{ $kosong }}</p>
        @endif
    </div>
</section>

</div>
@endsection