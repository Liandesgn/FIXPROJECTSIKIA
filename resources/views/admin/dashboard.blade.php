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
    $warnaStatus = function ($label) {
        $l = strtolower($label);
        return match (true) {
            str_contains($l, 'belum') => '#94a3b8',
            str_contains($l, 'sangat') => '#991b1b',
            str_contains($l, 'tinggi') => '#dc2626',
            str_contains($l, 'sedang') => '#d97706',
            str_contains($l, 'waspada') => '#eab308',
            str_contains($l, 'pendek') => '#ea580c',
            default => '#16a34a',
        };
    };
    $donat = [
        ['Risiko kehamilan', 'ibu', collect($grafikRisikoIbu)->all()],
        ['Status stunting anak', 'anak', collect($grafikStunting)->all()],
    ];
@endphp
<section class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
    <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
        <h2 class="text-lg font-bold text-[#542D3D]">Grafik status kesehatan</h2>
        <p class="mt-0.5 text-sm text-slate-600">Berdasarkan pemeriksaan terbaru di wilayah Puskesmas.</p>
    </div>
    <div class="grid grid-cols-1 divide-y divide-[#F1D5E0] md:grid-cols-2 md:divide-x md:divide-y-0">
        @foreach ($donat as [$judul, $satuan, $items])
            @php
                $total = collect($items)->sum('jumlah');
                $awal = 0;
                $bagian = [];
                foreach ($items as $item) {
                    if ($total > 0 && $item['jumlah'] > 0) {
                        $akhir = $awal + $item['jumlah'] / $total * 100;
                        $bagian[] = $warnaStatus($item['label']) . " {$awal}% {$akhir}%";
                        $awal = $akhir;
                    }
                }
                $latar = $bagian ? 'conic-gradient(' . implode(', ', $bagian) . ')' : '#e2e8f0';
            @endphp
            <div class="p-5">
                <h3 class="mb-4 text-center text-sm font-bold text-[#542D3D]">{{ $judul }}</h3>
                <div class="flex flex-col items-center gap-5 sm:flex-row md:flex-col xl:flex-row">
                    <div class="relative h-40 w-40 shrink-0 rounded-full" style="background: {{ $latar }}" role="img" aria-label="{{ $judul }}: total {{ $total }} {{ $satuan }}">
                        <div class="absolute inset-7 flex flex-col items-center justify-center rounded-full bg-white">
                            <span class="text-2xl font-bold leading-none text-[#542D3D]">{{ $total }}</span>
                            <span class="mt-1 text-xs text-slate-500">{{ $satuan }}</span>
                        </div>
                    </div>
                    <ul class="w-full min-w-0 space-y-2">
                        @foreach ($items as $item)
                            <li class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                                <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $warnaStatus($item['label']) }}"></span>
                                <span class="min-w-0 flex-1 text-slate-700">{{ $item['label'] }}</span>
                                <span class="whitespace-nowrap font-bold text-[#542D3D]">{{ $item['jumlah'] }} ({{ $total > 0 ? round($item['jumlah'] / $total * 100) : 0 }}%)</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
</section>

    {{-- Perbandingan per kelurahan --}}
        <section class="{{ str_replace('h-[460px]', 'max-h-[460px]', $panel) }}">
            <div class="shrink-0 border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
                <h2 class="text-lg font-bold text-[#542D3D]">Perbandingan per kelurahan</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Jumlah ibu hamil dan anak berdasarkan kelurahan/desa.
                </p>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-[#FFF5F8]">
                        <tr>
                            <th class="{{ $thClass }}">Kelurahan</th>
                            <th class="{{ $thClass }} text-center">Ibu Hamil</th>
                            <th class="{{ $thClass }} text-center">Anak</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($perKelurahan as $wilayah)
                            <tr class="transition-colors hover:bg-[#FCE7F0]/40">
                                <td class="px-4 py-3 font-semibold text-[#542D3D]">
                                    {{ $wilayah->nama_kelurahan_desa }}
                                </td>
                                <td class="px-4 py-3 text-center text-slate-700">
                                    {{ $wilayah->jumlah_ibu_hamil }}
                                </td>
                                <td class="px-4 py-3 text-center text-slate-700">
                                    {{ $wilayah->jumlah_anak }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada data kelurahan/desa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
</div>
@endsection