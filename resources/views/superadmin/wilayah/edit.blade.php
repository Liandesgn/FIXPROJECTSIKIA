@extends('layouts.app')

@section('title', 'Edit Wilayah Kerja')

@section('content')
@php
    $terkunci = true;
    $listKecamatan = [];
    $kecamatanId = $puskesmas->kecamatan_id;
    $puskesmasId = $puskesmas->id;
    $desaAwal = old('desa', collect($wilayahTerdaftar)->groupBy('kelurahan_desa_id')
        ->map(fn ($baris, $id) => ['kelurahan_desa_id' => $id, 'rw_ids' => $baris->pluck('rw_id')->filter()->values()])
        ->values());
    $teksWilayah = ($puskesmas->kecamatan?->nama_kecamatan ?? '-') . ' - ' . $puskesmas->nama_puskesmas;
    $pemicu = 'flex w-full items-center justify-between gap-3 rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-left text-sm font-medium text-[#542D3D] outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40 disabled:cursor-not-allowed disabled:bg-slate-100';
@endphp
<div class="mx-auto w-full max-w-3xl space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Wilayah</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Kelola Wilayah / Edit</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">Edit Wilayah Kerja</h2>
            <p class="mt-0.5 text-sm text-slate-600">Pilih Puskesmas, lalu Desa/Kelurahan beserta RW-nya.</p>
        </div>

        <form id="formWilayah" action="{{ route('superadmin.wilayah-kerja.update', $puskesmas) }}" method="POST" class="space-y-5 p-4 sm:p-6">
            @csrf
            @method('PUT')

            @include('superadmin.wilayah.partials.form')
        </form>
    </div>
</div>

@endsection