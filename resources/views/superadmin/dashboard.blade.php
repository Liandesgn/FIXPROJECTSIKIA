@extends('layouts.app')

@section('title', 'Dashboard Super Admin')

@section('content')
    @php
        $cards = [
            [
                'label' => 'Puskesmas',
                'value' => $stats['puskesmas'],
                'icon' => 'M3 21h18M5 21V7l8-4v18m6 0V11l-6-3M9 9v.01M9 12v.01M9 15v.01M9 18v.01M15 14v.01M15 17v.01'
            ],
            [
                'label' => 'Admin',
                'value' => $stats['admin'],
                'icon' => 'M16 11a3 3 0 1 0 0-6m-8 6a3 3 0 1 0 0-6m-6 13a6 6 0 0 1 12 0m2-5a6 6 0 0 1 6 5'
            ],
            [
                'label' => 'Bidan',
                'value' => $stats['bidan'],
                'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0M12 15v4m-2-2h4'
            ],
            [
                'label' => 'Kader',
                'value' => $stats['kader'],
                'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0'
            ],
            [
                'label' => 'Ibu Hamil',
                'value' => $stats['ibu'],
                'icon' => 'M12 7a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Zm-3 3h6l2 5-3 2v5'
            ],
            [
                'label' => 'Anak Terdaftar',
                'value' => $stats['anak'],
                'icon' => 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6'
            ],
            [
                'label' => 'Kegiatan Posyandu',
                'value' => $stats['kegiatan'],
                'icon' => 'M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z'
            ],
            [
                'label' => 'Ibu Risiko Tinggi',
                'value' => $stats['ibu_risiko_tinggi'],
                'icon' => 'M12 9v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z'
            ],
        ];

        $kategoriGrafikAnak = [
    ['label' => 'Normal', 'key' => 'normal', 'warna' => '#65A30D'],
    ['label' => 'Normal (Waspada)', 'key' => 'waspada', 'warna' => '#EAB308'],
    ['label' => 'Pendek', 'key' => 'pendek', 'warna' => '#EA580C'],
    ['label' => 'Sangat Pendek', 'key' => 'sangat_pendek', 'warna' => '#DC2626'],
];

$kategoriGrafikIbu = [
    ['label' => 'Risiko Rendah', 'key' => 'rendah', 'warna' => '#65A30D'],
    ['label' => 'Risiko Sedang', 'key' => 'sedang', 'warna' => '#EAB308'],
    ['label' => 'Risiko Tinggi', 'key' => 'tinggi', 'warna' => '#DC2626'],
];

        // Gaya bersama (hover wajar dan sama di semua dashboard)
        $kartu = 'group flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-3.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
        $ikon  = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition-colors duration-200 group-hover:bg-[#C9517E] group-hover:text-white motion-reduce:transition-none';
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-5">

        {{-- ===== JUDUL ===== --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Dashboard Super Admin</h1>
            <p class="mt-1 text-sm font-medium text-slate-500">
                {{ $stats['puskesmas'] }} Puskesmas terdaftar
            </p>
        </div>

        {{-- ===== BANNER SAPAAN ===== --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
            <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
            <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

            <div class="relative max-w-2xl">
                <h2 class="text-lg font-bold leading-tight sm:text-xl">
                    <span data-greeting>Selamat datang</span>, {{ auth()->user()->name ?? 'Super Administrator' }}!
                </h2>

                <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">
                    Selamat datang di SI-KIA. Kelola data Puskesmas, pengguna, dan kegiatan Posyandu dari seluruh wilayah melalui halaman ini.
                </p>
            </div>
        </section>

        {{-- ===== KARTU STATISTIK ===== --}}
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($cards as $card)
                <div class="{{ $kartu }}">
                    <div class="{{ $ikon }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold leading-snug text-[#542D3D]">{{ $card['label'] }}</p>
                        <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">{{ $card['value'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

      
{{-- ===== PERBANDINGAN ANTAR PUSKESMAS ===== --}}
<div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

    <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
        <h2 class="text-lg font-bold text-[#542D3D]">
            Perbandingan Antar Puskesmas
        </h2>
        <p class="mt-1 text-sm text-slate-600">
            Perbandingan persentase status stunting anak dan tingkat risiko ibu hamil.
        </p>
        <p class="mt-1 text-xs font-semibold text-[#C9517E]">
            Periode: {{ $bulanGrafik }}
        </p>
    </div>

    {{-- GRAFIK STATUS ANAK --}}
    <div class="border-b border-[#F1D5E0] p-5">
        <div class="mb-4">
            <h3 class="font-bold text-[#542D3D]">
                Grafik Status Stunting Anak
            </h3>
            <p class="mt-1 text-xs text-slate-500">
                Persentase status stunting berdasarkan pemeriksaan terakhir anak pada bulan berjalan.
            </p>
        </div>

        {{-- Legenda --}}
        <div class="mb-5 flex flex-wrap gap-x-4 gap-y-2">
            @foreach ($kategoriGrafikAnak as $kategori)
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <span class="h-3 w-3 rounded-sm"
                          style="background-color: {{ $kategori['warna'] }}"></span>
                    {{ $kategori['label'] }}
                </div>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <div class="flex min-w-max gap-3 pb-3">

                {{-- Sumbu Y --}}
                <div class="flex w-10 shrink-0 flex-col justify-between pb-10 pt-1 text-right text-xs text-slate-500">
                    <span>100%</span>
                    <span>80%</span>
                    <span>60%</span>
                    <span>40%</span>
                    <span>20%</span>
                    <span>0%</span>
                </div>

                {{-- Batang setiap Puskesmas --}}
                @forelse ($perbandinganPuskesmas as $puskesmas)
                    <div class="w-40 shrink-0">
                        <div class="relative flex h-60 items-end justify-center gap-2 border-b border-slate-300"
                             style="background-image: linear-gradient(to top, #F1D5E0 1px, transparent 1px); background-size: 100% 20%;">

                            @foreach ($kategoriGrafikAnak as $kategori)
                                @php
                                    $nilai = $puskesmas->grafik_anak[$kategori['key']];
                                @endphp

                                <div class="flex h-full w-7 flex-col items-center justify-end">
                                    <div class="w-full rounded-t-sm transition-all duration-300"
                                         title="{{ $kategori['label'] }}: {{ $nilai }}%"
                                         style="height: {{ $nilai }}%; background-color: {{ $kategori['warna'] }};">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-2 text-center">
                            <p class="text-xs font-bold text-[#542D3D]">
                                {{ $puskesmas->nama_puskesmas }}
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $puskesmas->grafik_anak['total'] }} anak diperiksa
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="flex h-60 flex-1 items-center justify-center text-sm text-slate-500">
                        Belum ada data Puskesmas.
                    </div>
                @endforelse

            </div>
        </div>
        <p class="mt-2 text-center text-xs text-slate-500">
            Nama Puskesmas
        </p>
    </div>

    {{-- GRAFIK RISIKO IBU HAMIL --}}
    <div class="p-5">
        <div class="mb-4">
            <h3 class="font-bold text-[#542D3D]">
                Grafik Risiko Ibu Hamil
            </h3>
            <p class="mt-1 text-xs text-slate-500">
                Persentase tingkat risiko berdasarkan pemeriksaan terakhir ibu hamil pada bulan berjalan.
            </p>
        </div>

        {{-- Legenda --}}
        <div class="mb-5 flex flex-wrap gap-x-4 gap-y-2">
            @foreach ($kategoriGrafikIbu as $kategori)
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <span class="h-3 w-3 rounded-sm"
                          style="background-color: {{ $kategori['warna'] }}"></span>
                    {{ $kategori['label'] }}
                </div>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <div class="flex min-w-max gap-3 pb-3">

                {{-- Sumbu Y --}}
                <div class="flex w-10 shrink-0 flex-col justify-between pb-10 pt-1 text-right text-xs text-slate-500">
                    <span>100%</span>
                    <span>80%</span>
                    <span>60%</span>
                    <span>40%</span>
                    <span>20%</span>
                    <span>0%</span>
                </div>

                {{-- Batang setiap Puskesmas --}}
                @forelse ($perbandinganPuskesmas as $puskesmas)
                    <div class="w-40 shrink-0">
                        <div class="relative flex h-60 items-end justify-center gap-3 border-b border-slate-300"
                             style="background-image: linear-gradient(to top, #F1D5E0 1px, transparent 1px); background-size: 100% 20%;">

                            @foreach ($kategoriGrafikIbu as $kategori)
                                @php
                                    $nilai = $puskesmas->grafik_ibu[$kategori['key']];
                                @endphp

                                <div class="flex h-full w-8 flex-col items-center justify-end">
                                    <div class="w-full rounded-t-sm transition-all duration-300"
                                         title="{{ $kategori['label'] }}: {{ $nilai }}%"
                                         style="height: {{ $nilai }}%; background-color: {{ $kategori['warna'] }};">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-2 text-center">
                            <p class="text-xs font-bold text-[#542D3D]">
                                {{ $puskesmas->nama_puskesmas }}
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $puskesmas->grafik_ibu['total'] }} ibu diperiksa
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="flex h-60 flex-1 items-center justify-center text-sm text-slate-500">
                        Belum ada data Puskesmas.
                    </div>
                @endforelse

            </div>
        </div>

        <p class="mt-2 text-center text-xs text-slate-500">
            Nama Puskesmas
        </p>
    </div>

    {{-- TOMBOL LAPORAN --}}
    <div class="flex justify-end border-t border-[#F1D5E0] bg-white px-5 py-3">
        <a href="{{ route('superadmin.laporan.index', ['tab' => 'rekap-kesehatan']) }}"
           class="inline-flex items-center gap-1 rounded-lg border-2 border-[#E99AB7] bg-white px-3 py-1.5 text-xs font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
            Lihat Selengkapnya
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/>
            </svg>
        </a>
    </div>

</div>


        </div>
    </div>
@endsection