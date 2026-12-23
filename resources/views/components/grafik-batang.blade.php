{{-- MILIK: SemuaRole | salin ke: resources/views/components/grafik-batang.blade.php --}}
@props([
    'judul',
    'deskripsi' => null,
    'labels' => [],
    'series' => [],
    'satuan' => null,
])

@php
    $j = strtolower($judul);
    $kelompok = str_contains($j, 'perbandingan') ? null : (str_contains($j, 'anak') ? 'anak' : (str_contains($j, 'ibu') ? 'ibu' : null));
    $aksen = ['ibu' => '#C9517E', 'anak' => '#2F8C87'][$kelompok] ?? '#7C6A9E';

    $pilihWarna = function (string $nama, int $i) use ($aksen) {
        $n = strtolower($nama);

        return match (true) {
            str_contains($n, 'sangat')   => '#7F2222',
            str_contains($n, 'tinggi')   => '#B23A36',
            str_contains($n, 'pendek')   => '#D9772E',
            str_contains($n, 'waspada'),
            str_contains($n, 'sedang')   => '#F2BC4B',
            str_contains($n, 'rendah'),
            str_contains($n, 'normal')   => '#3E8E5E',
            str_contains($n, 'kegiatan') => '#7C6A9E',
            str_contains($n, 'ibu')      => '#C9517E',
            str_contains($n, 'anak')     => '#2F8C87',
            default                      => $aksen,
        };
    };

    $labels = collect($labels)->values()->all();

    $seri = collect($series)->values()->map(fn ($s, $i) => [
        'nama'   => $s['nama'] ?? '',
        'values' => collect($s['values'] ?? [])->values()->map(fn ($v) => (int) $v)->all(),
        'warna'  => $s['warna'] ?? $pilihWarna((string) ($s['nama'] ?? ''), $i),
    ])->all();

    $maks        = max(1, collect($seri)->map(fn ($s) => collect($s['values'])->max() ?? 0)->max() ?? 0);
    $jumlahSeri  = max(1, count($seri));
    $atas        = max(4, (int) (ceil($maks / 4) * 4));
    $garis       = [$atas, $atas * 3 / 4, $atas / 2, $atas / 4, 0];
    $tinggi      = 190;
    $lebarBatang = $jumlahSeri >= 4 ? 22 : 28;
    $lebarGrup   = max(84, $jumlahSeri * ($lebarBatang + 6) + 24);
    $lebarTotal  = count($labels) * $lebarGrup;
@endphp

<section {{ $attributes->class('h-full min-w-0 overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm') }}>
    <header class="border-b border-[#F7E6ED] px-4 py-3.5 sm:px-5" style="border-top: 4px solid {{ $aksen }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-[#542D3D] sm:text-base">{{ $judul }}</h2>
            @if ($kelompok)
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold text-white" style="background: {{ $aksen }}">{{ $kelompok === 'ibu' ? 'Ibu hamil' : 'Anak' }}</span>
            @endif
        </div>
        @if ($deskripsi)
            <p class="mt-0.5 text-xs text-slate-500">{{ $deskripsi }}</p>
        @endif
    </header>

    <div class="p-4 sm:p-5">
        @if (count($seri) > 1)
            <ul class="mb-4 flex flex-wrap gap-x-4 gap-y-1.5 text-xs font-medium text-slate-600">
                @foreach ($seri as $s)
                    <li class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $s['warna'] }}"></span>{{ $s['nama'] }}
                    </li>
                @endforeach
            </ul>
        @endif

        @if (count($labels) === 0)
            <p class="py-8 text-center text-sm text-slate-400">Data grafik belum tersedia.</p>
        @else
            <div class="flex" role="img" aria-label="{{ $judul }}">
                <div class="relative mt-6 w-9 shrink-0 text-[11px] text-slate-400" style="height: {{ $tinggi }}px">
                    @foreach ($garis as $g)
                        <span class="absolute right-1.5 translate-y-1/2" style="bottom: {{ round($g / $atas * 100, 2) }}%">{{ (int) $g }}</span>
                    @endforeach
                </div>

                <div class="min-w-0 flex-1 overflow-x-auto pb-1">
                    <div style="min-width: {{ $lebarTotal }}px">
                        <div class="relative mt-6 border-b border-[#E8CBD7]" style="height: {{ $tinggi }}px">
                            @foreach ($garis as $g)
                                @if ($g > 0)
                                    <div class="absolute inset-x-0 border-t border-dashed border-[#F5E3EA]" style="bottom: {{ round($g / $atas * 100, 2) }}%"></div>
                                @endif
                            @endforeach

                            <div class="absolute inset-0 flex">
                                @foreach ($labels as $i => $label)
                                    <div class="flex flex-1 items-end justify-center gap-1 px-1">
                                        @foreach ($seri as $s)
                                            @php
                                                $v = (int) ($s['values'][$i] ?? 0);
                                                $h = $v > 0 ? max(4, (int) round($v / $atas * $tinggi)) : 0;
                                            @endphp
                                            <div class="group flex flex-col items-center justify-end" style="width: {{ $lebarBatang }}px"
                                                 title="{{ $label }} - {{ $s['nama'] }}: {{ $v }}{{ $satuan ? ' ' . $satuan : '' }}">
                                                <span class="mb-1 text-[11px] font-semibold leading-none {{ $v > 0 ? 'text-[#542D3D]' : 'text-slate-300' }}">{{ $v }}</span>
                                                <div class="w-full rounded-t-lg transition group-hover:opacity-75" style="height: {{ $h }}px; background: {{ $s['warna'] }}"></div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex pt-2.5">
                            @foreach ($labels as $label)
                                <div class="flex-1 break-words px-1 text-center text-xs font-medium leading-tight text-slate-600">{{ $label }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>