@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
@php
    if (method_exists($edukasis, 'appends')) {
        $edukasis->appends(request()->query());
    }

    $sedangMencari = request()->filled('keyword') || request()->filled('kategori');

    $inputClass = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Edukasi Kesehatan</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Edukasi Kesehatan</p>
    </div>

    {{-- Pencarian dan filter kategori --}}
    <div class="rounded-2xl border border-[#E99AB7] bg-[#FCE7F0] p-3 shadow-sm sm:p-4">
        <form action="{{ route('bidan.edukasi.index') }}" method="GET"
              class="flex flex-col gap-3 sm:flex-row sm:items-center">

            <div class="relative flex-1">
                <label for="keyword" class="sr-only">Cari materi edukasi</label>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                <input id="keyword" type="search" name="keyword" value="{{ request('keyword') }}" autocomplete="off"
                       placeholder="Cari materi edukasi" class="{{ $inputClass }} pl-11">
            </div>

            <div class="sm:w-64">
                <label for="kategori" class="sr-only">Filter kategori</label>
                <select id="kategori" name="kategori" onchange="this.form.submit()" class="{{ $inputClass }}">
                    <option value="">Semua kategori</option>

                    @foreach ($kategori as $item)
                        <option value="{{ $item }}" @selected(request('kategori') === $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                    class="rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40">
                Cari
            </button>

            @if ($sedangMencari)
                <a href="{{ route('bidan.edukasi.index') }}"
                   class="text-center text-sm font-semibold text-[#C9517E] hover:underline">Reset</a>
            @endif
        </form>
    </div>

    {{-- Daftar kartu edukasi --}}
    @if ($edukasis->count())
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ($edukasis as $edukasi)
                <article class="flex flex-col overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">

                    <div class="flex flex-1 flex-col p-5">
                        {{-- Kategori --}}
                        <span class="inline-flex w-fit max-w-full rounded-full bg-[#FCE7F0] px-3 py-1 text-xs font-bold text-[#C9517E]">
                            <span class="truncate">{{ $edukasi->kategori }}</span>
                        </span>

                        {{-- Judul --}}
                        <h2 class="mt-3 break-words text-base font-bold leading-snug text-[#542D3D]">
                            {{ $edukasi->judul }}
                        </h2>

                        {{-- Ringkasan --}}
                        <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-slate-600">
                            {{ $edukasi->ringkasan }}
                        </p>
                    </div>

                    {{-- Footer kartu --}}
                    <div class="flex items-center justify-between gap-3 border-t border-[#F7E6ED] bg-[#FFF7FA] px-5 py-3">
                        @if ($edukasi->file_materi)
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600">
                                <svg class="h-4 w-4 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/></svg>
                                PDF
                            </span>
                        @else
                            <span></span>
                        @endif

                        <a href="{{ route('bidan.edukasi.show', $edukasi->id_materi) }}"
                           class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-lg bg-[#C9517E] px-5 text-xs font-bold text-white shadow-sm transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40">
                            Baca
                        </a>
                    </div>

                </article>
            @endforeach

        </div>

        {{-- Pagination --}}
        @if ($edukasis->hasPages())
            @php
                $pg     = $edukasis;
                $awal   = max($pg->currentPage() - 1, 1);
                $akhir  = min($pg->currentPage() + 1, $pg->lastPage());
                $btn    = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
                $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
            @endphp

            <nav class="flex flex-col items-center justify-between gap-3 rounded-2xl border border-[#F1D5E0] bg-white px-4 py-3 shadow-sm sm:flex-row" aria-label="Navigasi halaman">
                <p class="text-xs font-medium text-slate-600">
                    Menampilkan {{ $pg->firstItem() ?? 0 }}–{{ $pg->lastItem() ?? 0 }} dari {{ $pg->total() }} materi
                </p>

                <div class="inline-flex items-center gap-1">
                    @if ($pg->onFirstPage())
                        <span class="{{ $btnOff }}" aria-disabled="true">‹</span>
                    @else
                        <a href="{{ $pg->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="{{ $btn }} text-lg text-[#C9517E]">‹</a>
                    @endif

                    @if ($awal > 1)
                        <a href="{{ $pg->url(1) }}" class="{{ $btn }}">1</a>
                        @if ($awal > 2) <span class="px-1 text-slate-400">…</span> @endif
                    @endif

                    @for ($i = $awal; $i <= $akhir; $i++)
                        @if ($i === $pg->currentPage())
                            <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm">{{ $i }}</span>
                        @else
                            <a href="{{ $pg->url($i) }}" class="{{ $btn }}">{{ $i }}</a>
                        @endif
                    @endfor

                    @if ($akhir < $pg->lastPage())
                        @if ($akhir < $pg->lastPage() - 1) <span class="px-1 text-slate-400">…</span> @endif
                        <a href="{{ $pg->url($pg->lastPage()) }}" class="{{ $btn }}">{{ $pg->lastPage() }}</a>
                    @endif

                    @if ($pg->hasMorePages())
                        <a href="{{ $pg->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $btn }} text-lg text-[#C9517E]">›</a>
                    @else
                        <span class="{{ $btnOff }}" aria-disabled="true">›</span>
                    @endif
                </div>
            </nav>
        @endif

    @else
        <div class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-10 text-center shadow-sm">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5v11m-7-9.5h14M5 8h14v11H5zM9 4h6v4H9z"/>
                </svg>
            </span>

            <p class="font-bold text-[#542D3D]">
                {{ $sedangMencari ? 'Materi edukasi tidak ditemukan.' : 'Materi edukasi belum tersedia.' }}
            </p>

            @unless ($sedangMencari)
                <p class="text-sm font-medium text-slate-600">
                    Materi yang ditambahkan Admin akan tampil di halaman ini.
                </p>
            @endunless
        </div>
    @endif

</div>
@endsection