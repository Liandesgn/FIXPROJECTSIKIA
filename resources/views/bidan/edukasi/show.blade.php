@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul halaman --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Edukasi Kesehatan</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Edukasi Kesehatan</p>
    </div>

    {{-- Detail materi --}}
    <article class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        {{-- Kepala: kategori dan judul --}}
        <header class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-4 sm:px-6">
            <span class="inline-flex max-w-full rounded-full bg-white px-3 py-1 text-xs font-bold text-[#C9517E] ring-1 ring-[#E99AB7]">
                <span class="truncate">{{ $edukasi->kategori }}</span>
            </span>

            <h2 class="mt-3 break-words text-lg font-bold leading-snug text-[#542D3D] sm:text-xl">
                {{ $edukasi->judul }}
            </h2>
        </header>

        {{-- Isi materi --}}
        <div class="whitespace-pre-line break-words px-5 py-5 text-sm leading-relaxed text-slate-700 sm:px-6 sm:text-base sm:leading-7">
            {{ $edukasi->isi }}
        </div>

        {{-- Tombol --}}
        <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">

            <a href="{{ route('bidan.edukasi.index') }}"
               class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 sm:w-auto">
                Kembali
            </a>

            @if ($edukasi->file_materi)
                <a href="{{ route('bidan.edukasi.download', $edukasi->id_materi) }}"
                   class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 sm:w-auto">
                    Unduh Materi PDF
                </a>
            @endif

        </div>
    </article>

</div>
@endsection