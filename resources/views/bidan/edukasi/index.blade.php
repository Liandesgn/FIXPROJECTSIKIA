@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
@php
    if (method_exists($edukasis, 'appends')) {
        $edukasis->appends(request()->query());
    }

    $pg = $edukasis;
    $sedangMencari = request()->filled('keyword') || request()->filled('kategori');

    $inputClass = 'min-h-11 w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
@endphp

    {{-- ===================== HALAMAN DAFTAR ===================== --}}
    <div class="mx-auto w-full max-w-7xl space-y-5">

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Edukasi Kesehatan</h1>
            <p class="mt-1 text-sm font-medium text-slate-700">Materi edukasi kesehatan ibu dan anak.</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="inline-flex items-center gap-3 rounded-xl border border-[#F1D5E0] bg-white px-4 py-2.5 shadow-sm">
                <div class="leading-tight">
                    <p class="text-xs font-semibold text-slate-700">Total materi edukasi</p>
                    <p class="text-xl font-bold text-[#B83265]">{{ $pg->total() }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-[#F1D5E0] bg-[#FCE7F0] p-3 sm:p-4">
            <form action="{{ route('bidan.edukasi.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative min-w-0 flex-1">
                    <label for="keyword" class="sr-only">Cari materi edukasi</label>

                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>

                    <input id="keyword" type="search" name="keyword" value="{{ request('keyword') }}" autocomplete="off"
                           placeholder="Cari materi edukasi" class="{{ $inputClass }} pl-11">
                </div>

                <div class="sm:w-64">
                    <x-filter-pink
                        name="kategori"
                        label="Filter kategori"
                        placeholder="Semua kategori"
                        :options="collect($kategori)->map(fn ($i) => ['value' => $i, 'label' => $i])->values()->all()"
                        :selected="request('kategori')"
                        submit
                    />
                </div>

                <button type="submit" class="sk-btn sk-btn-primary">Cari</button>

                @if ($sedangMencari)
                    <a href="{{ route('bidan.edukasi.index') }}" class="sk-btn sk-btn-secondary">Reset</a>
                @endif
            </form>
        </div>

        @if ($pg->count())

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($pg as $edukasi)
                    <article class="flex flex-col overflow-hidden rounded-2xl border border-[#E99AB7]/70 bg-white shadow-sm transition duration-200 hover:border-[#C9517E] hover:shadow-md">
                        <div class="flex items-center gap-3 border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-4 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#B83265]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                            </span>
                            <span class="min-w-0 truncate text-sm font-bold text-[#8E2059]">{{ $edukasi->kategori }}</span>
                            @if ($edukasi->file_materi)
                                <span class="ml-auto shrink-0 rounded-full border border-[#E99AB7] bg-white px-2.5 py-0.5 text-xs font-bold text-[#8E2059]">PDF</span>
                            @endif
                        </div>

                        <div class="flex-1 px-5 py-4">
                            <h2 class="line-clamp-2 text-lg font-bold leading-snug text-[#542D3D]">{{ $edukasi->judul }}</h2>
                            <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $edukasi->ringkasan }}</p>
                        </div>

                        <div class="grid grid-cols-3 gap-2 border-t border-[#F7E6ED] bg-[#FFF7FA] px-4 py-3">
                            <a href="{{ route('bidan.edukasi.show', $edukasi->id_materi) }}" class="sk-btn sk-btn-sm sk-btn-secondary col-start-3" style="min-width:0">Baca</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="rounded-2xl border border-[#F1D5E0] bg-white px-4 py-3 shadow-sm">
                <x-pagination :paginator="$pg" satuan="materi" />
            </div>

        @else

            <div class="rounded-2xl border border-[#F1D5E0] bg-white px-5 py-12 text-center shadow-sm">
                <p class="font-bold text-[#542D3D]">
                    {{ $sedangMencari ? 'Materi tidak ditemukan.' : 'Materi edukasi belum tersedia.' }}
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $sedangMencari
                        ? 'Coba ubah kata kunci atau kategori pencarian.'
                        : 'Materi edukasi yang tersedia akan ditampilkan di halaman ini.' }}
                </p>
            </div>

        @endif
    </div>

@endsection