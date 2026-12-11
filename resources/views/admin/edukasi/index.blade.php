@extends('layouts.app')

@section('title', 'Kelola Edukasi')

@section('content')
@php
    $kategoriMateri = [
        'Nutrisi Ibu Hamil',
        'Persiapan Persalinan',
        'Imunisasi Anak',
    ];

    // Data yang dikirim controller (tidak diubah).
    $editingEdukasi = $editingEdukasi ?? null;

    $showEdit = (bool) $editingEdukasi;

    $showTambah = ($showCreateModal ?? false)
        || ($errors->any() && ! $editingEdukasi);

    // Halaman form tampil penuh (bukan popup) saat Tambah atau Edit.
    $tampilkanForm = $showEdit || $showTambah;
    $isEdit = $showEdit;

    // Gaya bersama (sama dengan form Kelola Kader, Admin, dan lainnya)
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 hover:border-[#C9517E]/70 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $fileClass = $fieldClass . ' file:mr-3 file:rounded-lg file:border-0 file:bg-[#FCE7F0] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#A83E68]';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $errorClass = 'mt-1 text-xs font-medium text-red-600';
    $star = '<span class="text-[#C9517E]">*</span>';
@endphp

@if ($tampilkanForm)

    {{-- ===================================================== --}}
    {{-- HALAMAN FORM TAMBAH / EDIT MATERI                      --}}
    {{-- ===================================================== --}}
    <div class="mx-auto w-full max-w-3xl space-y-5">

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Edukasi</h1>
            <p class="mt-1 text-sm font-medium text-slate-700">
                Data Master / Kelola Edukasi / {{ $isEdit ? 'Edit' : 'Tambah' }}
            </p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
                <h2 class="text-lg font-bold text-[#542D3D]">
                    {{ $isEdit ? 'Edit Materi Edukasi' : 'Tambah Materi Edukasi' }}
                </h2>
                <p class="mt-0.5 text-sm text-slate-600">
                    {{ $isEdit
                        ? 'Perbarui isi materi edukasi kesehatan.'
                        : 'Lengkapi data materi edukasi kesehatan.' }}
                </p>
            </div>

            <form action="{{ $isEdit
                        ? route('admin.edukasi.update', $editingEdukasi->id_materi)
                        : route('admin.edukasi.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  class="space-y-5 p-4 sm:p-6">
                @csrf

                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    {{-- Judul --}}
                    <div>
                        <label for="judul" class="{{ $labelClass }}">Judul {!! $star !!}</label>
                        <input id="judul"
                               type="text"
                               name="judul"
                               value="{{ old('judul', $editingEdukasi?->judul) }}"
                               maxlength="255"
                               required
                               placeholder="Masukkan judul materi"
                               class="{{ $fieldClass }}">
                        @error('judul')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kategori --}}
                    <div>
                        <label for="kategori" class="{{ $labelClass }}">Kategori {!! $star !!}</label>
                        <select id="kategori"
                                name="kategori"
                                required
                                class="{{ $fieldClass }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($kategoriMateri as $kategori)
                                <option value="{{ $kategori }}"
                                    @selected(old('kategori', $editingEdukasi?->kategori) === $kategori)>
                                    {{ $kategori }}
                                </option>
                            @endforeach
                        </select>
                        @error('kategori')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ringkasan --}}
                    <div class="sm:col-span-2">
                        <label for="ringkasan" class="{{ $labelClass }}">Ringkasan {!! $star !!}</label>
                        <textarea id="ringkasan"
                                  name="ringkasan"
                                  rows="3"
                                  maxlength="255"
                                  required
                                  placeholder="Masukkan ringkasan materi"
                                  class="{{ $fieldClass }}">{{ old('ringkasan', $editingEdukasi?->ringkasan) }}</textarea>
                        @error('ringkasan')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Isi materi --}}
                    <div class="sm:col-span-2">
                        <label for="isi" class="{{ $labelClass }}">Isi Materi {!! $star !!}</label>
                        <textarea id="isi"
                                  name="isi"
                                  rows="8"
                                  required
                                  placeholder="Tuliskan isi materi edukasi"
                                  class="{{ $fieldClass }}">{{ old('isi', $editingEdukasi?->isi) }}</textarea>
                        @error('isi')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- File materi --}}
                    <div class="sm:col-span-2">
                        <label for="file_materi" class="{{ $labelClass }}">
                            File Materi (PDF)
                            <span class="font-normal text-slate-500">(opsional)</span>
                        </label>

                        @if ($isEdit && $editingEdukasi->file_materi)
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 rounded-xl border border-[#F1D5E0] bg-[#FCE7F0] px-3.5 py-2.5">
                                <span class="text-sm font-semibold text-[#542D3D]">File saat ini:</span>

                                <a href="{{ asset('storage/' . $editingEdukasi->file_materi) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="text-sm font-bold text-[#A83E68] underline">
                                    Lihat PDF
                                </a>
                            </div>
                        @endif

                        <input id="file_materi"
                               type="file"
                               name="file_materi"
                               accept=".pdf,application/pdf"
                               class="{{ $fileClass }}">

                        <p class="mt-1 text-xs text-slate-500">
                            @if ($isEdit && $editingEdukasi->file_materi)
                                Kosongkan jika tidak ingin mengganti file. Format PDF, ukuran maksimal 2 MB.
                            @else
                                Format PDF, ukuran maksimal 2 MB.
                            @endif
                        </p>

                        @error('file_materi')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Tombol --}}
                <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">
                    <a href="{{ route('admin.edukasi.index') }}"
                       class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] sm:w-auto">
                        Batal
                    </a>

                    <button type="submit"
                            class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 sm:w-auto">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

@else

    {{-- ===================================================== --}}
    {{-- HALAMAN DAFTAR MATERI                                  --}}
    {{-- ===================================================== --}}
    @php
        if (method_exists($edukasis, 'appends')) {
            $edukasis->appends(request()->query());
        }

        $pg = $edukasis;
        $nomorAwal = $pg->firstItem() ?? 1;

        $inputClass = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-5">

        {{-- Judul halaman --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Kelola Edukasi
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-700">
                Data Master / Kelola Edukasi
            </p>
        </div>

        {{-- Ringkasan dan tombol tambah --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div class="inline-flex items-center gap-3 rounded-xl border border-[#F1D5E0] bg-white px-4 py-2.5 shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md">

                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 18a2 2 0 0 1 2-2h14M8 7h8M8 11h6"/>
                    </svg>
                </span>

                <div class="leading-tight">
                    <p class="text-xs font-semibold text-slate-700">
                        Total materi edukasi
                    </p>
                    <p class="text-xl font-bold text-[#C9517E]">
                        {{ $pg->total() }}
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.edukasi.create', request()->query()) }}"
               class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#C9517E] px-5 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:w-auto">
                <span class="text-lg leading-none">+</span>
                Tambah Materi
            </a>
        </div>

        {{-- Daftar materi --}}
        <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

            {{-- Pencarian dan filter kategori --}}
            <div class="border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4">

                <form method="GET"
                      action="{{ route('admin.edukasi.index') }}"
                      class="flex flex-col gap-3 sm:flex-row">

                    <div class="relative flex-1">
                        <label for="keyword" class="sr-only">
                            Cari materi edukasi
                        </label>

                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]"
                             viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                        </svg>

                        <input
                            id="keyword"
                            type="search"
                            name="keyword"
                            value="{{ request('keyword') }}"
                            placeholder="Cari judul materi..."
                            autocomplete="off"
                            class="{{ $inputClass }} pl-11"
                        >
                    </div>

                    <div class="sm:w-64">
                        <label for="filter_kategori" class="sr-only">
                            Filter kategori
                        </label>

                        <select
                            id="filter_kategori"
                            name="kategori"
                            class="{{ $inputClass }}"
                        >
                            <option value="">Semua Kategori</option>

                            @foreach ($kategoriMateri as $kategori)
                                <option value="{{ $kategori }}"
                                    @selected(request('kategori') === $kategori)>
                                    {{ $kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                            class="rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98]">
                        Cari
                    </button>

                    @if (request()->filled('keyword') || request()->filled('kategori'))
                        <a href="{{ route('admin.edukasi.index') }}"
                           class="inline-flex items-center justify-center rounded-xl border border-[#C9517E]/40 bg-white px-4 py-2.5 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- Tabel materi --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left">

                    <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                        <tr>
                            <th class="whitespace-nowrap px-3 py-3 sm:px-4">No</th>
                            <th class="min-w-56 px-3 py-3 sm:px-4">Judul</th>
                            <th class="min-w-48 px-3 py-3 sm:px-4">Kategori</th>
                            <th class="whitespace-nowrap px-3 py-3 sm:px-4">File</th>
                            <th class="whitespace-nowrap px-3 py-3 sm:px-4">Diunggah</th>
                            <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($pg as $edukasi)

                            <tr class="transition hover:bg-[#FCE7F0]/50">

                                <td class="whitespace-nowrap px-3 py-3.5 text-sm font-semibold text-slate-700 sm:px-4">
                                    {{ $nomorAwal + $loop->index }}
                                </td>

                                <td class="px-3 py-3.5 sm:px-4">
                                    <p class="text-sm font-bold text-[#542D3D]">
                                        {{ $edukasi->judul }}
                                    </p>
                                    <p class="mt-1 max-w-md text-xs leading-relaxed text-slate-600">
                                        {{ $edukasi->ringkasan }}
                                    </p>
                                </td>

                                <td class="px-3 py-3.5 text-sm font-medium text-slate-700 sm:px-4">
                                    {{ $edukasi->kategori }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3.5 sm:px-4">
                                    @if ($edukasi->file_materi)
                                        <a href="{{ asset('storage/' . $edukasi->file_materi) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 rounded-lg bg-[#FCE7F0] px-2.5 py-1.5 text-xs font-bold text-[#A83E68] transition hover:bg-[#F5D5E2]">

                                            <svg class="h-4 w-4" viewBox="0 0 24 24"
                                                 fill="none" stroke="currentColor"
                                                 stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M14 2v6h6M8 13h8M8 17h5"/>
                                            </svg>

                                            Ada (PDF)
                                        </a>
                                    @else
                                        <span class="text-xs font-medium text-slate-500">
                                            Tidak ada
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-3.5 text-sm text-slate-700 sm:px-4">
                                    {{ $edukasi->created_at?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-3.5 sm:px-4">
                                    <div class="flex items-center justify-center gap-2">

                                        {{-- Edit --}}
                                        <a href="{{ route('admin.edukasi.edit', $edukasi->id_materi) }}"
                                           class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg bg-[#E99AB7] px-3 text-xs font-bold text-[#542D3D] shadow-sm transition hover:bg-[#DD87A8] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.97]">
                                            Edit
                                        </a>

                                        {{-- Hapus --}}
                                        <form action="{{ route('admin.edukasi.destroy', $edukasi->id_materi) }}"
                                              method="POST"
                                              class="m-0"
                                              data-confirm-delete
                                              data-name="{{ $edukasi->judul }}"
                                              data-title="Apakah akan menghapus materi {{ $edukasi->judul }}?"
                                              data-text="Materi {{ $edukasi->judul }} beserta file PDF-nya akan segera dihapus dan tidak dapat dipulihkan. Lanjutkan?"
                                              data-confirm-text="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg bg-red-600 px-3 text-xs font-bold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-200 active:scale-[0.97]">
                                                Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <p class="font-bold text-[#542D3D]">
                                        Materi tidak ditemukan.
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Belum ada materi edukasi yang sesuai dengan pencarian.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
                @php
                    $awal   = max($pg->currentPage() - 1, 1);
                    $akhir  = min($pg->currentPage() + 1, $pg->lastPage());
                    $btn    = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
                    $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
                @endphp

                <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Navigasi halaman">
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
            </div>
        </div>
    </div>

@endif
@endsection