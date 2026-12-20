@extends('layouts.app')

@section('title', 'Tambah Wilayah Kerja')

@section('content')
@php
    $terkunci = false;
    $listKecamatan = collect($kecamatans)->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kecamatan])->values();
    $kecamatanId = old('kecamatan_id');
    $puskesmasId = old('puskesmas_id');
    $desaAwal = old('desa', []);
    $teksWilayah = 'Pilih Kecamatan';
    $pemicu = 'flex w-full items-center justify-between gap-3 rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-left text-sm font-medium text-[#542D3D] outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40 disabled:cursor-not-allowed disabled:bg-slate-100';
@endphp
<div class="mx-auto w-full max-w-3xl space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Wilayah</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Kelola Wilayah / Tambah</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">Tambah Wilayah Kerja</h2>
            <p class="mt-0.5 text-sm text-slate-600">Pilih Puskesmas, lalu Desa/Kelurahan beserta RW-nya.</p>
        </div>

        <form id="formWilayah" action="{{ route('superadmin.wilayah-kerja.store') }}" method="POST" class="space-y-5 p-4 sm:p-6">
            @csrf
            

            @include('superadmin.wilayah.partials.form')
        </form>
    </div>
</div>

@endsection