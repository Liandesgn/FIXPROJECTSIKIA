@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
@php
    if (method_exists($edukasis, 'appends')) {
        $edukasis->appends(request()->query());
    }
@endphp

<div class="min-h-screen bg-[#FFF7FA] px-6 py-7 sm:px-8">

    {{-- Judul halaman --}}
    <div class="mb-7">
        <h1 class="text-2xl font-bold text-[#542D3D]">
            Edukasi Kesehatan
        </h1>

        <p class="mt-1 text-xs text-[#946477]">
            Edukasi Kesehatan
        </p>
    </div>

    {{-- Pencarian dan filter kategori --}}
    <form action="{{ route('ibu.edukasi.index') }}"
          method="GET"
          class="mb-5 flex flex-wrap items-center gap-2">

        <div class="relative w-full sm:w-48">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#C47A99]">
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
                class="h-9 w-full rounded-lg border border-[#E99AB7] bg-white pl-9 pr-3 text-xs text-[#542D3D] outline-none transition placeholder:text-[#B98A9D] focus:border-[#C9517E] focus:ring-2 focus:ring-[#E99AB7]/30"
            >
        </div>

        <div class="w-full sm:w-36">
            <select
                name="kategori"
                onchange="this.form.submit()"
                class="h-9 w-full rounded-lg border border-[#E99AB7] bg-white px-3 text-xs text-[#542D3D] outline-none transition focus:border-[#C9517E] focus:ring-2 focus:ring-[#E99AB7]/30">

                <option value="">Semua kategori</option>

                @foreach ($kategori as $item)
                    <option value="{{ $item }}"
                        {{ request('kategori') === $item ? 'selected' : '' }}>
                        {{ $item }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="hidden">
            Cari
        </button>
    </form>

    {{-- Daftar materi edukasi --}}
    @if ($edukasis->count())
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3">

            @foreach ($edukasis as $edukasi)
                <article class="flex min-h-[145px] flex-col rounded-xl border border-[#F1D5E0] bg-white px-3 py-2 shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md">

                    {{-- Kategori --}}
                    <div class="mb-2">
                        <span class="inline-block max-w-full truncate rounded-full border border-[#F1D5E0] bg-[#FCE7F0] px-3 py-1 text-[9px] font-semibold text-[#9D4568]">
                            {{ $edukasi->kategori }}
                        </span>
                    </div>

                    {{-- Judul --}}
                    <h2 class="mb-1 text-[11px] font-bold text-[#542D3D]">
                        {{ $edukasi->judul }}
                    </h2>

                    {{-- Ringkasan --}}
                    <p class="mb-2 line-clamp-3 flex-1 text-[10px] leading-relaxed text-[#806171]">
                        {{ $edukasi->ringkasan }}
                    </p>

                    {{-- Footer kartu --}}
                    <div class="flex items-center justify-between border-t border-[#F7E6ED] pt-2">
                        <span class="text-[9px] font-medium text-[#B77D95]">
                            {{ $edukasi->file_materi ? 'PDF' : '' }}
                        </span>

                        <a href="{{ route('ibu.edukasi.show', $edukasi->id_materi) }}"
                           class="rounded-md bg-[#C9517E] px-3 py-1 text-[9px] font-semibold text-white shadow-sm transition hover:bg-[#B7436D] focus:outline-none focus:ring-2 focus:ring-[#E99AB7] focus:ring-offset-1">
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
            @endphp

            <div class="mt-6 rounded-xl border border-[#F1D5E0] bg-white p-3">
                <x-pagination :paginator="$pg" satuan="materi" />
            </div>
        @endif

    @else
        <div class="rounded-xl border border-[#F1D5E0] bg-white px-5 py-10 text-center shadow-sm">

            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#FCE7F0]">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-6 w-6 text-[#C9517E]"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="1.7"
                          d="M12 6.5v11m-7-9.5h14M5 8h14v11H5zM9 4h6v4H9z"/>
                </svg>
            </div>

            <p class="text-sm font-semibold text-[#542D3D]">
                Materi edukasi belum tersedia.
            </p>

            <p class="mt-1 text-xs text-[#A17C8D]">
                Materi edukasi yang tersedia akan ditampilkan di halaman ini.
            </p>
        </div>
    @endif

</div>
@endsection