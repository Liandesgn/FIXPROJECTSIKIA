
@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
<div class="min-h-screen bg-[#FFF7FA] px-6 py-7 sm:px-8">

    {{-- Judul halaman --}}
    <div class="mb-7">
        <h1 class="text-2xl font-bold text-[#542D3D]">
            Edukasi Kesehatan
        </h1>

        <p class="mt-1 text-xs text-[#946477]">
            Detail materi edukasi kesehatan
        </p>
    </div>

    {{-- Detail materi --}}
    <div class="rounded-xl border border-[#F1D5E0] bg-white px-5 py-5 shadow-sm sm:px-6">

        {{-- Kategori --}}
        <div class="mb-4">
            <span class="inline-block rounded-full border border-[#F1D5E0] bg-[#FCE7F0] px-4 py-1 text-[10px] font-semibold text-[#9D4568]">
                {{ $edukasi->kategori }}
            </span>
        </div>

        {{-- Judul materi --}}
        <h2 class="mb-3 text-base font-bold text-[#542D3D]">
            {{ $edukasi->judul }}
        </h2>

        {{-- Isi materi --}}
        <div class="whitespace-pre-line text-sm leading-relaxed text-[#6F5261]">
            {{ $edukasi->isi }}
        </div>

        {{-- Tombol --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#F7E6ED] pt-5">

            <a href="{{ route('admin.edukasi.index') }}"
               class="rounded-lg border border-[#E99AB7] bg-white px-4 py-2 text-xs font-semibold text-[#9D4568] transition hover:bg-[#FCE7F0]">
                Kembali
            </a>

            @if ($edukasi->file_materi)
                <a href="{{ route('admin.edukasi.download', $edukasi->id_materi) }}"
                   class="rounded-lg bg-[#C9517E] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#B7436D] focus:outline-none focus:ring-2 focus:ring-[#E99AB7] focus:ring-offset-1">
                    Unduh Materi PDF
                </a>
            @endif

        </div>
    </div>
</div>
@endsection
