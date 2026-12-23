@props([
    'titik' => [], 'median' => [], 'xTicks' => [], 'xMin' => 0, 'xMax' => 1,
    'xTitle' => '', 'yTitle' => '', 'satuan' => '', 'warna' => '#C9517E',
    'mulaiDariNol' => false, 'labelHasil' => 'Hasil pengukuran',
    'labelMedian' => 'Kurva standar WHO', 'legendaTitik' => [], 'aria' => 'Grafik',
])

@php
    $data   = collect($titik)->sortBy('x')->values();
    $jumlah = $data->count();
    $akhir  = $data->last();
    $fmt    = fn ($v) => number_format((float) $v, 1, ',', '.');

    // Ujung sumbu X (usia)
    $batasX = max($xMax, $data->max('x') ?? 0, 1);
    $stepX  = collect([1, 2, 3, 4, 5, 6, 10, 12])->first(fn ($s) => $batasX / $s <= 12) ?? 24;
    $ujungX = ceil($batasX / $stepX) * $stepX;

    $acuan = collect($median)
        ->filter(fn ($m) => $m['y'] !== null && $m['x'] >= 0 && $m['x'] <= $ujungX)
        ->sortBy('x')->values();

    // Ujung sumbu Y (hasil ukur), selalu mulai dari 0
    $batasY = max($data->max('y') ?? 0, $acuan->max('y') ?? 0, 1) * 1.1;
    $mag    = 10 ** floor(log10($batasY / 6));
    $res    = $batasY / 6 / $mag;
    $stepY  = $mag * ($res <= 1 ? 1 : ($res <= 2 ? 2 : ($res <= 5 ? 5 : 10)));
    $ujungY = ceil($batasY / $stepY) * $stepY;

    $sx = fn ($v) => round(34 + ($v / $ujungX) * 310, 1);
    $sy = fn ($v) => round(210 - ($v / $ujungY) * 190, 1);
    $garis = fn ($d) => $d->map(fn ($t) => $sx($t['x']) . ',' . $sy($t['y']))->implode(' ');
@endphp

<div class="mx-auto w-full max-w-md">
    @if ($akhir)
        <p class="text-sm font-semibold text-[#542D3D]">
            Hasil terakhir: <b class="text-lg">{{ $fmt($akhir['y']) }} {{ $satuan }}</b>
        </p>
    @else
        <p class="text-sm text-[#542D3D]">Belum ada data pemeriksaan.</p>
    @endif

    <p class="mt-2 text-xs font-bold text-[#542D3D]">↑ {{ $yTitle }}</p>

    <svg viewBox="0 0 360 228" class="block h-auto w-full" role="img" aria-label="{{ $aria }}">
        {{-- Kotak-kotak dan angka sumbu Y --}}
        @for ($i = 1; $i <= round($ujungY / $stepY); $i++)
            @php $v = $i * $stepY; @endphp
            <line x1="34" x2="344" y1="{{ $sy($v) }}" y2="{{ $sy($v) }}" stroke="#F1D5E0"/>
            <text x="28" y="{{ $sy($v) + 3 }}" font-size="10" text-anchor="end" fill="#475569">{{ round($v, 1) }}</text>
        @endfor

        {{-- Kotak-kotak dan angka sumbu X --}}
        @for ($i = 1; $i <= round($ujungX / $stepX); $i++)
            @php $v = $i * $stepX; @endphp
            <line x1="{{ $sx($v) }}" x2="{{ $sx($v) }}" y1="20" y2="210" stroke="#F8E4EC"/>
            <text x="{{ $sx($v) }}" y="223" font-size="10" text-anchor="middle" fill="#475569">{{ $v }}</text>
        @endfor

        {{-- Satu angka 0 di pojok --}}
        <text x="28" y="221" font-size="10" text-anchor="end" fill="#475569">0</text>

        {{-- Sumbu dengan ujung panah --}}
        <path d="M34 10V210H354M30 16l4-6 4 6M348 206l6 4-6 4" fill="none" stroke="#542D3D" stroke-width="1.5"/>

        @if ($acuan->count() > 1)
            <polyline points="{{ $garis($acuan) }}" fill="none" stroke="#187A68" stroke-width="1.5" stroke-dasharray="5 4"/>
        @endif

        @if ($jumlah > 1)
            <polyline points="{{ $garis($data) }}" fill="none" stroke="{{ $warna }}" stroke-width="2.5" stroke-linejoin="round"/>
        @endif

        @foreach ($data as $t)
            <circle cx="{{ $sx($t['x']) }}" cy="{{ $sy($t['y']) }}" r="4" fill="{{ $t['warna'] ?? $warna }}" stroke="white" stroke-width="1.5">
                <title>{{ $t['tooltip'] ?? $fmt($t['y']) . ' ' . $satuan }}</title>
            </circle>
            @if ($jumlah <= 5 || $loop->first || $loop->last)
                <text x="{{ $sx($t['x']) }}" y="{{ $sy($t['y']) - 8 }}" font-size="10" font-weight="700" text-anchor="middle" fill="#542D3D" stroke="white" stroke-width="3" paint-order="stroke">{{ $fmt($t['y']) }}</text>
            @endif
        @endforeach
    </svg>

    <p class="text-center text-xs font-bold text-[#542D3D]">{{ $xTitle }} →</p>

    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-700">
        <span class="inline-flex items-center gap-1"><span class="w-4 border-t-2" style="border-color: {{ $warna }}"></span>{{ $labelHasil }}</span>
        @if ($acuan->count() > 1)
            <span class="inline-flex items-center gap-1"><span class="w-4 border-t-2 border-dashed border-[#187A68]"></span>{{ $labelMedian }}</span>
        @endif
        @foreach ($legendaTitik as $lg)
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" style="background: {{ $lg['warna'] }}"></span>{{ $lg['teks'] }}</span>
        @endforeach
    </div>
</div>