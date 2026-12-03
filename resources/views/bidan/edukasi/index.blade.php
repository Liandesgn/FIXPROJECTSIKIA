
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

    {{-- Pencarian dan filter --}}
    <form action="{{ route('bidan.edukasi.index') }}"
          method="GET"
          class="mb-5 flex flex-wrap items-center gap-2">

        <div class="relative w-full sm:w-48">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-4 w-4"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="m21 21-4.35-4.35m1.85-5.15a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                </svg>
            </span>

            <input
                type="text"
                name="keyword"
                value="{{ request('keyword') }}"
                placeholder="Cari materi edukasi"
                class="h-9 w-full rounded-lg border border-gray-200 bg-white pl-9 pr-3 text-xs text-gray-700 outline-none focus:border-pink-400 focus:ring-1 focus:ring-pink-200"
            >
        </div>

        <div class="w-full sm:w-36">
            <select
                name="kategori"
                onchange="this.form.submit()"
                class="h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs text-gray-600 outline-none focus:border-pink-400">

                <option value="">Semua kategori</option>

                @foreach ($kategori as $item)
                    <option value="{{ $item }}"
                        {{ request('kategori') === $item ? 'selected' : '' }}>
                        {{ $item }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit"
                class="hidden">
            Cari
        </button>
    </form>

    {{-- Daftar kartu edukasi --}}
    @if ($edukasis->count())
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3">

            @foreach ($edukasis as $edukasi)
                <article class="flex min-h-[145px] flex-col rounded-lg border border-gray-200 bg-white px-3 py-2 shadow-sm">

                    {{-- Kategori --}}
                    <div class="mb-2">
                        <span class="inline-block max-w-full truncate rounded-full bg-gray-200 px-3 py-1 text-[9px] font-medium text-gray-700">
                            {{ $edukasi->kategori }}
                        </span>
                    </div>

                    {{-- Judul --}}
                    <h2 class="mb-1 text-[11px] font-bold text-gray-900">
                        {{ $edukasi->judul }}
                    </h2>

                    {{-- Ringkasan --}}
                    <p class="mb-2 line-clamp-3 flex-1 text-[10px] leading-relaxed text-gray-600">
                        {{ $edukasi->ringkasan }}
                    </p>

                    {{-- Footer kartu --}}
                    <div class="flex items-center justify-between">
                        <span class="text-[9px] text-gray-400">
                            {{ $edukasi->file_materi ? 'PDF' : '' }}
                        </span>

                        <a href="{{ route('bidan.edukasi.show', $edukasi->id_materi) }}"
                           class="rounded bg-gray-700 px-3 py-1 text-[9px] font-semibold text-white transition hover:bg-gray-800">
                            Baca
                        </a>
                    </div>

                </article>
            @endforeach

        </div>

        {{-- Pagination --}}
        @if ($edukasis->hasPages())
            <div class="mt-6">
                {{ $edukasis->links() }}
            </div>
        @endif

    @else
        <div class="rounded-lg border border-gray-200 bg-white px-5 py-10 text-center">
            <p class="text-sm font-medium text-gray-600">
                Materi edukasi belum tersedia.
            </p>

            <p class="mt-1 text-xs text-gray-400">
                Materi yang ditambahkan Admin akan tampil di halaman ini.
            </p>
        </div>
    @endif

</div>
@endsection
