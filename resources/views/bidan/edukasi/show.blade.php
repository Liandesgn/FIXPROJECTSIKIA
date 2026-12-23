@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
<div class="mx-auto w-full max-w-4xl space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Edukasi Kesehatan</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Edukasi Kesehatan / Detail Materi</p>
    </div>

    <article class="overflow-hidden rounded-2xl border border-[#E99AB7]/70 bg-white shadow-sm">
        <header class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-5 sm:px-8 sm:py-6">
            <span class="inline-block max-w-full truncate rounded-full bg-white px-3 py-1 text-xs font-bold text-[#8E2059] ring-1 ring-[#E99AB7]">{{ $edukasi->kategori }}</span>
            <h2 class="mt-3 text-xl font-bold leading-snug text-[#542D3D] sm:text-2xl">{{ $edukasi->judul }}</h2>
            @if ($edukasi->created_at)
                <p class="mt-2 text-xs font-medium text-slate-600">Diunggah {{ $edukasi->created_at->format('d/m/Y') }}</p>
            @endif
        </header>

        <div class="px-5 py-6 sm:px-8">
            @if (filled($edukasi->ringkasan))
                <p class="mb-6 rounded-xl border border-[#E99AB7]/70 bg-[#FFF7FA] px-4 py-3 text-base font-medium leading-7 text-[#542D3D]">{{ $edukasi->ringkasan }}</p>
            @endif
            <div class="max-w-[68ch] whitespace-pre-line text-base leading-7 text-slate-700">{{ $edukasi->isi }}</div>
        </div>

        <footer class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#F1D5E0] bg-[#FFF7FA] px-5 py-4 sm:px-8">
            <a href="{{ route('bidan.edukasi.index') }}" class="sk-btn sk-btn-secondary sk-btn-kecil">Kembali</a>
            @if ($edukasi->file_materi)
                <a href="{{ route('bidan.edukasi.download', $edukasi->id_materi) }}" class="sk-btn sk-btn-primary sk-btn-kecil">Unduh Materi PDF</a>
            @endif
        </footer>
    </article>
</div>
@endsection