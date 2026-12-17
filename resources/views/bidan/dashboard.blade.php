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



@php
    $daftarGrafik = [
        [
            'judul' => 'Status Risiko Ibu Hamil',
            'data' => $grafikIbu,
            'label' => [
                'rendah' => 'Risiko Rendah',
                'sedang' => 'Risiko Sedang',
                'tinggi' => 'Risiko Tinggi',
            ],
        ],
        [
            'judul' => 'Status Risiko Anak',
            'data' => $grafikRisikoAnak,
            'label' => [
                'rendah' => 'Risiko Rendah',
                'sedang' => 'Risiko Sedang',
                'tinggi' => 'Risiko Tinggi',
            ],
        ],
        [
            'judul' => 'Status Stunting Anak',
            'data' => $grafikStuntingAnak,
            'label' => [
                'normal' => 'Normal',
                'waspada' => 'Normal (Waspada)',
                'pendek' => 'Pendek (Stunting)',
                'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
            ],
        ],
    ];

    $warnaGrafik = [
        'rendah' => '#16a34a',
        'normal' => '#16a34a',
        'sedang' => '#d97706',
        'waspada' => '#eab308',
        'tinggi' => '#dc2626',
        'pendek' => '#ea580c',
        'sangat_pendek' => '#991b1b',
    ];
@endphp

<section class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
    <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
        <h2 class="text-lg font-bold text-[#542D3D]">
            Grafik Status Ibu dan Anak
        </h2>
        <p class="mt-0.5 text-sm text-slate-600">
            Berdasarkan hasil pemeriksaan terakhir.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-5 p-5">
        @foreach ($daftarGrafik as $grafik)
            @php
                $total = array_sum($grafik['data']);
                $maksimum = max(1, ...array_values($grafik['data']));
                $interval = max(1, (int) ceil($maksimum / 5));
                $skalaMaksimum = $interval * 5;
            @endphp

            <div class="rounded-xl border border-[#F1D5E0] p-4">
                <h3 class="mb-5 text-sm font-bold text-[#542D3D]">
                    {{ $grafik['judul'] }}
                </h3>

                {{-- Grafik batang horizontal --}}
                <div class="space-y-4">
                    @foreach ($grafik['data'] as $key => $jumlah)
                        @php
                            $persentase = ($jumlah / $skalaMaksimum) * 100;
                            $warna = $warnaGrafik[$key] ?? '#94a3b8';
                        @endphp

                        <div class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3 sm:grid-cols-[155px_minmax(0,1fr)]">
                            {{-- Label risiko di kiri --}}
                            <span class="text-xs font-medium leading-tight text-slate-700">
                                {{ $grafik['label'][$key] }}
                            </span>

                            {{-- Batang di kanan --}}
                            <div class="flex min-w-0 items-center gap-2">
                                <div class="h-6 min-w-0 flex-1 overflow-hidden rounded bg-slate-100">
                                    <div
                                        class="h-full rounded transition-all duration-500"
                                        style="width: {{ $persentase }}%; background-color: {{ $warna }};"
                                    ></div>
                                </div>

                                <span class="w-8 shrink-0 text-right text-xs font-bold text-[#542D3D]">
                                    {{ $jumlah }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Skala jumlah di bawah --}}
                <div class="ml-[122px] mt-3 sm:ml-[167px]">
                    <div class="flex justify-between border-t border-slate-300 pt-2 text-[10px] text-slate-500">
                        @for ($i = 0; $i <= 5; $i++)
                            <span>{{ $interval * $i }}</span>
                        @endfor
                    </div>
                    <p class="mt-1 text-center text-xs font-medium text-slate-600">
                        Jumlah orang
                    </p>
                </div>

                <p class="mt-4 text-xs text-slate-500">
                    Total data: <strong>{{ $total }} orang</strong>
                </p>
            </div>
        @endforeach
    </div>
</section>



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
</div>
@endsection