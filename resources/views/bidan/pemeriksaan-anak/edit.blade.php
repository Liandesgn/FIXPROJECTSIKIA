@extends('layouts.app')

@section('title', 'Edit Pemeriksaan Posyandu')

@section('content')
@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $errorFieldClass = 'mt-1.5 w-full rounded-xl border border-red-400 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-red-500 focus:ring-4 focus:ring-red-200';
    $lockedClass = 'mt-1.5 w-full cursor-not-allowed rounded-xl border border-[#F1D5E0] bg-slate-100 px-3.5 py-2.5 text-sm font-semibold text-slate-700 outline-none';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $errorClass = 'mt-1 text-xs font-medium text-red-600';

    $aksi = $pemeriksaan->bidan_id ? 'Edit' : 'Input';
@endphp

<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            {{ $aksi }} Vaksin dan Vitamin
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Posyandu / {{ $aksi }}</p>
    </div>

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <div class="flex items-center gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
            </svg>
            Data belum valid. Mohon perbaiki isian yang ditandai.
        </div>
    @endif

    {{-- Form utama --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md">

            <form action="{{ route('bidan.data-posyandu.pemeriksaan.update', [
                'kegiatan' => $kegiatan->id,
                'anak' => $anak->id,
                'pemeriksaan' => $pemeriksaan->id,
            ]) }}"
              method="POST"
              class="space-y-5 p-4 sm:p-6">

            @csrf
            @method('PUT')

            {{-- Informasi anak --}}
            <div class="border-b border-[#F1D5E0] pb-4 text-sm text-slate-700">
                <span class="font-semibold text-slate-600">Anak :</span>
                <span class="ml-1 font-bold text-[#542D3D]">{{ $anak->nama_anak }}</span>
                <span class="mx-1.5 text-slate-400">-</span>
                <span class="font-bold text-[#542D3D]">{{ $umurBulan }} bulan</span>
                <span class="mx-1.5 text-slate-400">-</span>
                <span class="font-semibold text-slate-600">Ibu:</span>
                <span class="ml-1 font-bold text-[#542D3D]">{{ $anak->ibu?->user?->name ?? '-' }}</span>
                <span class="mx-3 text-[#E99AB7]">|</span>
                <span class="font-semibold text-slate-600">Jenis Kegiatan :</span>
                <span class="ml-1 font-bold uppercase text-[#542D3D]">{{ $kegiatan?->jenis_kegiatan ?? '-' }}</span>
            </div>

            {{-- Data pengukuran dari Kader: hanya dapat dilihat --}}
            <div>
                <p class="mb-3 text-sm font-medium text-slate-600">Hasil pengukuran oleh Kader (tidak dapat diubah)</p>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        'Tanggal Pemeriksaan' => $pemeriksaan->tgl_pemeriksaan?->format('d/m/Y'),
                        'Berat Badan (kg)' => $pemeriksaan->berat_badan,
                        'Tinggi Badan (cm)' => $pemeriksaan->tinggi_badan,
                        'Lingkar Kepala (cm)' => $pemeriksaan->lingkar_kepala,
                        'LILA (cm)' => $pemeriksaan->lila,
                        'Catatan' => $pemeriksaan->catatan,
                    ] as $label => $nilai)
                        <div>
                            <span class="{{ $labelClass }}">{{ $label }}</span>
                            <input type="text" value="{{ $nilai ?? '-' }}" disabled class="{{ $lockedClass }}">
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Imunisasi --}}
            <div class="border-t border-[#F1D5E0] pt-5">
                @include('bidan.pemeriksaan-anak.partials.imunisasi')
            </div>

            {{-- Vitamin --}}
            <div class="border-t border-[#F1D5E0] pt-5">
                @include('bidan.pemeriksaan-anak.partials.vitamin')
            </div>

            {{-- Tombol aksi --}}
            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">

                <a
                    href="{{ route('bidan.data-posyandu.index', ['kegiatan' => $kegiatan->id]) }}"
                    class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 sm:w-auto"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 sm:w-auto"
                >
                    Simpan
                </button>

            </div>
        </form>
    </div>
</div>
@endsection