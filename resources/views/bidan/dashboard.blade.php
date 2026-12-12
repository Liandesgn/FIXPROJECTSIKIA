
@extends('layouts.app')

@section('title', 'Dashboard Bidan')

@section('content')
@php
    $user = auth()->user();
    $wk = $user->bidan?->wilayahKerja;

    $namaKelurahan = trim((string) ($wk?->kelurahan ?? ''));
    $namaKelurahan = preg_replace('/^(Desa\s*)+/i', '', $namaKelurahan);

    $namaWilayah = trim((string) ($wk?->nama_wilayah ?? ''));
    $namaWilayah = preg_replace('/^(Desa\s*)+/i', '', $namaWilayah);

    $wilayahLabel = $wk
        ? collect([
            $wk->kelurahanDesa?->nama_kelurahan_desa,
            $wk->rw?->nomor_rw
                ? 'RW ' . $wk->rw->nomor_rw
                : null,
            $wk->masterKecamatan?->nama_kecamatan,
        ])->filter()->implode(' ')
        : null;

    $cards = [
        [
            'label' => 'Ibu per Wilayah',
            'value' => $stats['ibu_melahirkan'] + $stats['ibu_hamil'],
            'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0',
            'url' => route('bidan.data-ibu.index'),
        ],
        [
            'label' => 'Anak per Wilayah',
            'value' => $stats['anak'],
            'icon' => 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6',
            'url' => route('bidan.data-anak.index'),
        ],
        [
            'label' => 'Jumlah Pemeriksaan Hari Ini',
            'value' => $stats['pemeriksaan_hari_ini'] ?? 0,
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h6l4 4v12a2 2 0 0 1-2 2',
        ],
        [
            'label' => 'Jumlah Ibu Risiko Tinggi',
            'value' => $stats['ibu_risiko_tinggi'] ?? 0,
            'icon' => 'M6 9a6 6 0 1 1 12 0c0 5 2 6.5 2 6.5H4S6 14 6 9Zm4 9.5a2 2 0 0 0 4 0',
        ],
        [
            'label' => 'Jumlah Kegiatan Posyandu',
            'value' => $stats['kegiatan_posyandu'],
            'icon' => 'M12 21s7-5.5 7-12a7 7 0 1 0-14 0c0 6.5 7 12 7 12Z',
        ],
        [
            'label' => 'Jumlah Konsultasi Menunggu',
            'value' => $stats['konsultasi_menunggu'] ?? 0,
            'icon' => 'M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.5A8.5 8.5 0 1 1 21 11.5Z',
        ],
    ];

    $jadwalList = collect($jadwalTerdekat ?? [])->take(3);

    $grafikIbu = $grafikIbu ?? [
        'normal' => 0,
        'sedang' => 0,
        'tinggi' => 0,
    ];

    $grafikAnak = $grafikAnak ?? [
        'normal' => 0,
        'waspada' => 0,
        'pendek' => 0,
        'sangat_pendek' => 0,
    ];

    $totalGrafikIbu = array_sum($grafikIbu);
    $totalGrafikAnak = array_sum($grafikAnak);

    $labelIbu = [
        'normal' => 'Normal',
        'sedang' => 'Risiko Sedang',
        'tinggi' => 'Risiko Tinggi',
    ];

    $labelAnak = [
        'normal' => 'Normal',
        'waspada' => 'Waspada',
        'pendek' => 'Pendek',
        'sangat_pendek' => 'Sangat Pendek',
    ];

    $kartu = 'group flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-3.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';

    $ikon = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition-colors duration-200 group-hover:bg-[#C9517E] group-hover:text-white motion-reduce:transition-none';

    $panel = 'flex h-full flex-col overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transition-none';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- JUDUL --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Dashboard Bidan
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-500">
            {{ $wilayahLabel ?: 'Wilayah belum ditetapkan' }}
        </p>
    </div>

    {{-- BANNER SAPAAN --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
        <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
        <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

        <div class="relative max-w-2xl">
            <h2 class="text-lg font-bold leading-tight sm:text-xl">
                <span data-greeting>Selamat datang</span>, {{ $user->name }}!
            </h2>

            <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">
                Selamat datang di SI-KIA. Pantau kondisi ibu, anak, dan kegiatan kesehatan di wilayah tugas Anda.
            </p>
        </div>
    </section>

    {{-- KARTU STATISTIK --}}
    <section class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ($cards as $card)
            @if (isset($card['url']))
                <a href="{{ $card['url'] }}"
                   class="{{ $kartu }} cursor-pointer"
                   aria-label="Lihat {{ $card['label'] }}">
                    <div class="{{ $ikon }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="{{ $card['icon'] }}"/>
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold leading-snug text-[#542D3D]">
                            {{ $card['label'] }}
                        </p>
                        <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                            {{ number_format($card['value']) }}
                        </p>
                    </div>
                </a>
            @else
                <div class="{{ $kartu }}">
                    <div class="{{ $ikon }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="{{ $card['icon'] }}"/>
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold leading-snug text-[#542D3D]">
                            {{ $card['label'] }}
                        </p>
                        <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">
                            {{ number_format($card['value']) }}
                        </p>
                    </div>
                </div>
            @endif
        @endforeach
    </section>

    {{-- JADWAL TERDEKAT DAN GRAFIK STATUS --}}
    <section class="grid grid-cols-1 gap-4 md:grid-cols-2">

        {{-- JADWAL TERDEKAT --}}
        <div class="{{ $panel }}">
            <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-4 py-3">
                <h2 class="text-base font-bold text-[#542D3D]">
                    Jadwal Terdekat
                </h2>
            </div>

            @if ($jadwalList->isNotEmpty())
                <ul class="divide-y divide-[#F7E6ED]">
                    @foreach ($jadwalList as $jadwal)
                        <li class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-[#FCE7F0]/40">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#FCE7F0] text-[#C9517E]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24"
                                     fill="none" stroke="currentColor"
                                     stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/>
                                </svg>
                            </span>

                            <div class="min-w-0">
                                <p class="text-sm font-bold text-[#542D3D]">
                                    {{ $jadwal->jenis_kegiatan ?? 'Kegiatan Posyandu' }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    {{ $jadwal->tanggal?->format('d/m/Y') ?? '-' }},
                                    {{ $jadwal->waktu ? \Carbon\Carbon::parse($jadwal->waktu)->format('H:i') : '-' }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="flex flex-1 items-center justify-center px-4 py-8 text-center text-sm text-slate-500">
                    Belum ada jadwal Posyandu.
                </p>
            @endif
        </div>
 {{-- GRAFIK STATUS IBU DAN ANAK --}}
        <div class="{{ $panel }}">
            <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-4 py-3">
                <h2 class="text-base font-bold text-[#542D3D]">
                    Grafik Status Ibu dan Anak
                </h2>
                <p class="mt-0.5 text-xs text-slate-600">
                    Berdasarkan hasil pemeriksaan terakhir
                </p>
            </div>

            <div class="space-y-5 p-4">

                {{-- GRAFIK IBU --}}
                <div>
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#542D3D]">
                            Status Ibu
                        </h3>
                    </div>

                    @foreach ($grafikIbu as $status => $jumlah)
                        @php
                            $persentase = $totalGrafikIbu > 0
                                ? round(($jumlah / $totalGrafikIbu) * 100)
                                : 0;
                        @endphp

                        <div class="mb-3 last:mb-0">
                            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-700">
                                    {{ $labelIbu[$status] ?? ucfirst($status) }}
                                </span>
                                <span class="font-bold text-[#542D3D]">
                                    {{ $jumlah }}
                                    <span class="font-normal text-slate-500">
                                        ({{ $persentase }}%)
                                    </span>
                                </span>
                            </div>

                            <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                <div class="h-full rounded-full bg-[#C9517E] transition-all duration-500"
                                     style="width: {{ $persentase }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-dashed border-[#F1D5E0]"></div>

                {{-- GRAFIK ANAK --}}
                <div>
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#542D3D]">
                            Status Anak
                        </h3>
                    </div>

                    @foreach ($grafikAnak as $status => $jumlah)
                        @php
                            $persentase = $totalGrafikAnak > 0
                                ? round(($jumlah / $totalGrafikAnak) * 100)
                                : 0;
                        @endphp

                        <div class="mb-3 last:mb-0">
                            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-700">
                                    {{ $labelAnak[$status] ?? ucfirst($status) }}
                                </span>
                                <span class="font-bold text-[#542D3D]">
                                    {{ $jumlah }}
                                    <span class="font-normal text-slate-500">
                                        ({{ $persentase }}%)
                                    </span>
                                </span>
                            </div>

                            <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                <div class="h-full rounded-full bg-[#E99AB7] transition-all duration-500"
                                     style="width: {{ $persentase }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($totalGrafikIbu === 0 && $totalGrafikAnak === 0)
                    <p class="rounded-xl bg-[#FCE7F0]/60 px-3 py-3 text-center text-xs text-slate-500">
                        Belum ada data pemeriksaan ibu maupun anak di wilayah ini.
                    </p>
                @endif

            </div>
        </div>

    </section>

</div>
@endsection
