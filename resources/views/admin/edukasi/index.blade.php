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

<div class="mx-auto w-full max-w-7xl space-y-5">

   
{{-- Judul halaman dan tombol tambah edukasi --}}
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Edukasi Kesehatan
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Materi edukasi kesehatan ibu dan anak.
        </p>
    </div>

    <a href="{{ route('admin.edukasi.create') }}"
       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#C9517E] px-5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 5v14m-7-7h14"/>
        </svg>
        Tambah Edukasi
    </a>
</div>

    {{-- Pencarian dan filter kategori --}}
    <div class="rounded-2xl border border-[#F1D5E0] bg-[#FCE7F0] p-3 sm:p-4">
       <form action="{{ route('admin.edukasi.index') }}"
      method="GET"
      class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative min-w-0 flex-1">
                <label for="keyword" class="sr-only">Cari materi edukasi</label>

                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                </svg>

                <input id="keyword"
                       type="search"
                       name="keyword"
                       value="{{ request('keyword') }}"
                       autocomplete="off"
                       placeholder="Cari materi edukasi"
                       class="{{ $inputClass }} pl-11">
            </div>

            <div class="sm:w-64">
                <label for="kategori" class="sr-only">Filter kategori</label>

<select id="kategori"
        name="kategori"
        onchange="this.form.submit()"
        class="{{ $inputClass }}">
    <option value="">Semua kategori</option>

    @foreach ($daftarKategori as $item)
        <option value="{{ $item }}"
            @selected($kategoriTerpilih === $item)>
            {{ $item }}
        </option>
    @endforeach
</select>
            </div>

            <button type="submit"
                    class="min-h-11 rounded-xl bg-[#C9517E] px-6 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98]">
                Cari
            </button>

            @if ($sedangMencari)
              <a href="{{ route('admin.edukasi.index') }}"
   class="text-center text-sm font-semibold text-[#C9517E] hover:underline">
    Reset
</a>
            @endif
        </form>
    </div>

    {{-- Daftar materi edukasi --}}
    @if ($pg->count())

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ($pg as $edukasi)
                <article class="flex flex-col overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">

                    <div class="flex-1 p-5">

                        {{-- Ikon dan kategori --}}
                        <div class="mb-3 flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 18a2 2 0 0 1 2-2h14M8 7h8M8 11h6"/>
                                </svg>
                            </span>

                            <span class="inline-block min-w-0 max-w-full truncate rounded-full bg-[#FCE7F0] px-3 py-1 text-xs font-bold text-[#A83E68]">
                                {{ $edukasi->kategori }}
                            </span>
                        </div>

                        {{-- Judul --}}
                        <h2 class="text-base font-bold leading-snug text-[#542D3D]">
                            {{ $edukasi->judul }}
                        </h2>

                        {{-- Ringkasan --}}
                        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">
                            {{ $edukasi->ringkasan }}
                        </p>
                    </div>

                    {{-- Footer kartu --}}
                    <div class="flex items-center justify-between gap-3 border-t border-[#F7E6ED] bg-[#FFF7FA] px-5 py-3">

                        @if ($edukasi->file_materi)
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#A83E68]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M8 13h8M8 17h5"/>
                                </svg>
                                PDF
                            </span>
                        @else
                            <span></span>
                        @endif

<a href="{{ route('admin.edukasi.show', $edukasi->id_materi) }}"
   class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg bg-[#C9517E] px-4 text-xs font-bold text-white shadow-sm transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.97]">
    Baca
</a>
                    </div>

                </article>
            @endforeach

        </div>

        {{-- Pagination --}}
        @php
            $awal   = max($pg->currentPage() - 1, 1);
            $akhir  = min($pg->currentPage() + 1, $pg->lastPage());
            $btn    = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
            $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
        @endphp

        <nav class="flex flex-col items-center justify-between gap-3 rounded-2xl border border-[#F1D5E0] bg-white px-4 py-3 shadow-sm sm:flex-row" aria-label="Navigasi halaman">
            <p class="text-xs font-medium text-slate-600">
                Menampilkan {{ $pg->firstItem() ?? 0 }}–{{ $pg->lastItem() ?? 0 }} dari {{ $pg->total() }} materi
            </p>

            @if ($pg->hasPages())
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
            @endif
        </nav>

    @else

        <div class="rounded-2xl border border-[#F1D5E0] bg-white px-5 py-12 text-center shadow-sm">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 18a2 2 0 0 1 2-2h14M8 7h8M8 11h6"/>
                </svg>
            </div>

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


@if ($showCreateModal ?? false)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
        <div class="my-8 w-full max-w-2xl rounded-2xl bg-white shadow-xl">

            <div class="flex items-center justify-between border-b border-[#F1D5E0] px-6 py-4">
                <h2 class="text-xl font-bold text-[#542D3D]">
                    Tambah Edukasi
                </h2>

                <a href="{{ route('admin.edukasi.index') }}"
                   class="text-2xl font-bold text-slate-500 hover:text-[#C9517E]"
                   aria-label="Tutup">
                    &times;
                </a>
            </div>

            <form action="{{ route('admin.edukasi.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  class="space-y-4 p-6">
                @csrf

                <div>
                    <label for="judul" class="mb-1 block text-sm font-semibold text-[#542D3D]">
                        Judul Edukasi
                    </label>
                    <input type="text" id="judul" name="judul"
                           value="{{ old('judul') }}"
                           class="{{ $inputClass }}"
                           required>
                    @error('judul')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="kategori" class="mb-1 block text-sm font-semibold text-[#542D3D]">
                        Kategori
                    </label>
                    <select id="kategori" name="kategori"
                            class="{{ $inputClass }}" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($daftarKategori as $item)
                            <option value="{{ $item }}" @selected(old('kategori') === $item)>
                                {{ $item }}
                            </option>
                        @endforeach
                    </select>
                    @error('kategori')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ringkasan" class="mb-1 block text-sm font-semibold text-[#542D3D]">
                        Ringkasan
                    </label>
                    <textarea id="ringkasan" name="ringkasan" rows="3"
                              class="{{ $inputClass }}"
                              required>{{ old('ringkasan') }}</textarea>
                    @error('ringkasan')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="isi" class="mb-1 block text-sm font-semibold text-[#542D3D]">
                        Isi Materi
                    </label>
                    <textarea id="isi" name="isi" rows="6"
                              class="{{ $inputClass }}"
                              required>{{ old('isi') }}</textarea>
                    @error('isi')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="file_materi" class="mb-1 block text-sm font-semibold text-[#542D3D]">
                        File Materi (PDF, opsional)
                    </label>
                    <input type="file" id="file_materi" name="file_materi"
                           accept=".pdf,application/pdf"
                           class="{{ $inputClass }}">
                    @error('file_materi')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 border-t border-[#F1D5E0] pt-4">
                    <a href="{{ route('admin.edukasi.index') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#F1D5E0] px-5 text-sm font-semibold text-[#542D3D] hover:bg-[#FFF7FA]">
                        Batal
                    </a>

                    <button type="submit"
                            class="min-h-11 rounded-xl bg-[#C9517E] px-5 text-sm font-semibold text-white hover:bg-[#B7436D]">
                        Simpan Edukasi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

@endsection