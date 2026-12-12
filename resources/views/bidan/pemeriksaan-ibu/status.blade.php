@extends('layouts.app')

@section('title', 'Detail Status Kehamilan')

@section('content')
@php
    $tingkatRisiko = strtolower($pemeriksaan->tingkat_risiko ?? '');

    $tinggi = $tingkatRisiko === 'tinggi';
    $sedang = $tingkatRisiko === 'sedang';

    $labelRisiko = $tinggi
        ? 'Tinggi'
        : ($sedang ? 'Sedang' : ($tingkatRisiko === 'rendah' ? 'Rendah' : 'Belum Diklasifikasikan'));

    $warnaRisiko = $tinggi
        ? 'bg-red-100 text-red-700'
        : ($sedang
            ? 'bg-amber-100 text-amber-700'
            : ($tingkatRisiko === 'rendah' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600'));

    $faktorRisiko = collect(explode(';', $pemeriksaan->faktor_risiko ?? ''))
        ->map(fn ($faktor) => trim($faktor))
        ->filter()
        ->values();

    $jumlahFaktor = $faktorRisiko->count();

    $teksFaktor = $faktorRisiko->isNotEmpty()
        ? $faktorRisiko->implode(', ')
        : 'Tidak ada faktor risiko yang tercatat.';

    $formatTanggal = fn ($tanggal) => $tanggal
        ? \Carbon\Carbon::parse($tanggal)->format('d/m/Y')
        : '-';

    $namaIbu = $ibu->user?->name ?? 'Ibu';

    // Menentukan asal halaman.
    $base = $base ?? 'bidan';
    $dariDataIbu = request('dari') === 'data-ibu';

    if ($base === 'admin') {
        $remahRoti = 'Data Master / Data Ibu / Detail / Detail Status';
        $urlKembali = route('admin.data-ibu.show', $ibu->id);
    } else {
        $remahRoti = $dariDataIbu
            ? 'Data Ibu / Detail / Detail Status'
            : 'Pemeriksaan / Detail / Detail Status';

        $urlKembali = route('bidan.pemeriksaan-ibu.show', $ibu->id)
            . ($dariDataIbu ? '?dari=data-ibu' : '');
    }

    // Isian yang sama dengan kartu Status Kehamilan.
    $usiaKehamilanTeks = $ibu->usia_kehamilan_sekarang !== null
        ? $ibu->usia_kehamilan_sekarang . ' minggu'
        : '0 minggu';

    $hplTeks = $formatTanggal($ibu->hpl);

    if (str_contains(strtolower($teksFaktor), 'preeklampsia')) {
        $aturan = 'Preeklampsia → otomatis risiko Tinggi';
    } elseif ($tinggi) {
        $aturan = 'Faktor risiko yang ditemukan → klasifikasi risiko Tinggi';
    } elseif ($sedang) {
        $aturan = 'Faktor risiko yang ditemukan → klasifikasi risiko Sedang';
    } elseif ($tingkatRisiko === 'rendah') {
        $aturan = 'Tidak ditemukan faktor risiko berat → klasifikasi risiko Rendah';
    } else {
        $aturan = 'Belum ada aturan klasifikasi yang tersedia.';
    }

    $saran = $tinggi
        ? 'Segera hubungi Bidan / datang ke Puskesmas'
        : ($sedang
            ? 'Konsultasikan hasil pemeriksaan kepada Bidan'
            : ($tingkatRisiko === 'rendah'
                ? 'Lanjutkan pemeriksaan kehamilan secara rutin'
                : 'Lakukan pemeriksaan lebih lanjut kepada Bidan'));

    $baris = [
        'Usia Kehamilan'       => $usiaKehamilanTeks,
        'HPL'                  => $hplTeks,
        'Tingkat Risiko'       => $labelRisiko,
        'Penyebab'             => $teksFaktor,
        'Pemeriksaan terakhir' => $formatTanggal($pemeriksaan->tgl_pemeriksaan),
        'Faktor Risiko'        => $teksFaktor,
        'Aturan'               => $aturan,
        'Saran'                => $saran,
    ];
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul + tombol Kembali (kanan atas) --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Detail Status {{ $namaIbu }}
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-700">
                {{ $remahRoti }}
            </p>
        </div>

        <a href="{{ $urlKembali }}"
           class="inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
            Kembali
        </a>
    </div>

    {{-- Kartu status risiko --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">
        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-4 sm:px-6">
            <h2 class="text-lg font-bold text-[#542D3D]">
                Status Risiko Kehamilan - {{ $namaIbu }}
            </h2>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex min-w-[6.5rem] justify-center rounded-full px-4 py-1 text-xs font-bold {{ $warnaRisiko }}">
                    {{ $labelRisiko }}
                </span>

                <span class="inline-flex rounded-full bg-white px-4 py-1 text-xs font-bold text-[#542D3D] ring-1 ring-[#E99AB7]">
                    Skor {{ $pemeriksaan->skor_risiko ?? 0 }} • {{ $jumlahFaktor }} faktor
                </span>
            </div>
        </div>

        <dl class="divide-y divide-[#F7E6ED] px-5 sm:px-6">
            @foreach ($baris as $label => $nilai)
                <div class="grid grid-cols-1 gap-1 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
                    <dt class="font-semibold text-slate-600">{{ $label }}</dt>
                    <dd class="break-words font-bold text-[#542D3D]">
                        @if ($label === 'Tingkat Risiko')
                            <span class="inline-flex rounded-full px-3 py-0.5 text-xs font-bold {{ $warnaRisiko }}">{{ $nilai }}</span>
                        @else
                            {{ $nilai }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

</div>
@endsection