@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
@php
    $cards = [
        ['label' => 'Kelurahan/Desa',    'value' => $stats['kelurahan'],         'icon' => 'map'],
        ['label' => 'Posyandu',          'value' => $stats['posyandu'],          'icon' => 'house'],
        ['label' => 'Bidan',             'value' => $stats['bidan'],             'icon' => 'user-round'],
        ['label' => 'Kader',             'value' => $stats['kader'],             'icon' => 'users'],
        ['label' => 'Ibu Hamil',         'value' => $stats['ibu_hamil'],         'icon' => 'heart'],
        ['label' => 'Anak',              'value' => $stats['anak'],              'icon' => 'baby'],
        ['label' => 'Ibu Risiko Tinggi', 'value' => $stats['ibu_risiko_tinggi'], 'icon' => 'heart-pulse'],
    ];

    // Gaya bersama (hover wajar dan sama di semua dashboard)
    $kartu = 'group flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-3.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
    $ikon  = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition-colors duration-200 group-hover:bg-[#C9517E] group-hover:text-white motion-reduce:transition-none';
    $panel = 'flex h-[460px] min-w-0 flex-col overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transition-none';
    $thClass = 'px-4 py-3 text-xs font-bold uppercase tracking-wide text-[#542D3D]';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Dashboard Admin</h1>
        <p class="mt-1 text-sm font-medium text-slate-500">
            {{ $puskesmas?->nama_puskesmas ?? 'Puskesmas belum ditetapkan' }}
        </p>
    </div>

    {{-- Banner sapaan --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
        <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
        <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

        <div class="relative max-w-2xl">
            <h2 class="text-lg font-bold leading-tight sm:text-xl">
                <span data-greeting>Selamat datang</span>, {{ auth()->user()->name }}!
            </h2>

            <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">
                Semoga harimu menyenangkan. Pantau data dan aktivitas Puskesmas melalui dashboard ini.
            </p>
        </div>
    </section>

    {{-- Kartu statistik (gaya sama dengan dashboard Bidan) --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($cards as $card)
            <div class="{{ $kartu }}">
                <div class="{{ $ikon }}">
                    @switch($card['icon'])
                        @case('map')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Zm6-3v15m6-12v15"/>
                            </svg>
                            @break
                        @case('house')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1v-9Z"/>
                            </svg>
                            @break
                        @case('user-round')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="12" cy="7" r="4"/>
                                <path stroke-linecap="round" d="M4 21a8 8 0 0 1 16 0"/>
                            </svg>
                            @break
                        @case('users')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="9" cy="8" r="3"/>
                                <path stroke-linecap="round" d="M3 20a6 6 0 0 1 12 0m2-9a3 3 0 1 0 0-6m1 9a6 6 0 0 1 4 6"/>
                            </svg>
                            @break
                        @case('heart')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/>
                            </svg>
                            @break
                        @case('baby')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path stroke-linecap="round" d="M9 10h.01M15 10h.01M9 15a4 4 0 0 0 6 0"/>
                            </svg>
                            @break
                        @case('calendar-days')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2"/>
                                <path stroke-linecap="round" d="M7 3v4m10-4v4M3 10h18M8 14h2m4 0h2m-8 3h2"/>
                            </svg>
                            @break
                        @case('heart-pulse')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h3l2-3 3 6 2-3h4"/>
                            </svg>
                            @break
                    @endswitch
                </div>

                <div class="min-w-0">
                    <p class="text-xs font-semibold leading-snug text-[#542D3D]">{{ $card['label'] }}</p>
                    <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                        {{ number_format($card['value'], 0, ',', '.') }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

  
    @php
        $daftarGrafik = [
            [
                'judul' => 'Risiko Kehamilan',
                'deskripsi' => 'Persentase tingkat risiko ibu hamil per Kelurahan/Desa.',
                'data' => $grafikRisikoIbuPerKelurahan,
                'warna' => [
                    'rendah' => '#16a34a',
                    'sedang' => '#d97706',
                    'tinggi' => '#dc2626',
                ],
            ],
            [
                'judul' => 'Risiko Anak',
                'deskripsi' => 'Persentase tingkat risiko kesehatan anak per Kelurahan/Desa.',
                'data' => $grafikRisikoAnakPerKelurahan,
                'warna' => [
                    'rendah' => '#16a34a',
                    'sedang' => '#d97706',
                    'tinggi' => '#dc2626',
                ],
            ],
            [
                'judul' => 'Status Stunting Anak',
                'deskripsi' => 'Persentase status TB/U anak per Kelurahan/Desa.',
                'data' => $grafikStuntingPerKelurahan,
               'warna' => [
                'normal' => '#16a34a',
                'normal_waspada' => '#eab308',
                'pendek' => '#ea580c',
                'sangat_pendek' => '#dc2626',
            ],
            ],
        ];
    @endphp

    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-bold text-[#542D3D]">Grafik Status Kesehatan</h2>
            <p class="mt-1 text-sm text-slate-600">
                Perbandingan persentase pemeriksaan terbaru setiap ibu dan anak pada {{ $bulanGrafik }}.
            </p>
        </div>

        @foreach ($daftarGrafik as $grafik)
            <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
                    <h3 class="text-base font-bold text-[#542D3D]">
                        {{ $grafik['judul'] }}
                    </h3>
                    <p class="mt-1 text-xs text-slate-600">
                        {{ $grafik['deskripsi'] }}
                    </p>
                </div>

                <div class="space-y-4 p-5">
                    {{-- Keterangan kategori --}}
                    <div class="flex flex-wrap gap-x-5 gap-y-2">
                        @foreach ($grafik['data'][0]['items'] ?? [] as $item)
                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <span
                                    class="h-3 w-3 rounded-sm"
                                    style="background-color: {{ $grafik['warna'][$item['nilai']] }}"
                                ></span>
                                {{ $item['label'] }}
                            </div>
                        @endforeach
                    </div>

                    {{-- Grafik batang per Kelurahan/Desa --}}
                    <div class="overflow-x-auto">
                        <div class="flex min-w-max gap-5 pb-3">
                            @forelse ($grafik['data'] as $wilayah)
                                <div class="w-44 shrink-0">
                                    <div class="mb-3 text-center">
                                        <p class="truncate text-xs font-bold text-[#542D3D]"
                                           title="{{ $wilayah['nama_kelurahan_desa'] }}">
                                            {{ $wilayah['nama_kelurahan_desa'] }}
                                        </p>
                                        <p class="mt-0.5 text-[10px] text-slate-500">
                                            Total: {{ $wilayah['total'] }} pemeriksaan
                                        </p>
                                    </div>

                                    <div class="flex gap-1">
                                        {{-- Sumbu Y --}}
                                        <div class="flex h-40 w-8 shrink-0 flex-col justify-between text-right text-[9px] text-slate-400">
                                            <span>100%</span>
                                            <span>75%</span>
                                            <span>50%</span>
                                            <span>25%</span>
                                            <span>0%</span>
                                        </div>

                                        {{-- Area batang --}}
                                        <div
                                            class="relative h-40 flex-1 border-b border-l border-slate-300"
                                            style="background-image: linear-gradient(to top, #f1d5e0 1px, transparent 1px); background-size: 100% 25%;"
                                        >
                                            <div class="absolute inset-0 flex items-end justify-around px-1">
                                                @foreach ($wilayah['items'] as $item)
                                                    @php
                                                        $warnaBatang = $grafik['warna'][$item['nilai']] ?? '#94a3b8';
                                                        $tinggiBatang = $item['persentase'];
                                                    @endphp

                                                    <div class="relative flex h-full w-9 items-end justify-center">
                                                        <span
                                                            class="absolute z-10 -translate-x-1/2 whitespace-nowrap text-[10px] font-bold text-[#542D3D]"
                                                            style="left: 50%; bottom: calc({{ $tinggiBatang }}% + 4px);"
                                                        >
                                                            {{ $tinggiBatang }}%
                                                        </span>

                                                        <div
                                                            class="w-5 rounded-t-md transition-all duration-300"
                                                            style="height: {{ $tinggiBatang }}%; background-color: {{ $warnaBatang }}; min-height: {{ $tinggiBatang > 0 ? '2px' : '0' }};"
                                                            title="{{ $item['label'] }}: {{ $item['jumlah'] }} ({{ $tinggiBatang }}%)"
                                                        ></div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Label kategori pada sumbu X --}}
                                    <div class="ml-9 mt-2 flex justify-around gap-1">
                                        @foreach ($wilayah['items'] as $item)
                                            <span class="w-9 text-center text-[9px] leading-tight text-slate-600">
                                                {{ $item['label'] }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <p class="w-full py-8 text-center text-sm text-slate-500">
                                    Belum ada data Kelurahan/Desa.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    @if (count($grafik['data']) === 0)
                        <p class="text-center text-xs text-slate-500">
                            Belum ada data untuk ditampilkan.
                        </p>
                    @endif
                </div>
            </div>
        @endforeach
    </section>


</div>
@endsection