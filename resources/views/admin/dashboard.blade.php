
@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="w-full space-y-5">  

    {{-- JUDUL DASHBOARD --}}
    <div>
        <h1 class="text-2xl font-bold text-slate-800">
            Dashboard Admin
        </h1>

        <p class="mt-0.5 text-sm text-slate-500">
            {{ $puskesmas?->nama_puskesmas ?? 'Puskesmas belum ditetapkan' }}
        </p>
    </div>

    {{-- KARTU STATISTIK --}}
    @php
        $cards = [
            [
                'label' => 'Kelurahan/Desa',
                'value' => $stats['kelurahan'],
                'icon' => 'map',
            ],
            [
                'label' => 'Posyandu',
                'value' => $stats['posyandu'],
                'icon' => 'house',
            ],
            [
                'label' => 'Bidan',
                'value' => $stats['bidan'],
                'icon' => 'user-round',
            ],
            [
                'label' => 'Kader',
                'value' => $stats['kader'],
                'icon' => 'users',
            ],
            [
                'label' => 'Ibu Hamil',
                'value' => $stats['ibu_hamil'],
                'icon' => 'heart',
            ],
            [
                'label' => 'Anak',
                'value' => $stats['anak'],
                'icon' => 'baby',
            ],
            [
                'label' => 'Kegiatan Posyandu',
                'value' => $stats['kegiatan'],
                'icon' => 'calendar-days',
            ],
            [
                'label' => 'Ibu Risiko Tinggi',
                'value' => $stats['ibu_risiko_tinggi'],
                'icon' => 'heart-pulse',
            ],
        ];
    @endphp

    {{-- BANNER SAPAAN --}}
<div class="relative overflow-hidden rounded-xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] px-6 py-5 text-white shadow-sm">
    <div class="relative z-10">
        <p class="text-sm font-medium text-white/90">
            Selamat datang,
        </p>

        <h2 class="mt-1 text-2xl font-bold">
            {{ auth()->user()->name }}!
        </h2>

        <p class="mt-2 text-sm text-white/90">
            Semoga harimu menyenangkan. Pantau data dan aktivitas
            Puskesmas melalui dashboard ini.
        </p>
    </div>

    <div class="pointer-events-none absolute -right-8 -top-10 h-40 w-40 rounded-full bg-white/10"></div>
    <div class="pointer-events-none absolute -bottom-12 right-20 h-32 w-32 rounded-full bg-white/10"></div>
</div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as $card)
            <div class="flex min-h-[112px] flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-medium leading-5 text-slate-700">
                        {{ $card['label'] }}
                    </p>

                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#FCE7F0] text-[#C9517E]">
                        @switch($card['icon'])
                            @case('map')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Zm6-3v15m6-12v15"/>
                                </svg>
                                @break
                            @case('house')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1v-9Z"/>
                                </svg>
                                @break
                            @case('user-round')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <circle cx="12" cy="7" r="4"/>
                                    <path stroke-linecap="round" d="M4 21a8 8 0 0 1 16 0"/>
                                </svg>
                                @break
                            @case('users')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <circle cx="9" cy="8" r="3"/>
                                    <path stroke-linecap="round" d="M3 20a6 6 0 0 1 12 0m2-9a3 3 0 1 0 0-6m1 9a6 6 0 0 1 4 6"/>
                                </svg>
                                @break
                            @case('heart')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/>
                                </svg>
                                @break
                            @case('baby')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" d="M9 10h.01M15 10h.01M9 15a4 4 0 0 0 6 0"/>
                                </svg>
                                @break
                            @case('calendar-days')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                                    <path stroke-linecap="round" d="M7 3v4m10-4v4M3 10h18M8 14h2m4 0h2m-8 3h2"/>
                                </svg>
                                @break
                            @case('heart-pulse')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11a4.6 4.6 0 0 1 8.8-1.8 4.6 4.6 0 0 1 8.8 1.8Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h3l2-3 3 6 2-3h4"/>
                                </svg>
                                @break
                        @endswitch
                    </span>
                </div>

                <p class="mt-3 text-2xl font-bold text-slate-800">
                    {{ number_format($card['value'], 0, ',', '.') }}
                </p>
            </div>
        @endforeach
    </div>


    {{-- TABEL BAGIAN BAWAH --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

        {{-- PERBANDINGAN PER KELURAHAN --}}
        <section class="flex h-[460px] min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            {{-- JUDUL --}}
            <div class="shrink-0 border-b border-slate-200 px-4 py-4">
                <h2 class="text-base font-bold text-slate-800">
                    Perbandingan per kelurahan
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Jumlah ibu hamil dan anak berdasarkan kelurahan/desa.
                </p>
            </div>

            {{-- ISI TABEL --}}
            <div class="min-h-0 flex-1 overflow-y-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Kelurahan</th>
                            <th class="px-4 py-3 text-center font-semibold">Ibu Hamil</th>
                            <th class="px-4 py-3 text-center font-semibold">Anak</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($perKelurahan as $wilayah)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-700">
                                    {{ $wilayah->nama_kelurahan_desa }}
                                </td>
                                <td class="px-4 py-3 text-center text-slate-600">
                                    {{ $wilayah->jumlah_ibu_hamil }}
                                </td>
                                <td class="px-4 py-3 text-center text-slate-600">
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

        {{-- JADWAL TERDEKAT --}}
        <section class="flex h-[460px] min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            {{-- JUDUL --}}
            <div class="shrink-0 border-b border-slate-200 px-4 py-4">
                <h2 class="text-base font-bold text-slate-800">
                    Jadwal terdekat
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Daftar kegiatan Posyandu dan pemeriksaan ibu hamil.
                </p>
            </div>

            {{-- ISI TABEL --}}
            <div class="min-h-0 flex-1 overflow-y-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Jadwal</th>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Lokasi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($jadwalTerdekat as $jadwal)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-700">
                                    {{ $jadwal['jadwal'] }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    {{ \Carbon\Carbon::parse($jadwal['tanggal'])->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $jadwal['lokasi'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada jadwal mendatang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>


    </div>

</div>
@endsection



  