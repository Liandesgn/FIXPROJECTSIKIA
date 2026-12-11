@extends('layouts.app')

@section('title', 'Detail Status Gizi')

@section('content')
@php
    $tanggal = $pemeriksaan?->kegiatan?->tanggal ?? $pemeriksaan?->tgl_pemeriksaan;

    $formatAngka = fn ($nilai, $desimal = 1) => $nilai !== null
        ? number_format((float) $nilai, $desimal, ',', '.')
        : '-';

    $formatTanggal = fn ($nilai) => $nilai
        ? \Carbon\Carbon::parse($nilai)->format('d/m/Y')
        : '-';

    // Ringkasan pemeriksaan terakhir.
    $berat = $pemeriksaan?->berat_badan;
    $tinggi = $pemeriksaan?->tinggi_badan;

    $imunisasi = $pemeriksaan?->imunisasiAnak
        ? $pemeriksaan->imunisasiAnak
            ->map(fn ($item) => $item->jadwalImunisasi?->jenis_vaksin)
            ->filter()
            ->unique()
            ->implode(', ')
        : '';

    $vitamin = $pemeriksaan?->jadwalVitamin?->jenis_vitamin;

    $imunisasi = filled($imunisasi) ? $imunisasi : 'Belum diberikan';
    $vitamin = filled($vitamin) ? $vitamin : 'Belum diberikan';

    $labelStunting = match ($pemeriksaan?->status_stunting) {
        'normal' => 'Normal',
        'pendek' => 'Pendek (stunting)',
        'sangat_pendek' => 'Sangat Pendek (stunting)',
        default => 'Belum diperiksa',
    };

    $labelRisiko = match ($pemeriksaan?->tingkat_risiko) {
        'rendah' => 'Risiko Rendah',
        'sedang' => 'Risiko Sedang',
        'tinggi' => 'Risiko Tinggi',
        default => 'Belum diketahui',
    };

    $warnaStunting = match ($pemeriksaan?->status_stunting) {
        'normal' => 'bg-green-100 text-green-700',
        'pendek' => 'bg-orange-100 text-orange-700',
        'sangat_pendek' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $warnaRisiko = match ($pemeriksaan?->tingkat_risiko) {
        'rendah' => 'bg-green-100 text-green-700',
        'sedang' => 'bg-yellow-100 text-yellow-700',
        'tinggi' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $statusTersedia = $pemeriksaan
        && $pemeriksaan->z_score_tbu !== null
        && $pemeriksaan->status_stunting !== null;

    $median  = $pemeriksaan?->median_tbu;
    $sdMinus = $pemeriksaan?->sd_minus_1_tbu;
    $sdPlus  = $pemeriksaan?->sd_plus_1_tbu;
    $zScore  = $pemeriksaan?->z_score_tbu;

    $rumus = null;

    if ($statusTersedia && $tinggi !== null && $median !== null) {
        if ((float) $tinggi < (float) $median && $sdMinus !== null) {
            $rumus = '(' . $formatAngka($tinggi) . ' - ' . $formatAngka($median) . ') / ('
                . $formatAngka($median) . ' - ' . $formatAngka($sdMinus) . ') = ' . $formatAngka($zScore, 2);
        } elseif ((float) $tinggi >= (float) $median && $sdPlus !== null) {
            $rumus = '(' . $formatAngka($tinggi) . ' - ' . $formatAngka($median) . ') / ('
                . $formatAngka($sdPlus) . ' - ' . $formatAngka($median) . ') = ' . $formatAngka($zScore, 2);
        }
    }

    $saran = match ($pemeriksaan?->status_stunting) {
        'sangat_pendek' => 'Segera konsultasikan hasil pertumbuhan anak dengan bidan atau tenaga kesehatan untuk mendapatkan pemeriksaan dan tindak lanjut.',
        'pendek' => 'Konsultasikan hasil pertumbuhan anak dengan bidan dan lakukan pemantauan pertumbuhan secara berkala.',
        'normal' => 'Tetap jaga asupan gizi seimbang dan lakukan pemantauan pertumbuhan anak secara rutin.',
        default => 'Belum ada saran karena data pemeriksaan status gizi belum tersedia.',
    };

    $baris = [
        'Pemeriksaan terakhir' => $formatTanggal($tanggal),
        'Umur / TB' => ($pemeriksaan?->umur_bulan ?? '-') . ' bulan / ' . $formatAngka($tinggi) . ' cm',
        'Median / -1 SD (tabel standar)' => $formatAngka($median) . ' / ' . $formatAngka($sdMinus) . ' cm',
        'Rumus Z-score' => $rumus ?? 'Data rumus belum lengkap.',
        'Saran' => $saran,
    ];

    $kembaliDiAtas = ($base ?? 'admin') !== 'ibu';

    // Konteks asal (khusus Bidan): dari fitur Posyandu atau dari Data Anak
    $dariPosyandu = ($base ?? 'admin') === 'bidan' && request('dari') === 'posyandu';

    $remahRoti = $dariPosyandu ? 'Posyandu Anak' : 'Data Anak';

    $urlKembali = route($base . '.data-anak.show', $anak) . ($dariPosyandu ? '?dari=posyandu' : '');

    $btnKembali = 'inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
@endphp

<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul halaman --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Detail Status Gizi
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-600">
                {{ $remahRoti }} / Detail / Detail Status
            </p>
        </div>

        @if ($kembaliDiAtas)
            <a href="{{ $urlKembali }}" class="{{ $btnKembali }}">
                Kembali
            </a>
        @endif
    </div>

    {{-- Satu form detail status anak --}}
    <section class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">

        {{-- Header form --}}
        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-4">
            <h2 class="text-base font-bold text-[#542D3D]">
                Detail Status – {{ $anak->nama_anak }} 
            </h2>
        </div>

        {{-- Ringkasan pemeriksaan --}}
        <div class="px-5 pt-5">
            <h3 class="mb-2 text-sm font-bold text-[#C9517E]">
                Ringkasan Pemeriksaan
            </h3>

            <dl class="divide-y divide-[#F7E6ED]">
                @foreach ([
                    'Berat Badan' => $formatAngka($berat) . ' kg',
                    'Tinggi Badan' => $formatAngka($tinggi) . ' cm',
                    'Pengukuran Terakhir' => $formatTanggal($tanggal),
                    'Imunisasi' => $imunisasi,
                    'Pemberian Vitamin' => $vitamin,
                ] as $label => $nilai)
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-semibold text-slate-600">
                            {{ $label }}
                        </dt>
                        <dd class="break-words text-sm font-semibold text-[#542D3D]">
                            {{ $nilai }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Status gizi --}}
        <div class="border-t border-[#F1D5E0] px-5 pt-5">
            <h3 class="mb-3 text-sm font-bold text-[#C9517E]">
                Status Gizi Anak
            </h3>

            @if ($statusTersedia)
                <div class="mb-4 flex flex-wrap gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $warnaStunting }}">
                        {{ $labelStunting }}
                    </span>

                    @if ($pemeriksaan->tingkat_risiko)
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $warnaRisiko }}">
                            {{ $labelRisiko }}
                        </span>
                    @endif
                </div>

                <dl class="divide-y divide-[#F7E6ED]">
                    @foreach ($baris as $label => $nilai)
                        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[210px_1fr] sm:gap-4">
                            <dt class="text-sm font-semibold text-slate-600">
                                {{ $label }}
                            </dt>
                            <dd class="break-words text-sm font-semibold text-[#542D3D]">
                                {{ $nilai }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <div class="py-8 text-center">
                    <p class="text-sm font-semibold text-slate-600">
                        Belum ada data status gizi anak.
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Detail status akan ditampilkan setelah hasil pemeriksaan tersimpan.
                    </p>
                </div>
            @endif
        </div>

        <div class="px-5 pb-5"></div>
    </section>

    {{-- Tombol kembali untuk Ibu --}}
    @unless ($kembaliDiAtas)
        <div class="flex justify-end pb-3">
            <a href="{{ $urlKembali }}" class="{{ $btnKembali }}">
                Kembali
            </a>
        </div>
    @endunless

</div>
@endsection