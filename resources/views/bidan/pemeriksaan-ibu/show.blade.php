@extends('layouts.app')

@section('title', 'Detail Pemeriksaan Ibu Hamil')

@section('content')
@php
    // Halaman ini dibuka dari dua fitur:
    // - Data Ibu            (?dari=data-ibu)  -> "Data Ibu / Detail", Kembali ke Data Ibu
    // - Pemeriksaan Ibu Hamil (tanpa parameter) -> "Pemeriksaan / Detail", Kembali ke Pemeriksaan
    $dariDataIbu = request('dari') === 'data-ibu';

    $remahRoti = $dariDataIbu ? 'Data Ibu / Detail' : 'Pemeriksaan / Detail';

    $urlKembali = $dariDataIbu
        ? route('bidan.data-ibu.index')
        : route('bidan.pemeriksaan-ibu.index');
@endphp

<div class="mx-auto w-full max-w-6xl space-y-5">

    {{-- Judul + tombol Kembali (kanan atas) --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Detail {{ $ibu->user?->name ?? 'Ibu Hamil' }}
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-700">{{ $remahRoti }}</p>
        </div>

        <a href="{{ $urlKembali }}"
           class="inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
            Kembali
        </a>
    </div>

  @include('data-ibu.partials.detail-ibu', [
    'ibu' => $ibu,
    'riwayatPemeriksaanIbu' => $riwayatPemeriksaanIbu ?? collect(),
    'pemeriksaanIbuTerakhir' => $pemeriksaanTerakhir ?? null,
    'filterPeriode' => false,
    'base' => 'bidan',
    'dari' => $dariDataIbu ? 'data-ibu' : 'pemeriksaan',
])

</div>
@endsection