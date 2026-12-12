@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul halaman --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Edukasi Kesehatan
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Edukasi Kesehatan / Detail Materi
        </p>
    </div>

    {{-- Detail materi --}}
    <article class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        {{-- Header materi --}}
        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-5 sm:px-6">
            <span class="inline-block max-w-full truncate rounded-full bg-white px-3 py-1 text-xs font-bold text-[#A83E68] ring-1 ring-[#E99AB7]">
                {{ $edukasi->kategori }}
            </span>

            <h2 class="mt-3 text-xl font-bold leading-snug text-[#542D3D] sm:text-2xl">
                {{ $edukasi->judul }}
            </h2>

            @if ($edukasi->created_at)
                <p class="mt-2 text-xs font-medium text-slate-500">
                    Diunggah {{ $edukasi->created_at->format('d/m/Y') }}
                </p>
            @endif
        </div>

        {{-- Isi materi --}}
        <div class="space-y-4 px-5 py-5 sm:px-6">

            @if (filled($edukasi->ringkasan))
                <p class="rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] px-4 py-3 text-sm font-medium leading-relaxed text-[#542D3D]">
                    {{ $edukasi->ringkasan }}
                </p>
            @endif

            <div class="whitespace-pre-line text-base leading-relaxed text-slate-700">
                {{ $edukasi->isi }}
            </div>
        </div>

        {{-- Tombol --}}
        <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">

            <a href="{{ route('bidan.edukasi.index') }}"
               class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 sm:w-auto">
                Kembali
            </a>

            @if ($edukasi->file_materi)
                <a href="{{ route('bidan.edukasi.download', $edukasi->id_materi) }}"
                   class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:w-auto">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/>
                    </svg>
                    Unduh Materi PDF
                </a>
            @endif
        </div>

    </article>
</div>
@endsection