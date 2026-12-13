@extends('layouts.app')

@section('title', 'Dashboard Kader')

@section('content')
    @php
        $user = $user ?? auth()->user();
        $wk = $wilayah ?? $user?->wilayahKerja ?? $user?->kader?->wilayahKerja;

        // Label di pill banner.
        $wilayahLabel = $wk
            ? (trim(
                ($wk->kelurahan ? 'Desa ' . $wk->kelurahan : '') .
                ($wk->kecamatan ? '. ' . $wk->kecamatan : ''),
                ', '
            ) ?: $wk->nama_wilayah)
            : null;

        // Subjudul halaman: "Kelurahan Ngipik".
        $namaKelurahan = $wk?->kelurahanDesa?->nama_kelurahan_desa
            ?? (is_string($wk?->kelurahan) ? $wk->kelurahan : null)
            ?? $wk?->nama_wilayah;

        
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

        
        $subjudul = $namaKelurahan ?  $namaKelurahan : 'Wilayah belum ditetapkan';

        
        $cards = [
            [
                'label' => 'Kegiatan Posyandu bulan ini',
                'value' => $stats['posyandu'] ?? 0,
                'icon' => 'M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z',
            ],
            [
                'label' => 'Anak diukur bulan ini',
                'value' => $stats['pengukuran'] ?? 0,
                'icon' => 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6',
            ],
        ];

        $jadwalList = collect($jadwalTerdekat ?? [])->take(3);
        $notifList  = collect($notifikasiTerbaru ?? [])->take(3);

        // "RW 02" dari relasi rw.
        $labelRw = function ($rw) {
            $nilai = $rw?->nama_rw ?? $rw?->nomor_rw ?? null;

            if ($nilai === null || $nilai === '') {
                return null;
            }

            $nilai = (string) $nilai;

            return str_starts_with(strtoupper($nilai), 'RW')
                ? $nilai
                : 'RW ' . str_pad($nilai, 2, '0', STR_PAD_LEFT);
        };

        $thClass = 'whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wide text-slate-500';
        $tdClass = 'px-4 py-3 text-sm text-slate-800';

        // Gaya bersama (hover wajar dan sama di semua dashboard)
        $kartu = 'group flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-3.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
        $ikon  = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition-colors duration-200 group-hover:bg-[#C9517E] group-hover:text-white motion-reduce:transition-none';
        $panel = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transition-none';
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-5">

        {{-- ===== JUDUL ===== --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Dashboard Kader</h1>
            <p class="mt-1 text-sm font-medium text-slate-500">{{ $subjudul }}</p>
        </div>

        {{-- ===== BANNER SAPAAN ===== --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
            <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
            <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

            <div class="relative max-w-2xl">
                <h2 class="text-lg font-bold leading-tight sm:text-xl">
                    <span data-greeting>Selamat datang</span>, {{ $user?->name ?? 'Kader' }}!
                </h2>

                <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">
                    Bantu kegiatan Posyandu berjalan lancar dan pastikan setiap data kesehatan ibu dan anak tercatat dengan benar.
                </p>

                <span class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-white/20 px-3 py-1 text-xs font-semibold text-white">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>
                    </svg>
                    {{ $wilayahLabel ?: 'Wilayah belum ditetapkan' }}
                </span>
            </div>
        </section>

        {{-- ===== KARTU STATISTIK (gaya sama dengan dashboard Bidan) ===== --}}
        <div class="grid grid-cols-2 gap-3 md:max-w-lg">
            @foreach ($cards as $card)
                <div class="{{ $kartu }}">
                    <div class="{{ $ikon }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold leading-snug text-[#542D3D]">{{ $card['label'] }}</p>
                        <p class="mt-0.5 text-2xl font-bold leading-none text-[#C9517E]">{{ number_format($card['value']) }}</p>
                    </div>
                </div>
            @endforeach
        </div>

     
{{-- ===== JADWAL TERDEKAT DAN GRAFIK ===== --}}
<div class="grid grid-cols-1 gap-6 md:grid-cols-2">

    {{-- SEBELAH KIRI: JADWAL TERDEKAT --}}
    <section>
        <h2 class="mb-3 text-lg font-bold text-[#542D3D]">
            Jadwal Terdekat
        </h2>

        <div class="{{ $panel }}">
            @if ($jadwalList->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[22rem] text-left">
                        <thead class="border-b border-[#F1D5E0]">
                            <tr>
                                <th class="{{ $thClass }}">Jadwal</th>
                                <th class="{{ $thClass }}">Tanggal</th>
                                <th class="{{ $thClass }}">Lokasi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#F7E6ED]">
                            @foreach ($jadwalList as $jadwal)
                                @php
                                    $rwLabel = $labelRw($jadwal->rw ?? null);

                                    $namaJadwal = $jadwal->nama_posyandu
                                        ?? ($rwLabel ? 'Posyandu ' . $rwLabel : null)
                                        ?? $jadwal->jenis_kegiatan
                                        ?? 'Kegiatan Posyandu';
                                @endphp

                                <tr class="transition-colors hover:bg-[#FCE7F0]/40">
                                    <td class="{{ $tdClass }} font-semibold text-[#542D3D]">
                                        {{ $namaJadwal }}
                                    </td>

                                    <td class="{{ $tdClass }} whitespace-nowrap font-semibold">
                                        {{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('d M') : '-' }}
                                    </td>

                                    <td class="{{ $tdClass }}">
                                        {{ $jadwal->lokasi ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-4 py-8 text-center text-sm text-slate-500">
                    Belum ada jadwal Posyandu mendatang.
                </p>
            @endif
        </div>
    </section>

    {{-- SEBELAH KANAN: GRAFIK STATUS KESEHATAN --}}
    <section>
        <h2 class="mb-3 text-lg font-bold text-[#542D3D]">
            Grafik Status Kesehatan
        </h2>

        <div class="{{ $panel }} space-y-5 p-4">

            {{-- Risiko Kehamilan --}}
            <div>
                <h3 class="mb-3 text-sm font-bold text-[#542D3D]">
                    Status Risiko Kehamilan
                </h3>

                @php
                    $warnaRisiko = ['#E99AB7', '#C9517E', '#542D3D'];
                @endphp

                <div class="space-y-3">
                    @foreach ($grafikRisikoIbu as $index => $item)
                        <div>
                            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-600">
                                    {{ $item['label'] }}
                                </span>

                                <span class="font-bold text-[#542D3D]">
                                    {{ $item['jumlah'] }}
                                    ({{ $item['persentase'] }}%)
                                </span>
                            </div>

                            <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                <div
                                    class="h-full rounded-full"
                                    style="width: {{ $item['persentase'] }}%; background-color: {{ $warnaRisiko[$index] }};"
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-[#F1D5E0]"></div>

            {{-- Status Stunting Anak --}}
            <div>
                <h3 class="mb-3 text-sm font-bold text-[#542D3D]">
                    Status Stunting Anak
                </h3>

                @php
                    $warnaStunting = [
                        '#E99AB7',
                        '#F0B56B',
                        '#C9517E',
                        '#542D3D',
                    ];
                @endphp

                <div class="space-y-3">
                    @foreach ($grafikStunting as $index => $item)
                        <div>
                            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-600">
                                    {{ $item['label'] }}
                                </span>

                                <span class="font-bold text-[#542D3D]">
                                    {{ $item['jumlah'] }}
                                    ({{ $item['persentase'] }}%)
                                </span>
                            </div>

                            <div class="h-2.5 overflow-hidden rounded-full bg-[#FCE7F0]">
                                <div
                                    class="h-full rounded-full"
                                    style="width: {{ $item['persentase'] }}%; background-color: {{ $warnaStunting[$index] }};"
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </section>

</div>

        </div>
    </section>

</div>


    </div>
@endsection