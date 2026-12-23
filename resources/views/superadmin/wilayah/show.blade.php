@extends('layouts.app')

@section('title', 'Detail Wilayah')

@section('content')
@php
    $namaPuskesmas = 'Puskesmas ' . preg_replace('/^(Puskesmas\s*)+/i', '', trim($puskesmas->nama_puskesmas));

    // "Kelurahan Ngipik" / "Desa X", awalan tidak diulang
    $namaDesa = function ($desa) {
        $nama  = preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim($desa?->nama_kelurahan_desa ?? '-'));
        $jenis = ucfirst(strtolower(trim($desa?->jenis ?? '')));

        return trim($jenis . ' ' . $nama);
    };

    $panah = '<path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/>';
    $lencana = 'ml-auto shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold';
    $kepala = 'flex cursor-pointer list-none items-center gap-3 px-4 transition hover:bg-[#FCE7F0]/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#C9517E] [&::-webkit-details-marker]:hidden';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <h1 class="break-words text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">{{ $namaPuskesmas }}</h1>
            <p class="mt-1 text-sm font-medium text-slate-700">Data Master / Kelola Wilayah / Detail Wilayah</p>
        </div>

        <div class="flex shrink-0 justify-end gap-2.5">
            <a href="{{ route('superadmin.wilayah-kerja.index') }}" class="sk-btn sk-btn-secondary sk-btn-kecil">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6"/></svg>
                Kembali
            </a>

            <a href="{{ route('superadmin.wilayah-kerja.edit', $puskesmas) }}" class="sk-btn sk-btn-edit sk-btn-kecil">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L19 9a2.1 2.1 0 0 0-4-4L4 16v4Zm9.5-13.5 4 4"/></svg>
                Edit
            </a>
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($daftarWilayah as $daftarRw)
            <details class="group/desa overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm open:border-[#E99AB7]" @if ($loop->first) open @endif>
                <summary class="{{ $kepala }} py-3.5 group-open/desa:bg-[#FCE7F0]">
                    <svg class="h-4 w-4 shrink-0 text-[#C9517E] transition-transform group-open/desa:rotate-90 motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">{!! $panah !!}</svg>
                    <span class="min-w-0 break-words font-bold text-[#542D3D]">{{ $namaDesa($daftarRw->first()->kelurahanDesa) }}</span>
                    <span class="{{ $lencana }} bg-[#C9517E] text-white">{{ $daftarRw->filter(fn ($w) => $w->rw)->count() }} RW</span>
                </summary>

                <div class="space-y-2 border-t border-[#F1D5E0] p-2 sm:p-3">
                    @foreach ($daftarRw->filter(fn ($w) => $w->rw)->sortBy(fn ($w) => (int) $w->rw->nomor_rw) as $wilayah)
                        <details class="group/rw overflow-hidden rounded-xl border border-[#F1D5E0]" @if ($loop->parent->first && $loop->first) open @endif>
                            <summary class="{{ $kepala }} py-2.5 group-open/rw:bg-[#FFF7FA]">
                                <svg class="h-4 w-4 shrink-0 text-[#C9517E] transition-transform group-open/rw:rotate-90 motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">{!! $panah !!}</svg>
                                <span class="text-sm font-bold text-[#542D3D]">RW {{ $wilayah->rw->nomor_rw }}</span>
                                <span class="{{ $lencana }} bg-[#FCE7F0] text-[#C9517E]">{{ $wilayah->rw->rt->count() }} RT</span>
                            </summary>

                            <ul class="divide-y divide-[#F7E6ED] border-t border-[#F1D5E0] pl-11 pr-4">
                                @forelse ($wilayah->rw->rt->sortBy(fn ($rt) => (int) $rt->nomor_rt) as $rt)
                                    <li class="py-2 text-sm font-medium text-slate-700">RT {{ $rt->nomor_rt }}</li>
                                @empty
                                    <li class="py-2 text-sm text-slate-500">Belum ada RT.</li>
                                @endforelse
                            </ul>
                        </details>
                    @endforeach
                </div>
            </details>
        @empty
            <p class="rounded-2xl border border-[#F1D5E0] bg-white px-4 py-10 text-center text-sm font-medium text-[#542D3D]">
                Belum ada wilayah yang terdaftar.
            </p>
        @endforelse
    </div>
</div>
@endsection