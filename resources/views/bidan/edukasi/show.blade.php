
@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
<div class="min-h-screen bg-white px-6 py-7 sm:px-8">
    {{-- Judul halaman --}}
    <div class="mb-7">
        <h1 class="text-2xl font-bold text-gray-900">
            Edukasi Kesehatan
        </h1>
        <p class="mt-1 text-xs text-gray-600">
            Edukasi Kesehatan
        </p>
    </div>

    {{-- Detail materi --}}
    <div class="rounded-xl border border-gray-200 bg-white px-5 py-5 shadow-sm sm:px-6">

        {{-- Kategori --}}
        <div class="mb-4">
            <span class="inline-block rounded-full bg-gray-200 px-4 py-1 text-[10px] font-medium text-gray-700">
                {{ $edukasi->kategori }}
            </span>
        </div>

        {{-- Judul materi --}}
        <h2 class="mb-3 text-base font-bold text-gray-900">
            {{ $edukasi->judul }}
        </h2>

        {{-- Isi materi --}}
        <div class="whitespace-pre-line text-sm leading-relaxed text-gray-800">
            {{ $edukasi->isi }}
        </div>

        {{-- Tombol --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">

            <a href="{{ route('bidan.edukasi.index') }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-medium text-gray-700 transition hover:bg-gray-100">
                Kembali
            </a>

            @if ($edukasi->file_materi)
                <a href="{{ route('bidan.edukasi.download', $edukasi->id_materi) }}"
                   class="rounded-lg bg-gray-200 px-4 py-2 text-xs font-medium text-gray-800 transition hover:bg-gray-300">
                    Unduh Materi PDF
                </a>
            @endif

        </div>
    </div>
</div>
@endsection
