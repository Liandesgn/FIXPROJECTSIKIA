@extends('layouts.app')

@section('title', 'Kelola Edukasi')

@section('content')
@php
    $kategoriMateri = [
        'Nutrisi Ibu Hamil',
        'Persiapan Persalinan',
        'Imunisasi Anak',
    ];

    $showTambah = ($showCreateModal ?? false)
        || ($errors->any() && !($editingEdukasi ?? null));

    $showEdit = (bool) ($editingEdukasi ?? null);

    $nomorAwal = $edukasis->firstItem() ?? 1;

    $inputClass = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    $labelClass = 'mb-1.5 block text-sm font-semibold text-[#542D3D]';

    $tombolBatal = 'inline-flex items-center justify-center rounded-xl border border-[#F1D5E0] bg-white px-5 py-2.5 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';

    $tombolSimpan = 'inline-flex items-center justify-center rounded-xl bg-[#C9517E] px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98]';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul halaman --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Kelola Edukasi
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Manajemen Konten / Kelola Edukasi
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if (session('success'))
        <div class="rounded-xl border border-[#E99AB7] bg-[#FCE7F0] px-4 py-3 text-sm font-semibold text-[#542D3D]">
            {{ session('success') }}
        </div>
    @endif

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
                    {{ $edukasis->total() }}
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
                    <label for="kategori" class="sr-only">
                        Filter kategori
                    </label>

                    <select
                        id="kategori"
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
                        <th class="whitespace-nowrap px-4 py-3">No</th>
                        <th class="min-w-56 px-4 py-3">Judul</th>
                        <th class="min-w-48 px-4 py-3">Kategori</th>
                        <th class="whitespace-nowrap px-4 py-3">File</th>
                        <th class="whitespace-nowrap px-4 py-3">Diunggah</th>
                        <th class="whitespace-nowrap px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($edukasis as $edukasi)

                        <tr class="transition hover:bg-[#FCE7F0]/50">

                            <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-slate-700">
                                {{ $nomorAwal + $loop->index }}
                            </td>

                            <td class="px-4 py-4">
                                <p class="text-sm font-bold text-[#542D3D]">
                                    {{ $edukasi->judul }}
                                </p>
                                <p class="mt-1 max-w-md text-xs leading-relaxed text-slate-600">
                                    {{ $edukasi->ringkasan }}
                                </p>
                            </td>

                            <td class="px-4 py-4 text-sm font-medium text-slate-700">
                                {{ $edukasi->kategori }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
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

                            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-700">
                                {{ $edukasi->created_at?->format('d/m/Y') ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    {{-- Edit --}}
                                    <a href="{{ route('admin.edukasi.edit', $edukasi->id_materi) }}"
                                       class="inline-flex h-8 items-center justify-center rounded-lg bg-[#E99AB7] px-3 text-xs font-bold text-[#542D3D] shadow-sm transition hover:bg-[#DD87A8] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.97]">
                                        Edit
                                    </a>

                                    {{-- Hapus --}}
                                    <form action="{{ route('admin.edukasi.destroy', $edukasi->id_materi) }}"
                                          method="POST"
                                          data-confirm-delete
                                          data-title="Apakah akan menghapus materi {{ $edukasi->judul }}?"
                                          data-text="Materi {{ $edukasi->judul }} beserta file PDF-nya akan segera dihapus dan tidak dapat dipulihkan. Lanjutkan?"
                                          data-confirm-text="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="inline-flex h-8 items-center justify-center rounded-lg bg-[#FCE7F0] px-3 text-xs font-bold text-[#A83E68] shadow-sm transition hover:bg-[#F5D5E2] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.97]">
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

            <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row"
                 aria-label="Navigasi halaman">

                <p class="text-xs font-medium text-slate-600">
                    Menampilkan {{ $edukasis->firstItem() ?? 0 }}–{{ $edukasis->lastItem() ?? 0 }}
                    dari {{ $edukasis->total() }} materi
                </p>

                @if ($edukasis->hasPages())
                    <div class="flex items-center gap-1">

                        @if ($edukasis->onFirstPage())
                            <span class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300">
                                ‹
                            </span>
                        @else
                            <a href="{{ $edukasis->previousPageUrl() }}"
                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0]">
                                ‹
                            </a>
                        @endif

                        @foreach ($edukasis->getUrlRange(1, $edukasis->lastPage()) as $halaman => $url)

                            @if ($halaman === $edukasis->currentPage())
                                <span aria-current="page"
                                      class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm">
                                    {{ $halaman }}
                                </span>
                            @else
                                <a href="{{ $url }}"
                                   class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]">
                                    {{ $halaman }}
                                </a>
                            @endif

                        @endforeach

                        @if ($edukasis->hasMorePages())
                            <a href="{{ $edukasis->nextPageUrl() }}"
                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0]">
                                ›
                            </a>
                        @else
                            <span class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300">
                                ›
                            </span>
                        @endif

                    </div>
                @endif
            </nav>
        </div>
    </div>
</div>

{{-- ========================================================= --}}
{{-- MODAL TAMBAH MATERI --}}
{{-- ========================================================= --}}

<div id="modalTambahEdukasi"
     class="{{ $showTambah ? 'flex' : 'hidden' }} fixed inset-0 z-[70] items-center justify-center overflow-y-auto bg-black/50 p-4"
     aria-modal="true"
     role="dialog"
     aria-labelledby="judulModalTambah">

    <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-2xl">

        <div class="flex items-center justify-between border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
            <h2 id="judulModalTambah" class="text-lg font-bold text-[#542D3D]">
                Tambah Materi Edukasi
            </h2>

            <button type="button"
                    onclick="tutupModalEdukasi('modalTambahEdukasi')"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-xl text-[#542D3D] transition hover:bg-white"
                    aria-label="Tutup modal">
                ×
            </button>
        </div>

        <form action="{{ route('admin.edukasi.store') }}"
              method="POST"
              enctype="multipart/form-data">
            @csrf

            <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5">

                @if ($errors->any() && $showTambah)
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <p class="mb-1 font-bold">Periksa kembali isian berikut:</p>
                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="tambah_judul" class="{{ $labelClass }}">
                        Judul <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="tambah_judul"
                        type="text"
                        name="judul"
                        value="{{ old('judul') }}"
                        maxlength="255"
                        required
                        placeholder="Masukkan judul materi"
                        class="{{ $inputClass }}"
                    >
                </div>

                <div>
                    <label for="tambah_kategori" class="{{ $labelClass }}">
                        Kategori <span class="text-red-600">*</span>
                    </label>
                    <select id="tambah_kategori"
                            name="kategori"
                            required
                            class="{{ $inputClass }}">
                        <option value="">Pilih kategori</option>
                        @foreach ($kategoriMateri as $kategori)
                            <option value="{{ $kategori }}"
                                @selected(old('kategori') === $kategori)>
                                {{ $kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tambah_ringkasan" class="{{ $labelClass }}">
                        Ringkasan <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="tambah_ringkasan"
                        name="ringkasan"
                        rows="3"
                        maxlength="255"
                        required
                        placeholder="Masukkan ringkasan materi"
                        class="{{ $inputClass }}"
                    >{{ old('ringkasan') }}</textarea>
                </div>

                <div>
                    <label for="tambah_isi" class="{{ $labelClass }}">
                        Isi Materi <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="tambah_isi"
                        name="isi"
                        rows="7"
                        required
                        placeholder="Tuliskan isi materi edukasi"
                        class="{{ $inputClass }}"
                    >{{ old('isi') }}</textarea>
                </div>

                <div>
                    <label for="tambah_file_materi" class="{{ $labelClass }}">
                        File Materi (PDF)
                        <span class="font-normal text-slate-500">— Opsional</span>
                    </label>

                    <input
                        id="tambah_file_materi"
                        type="file"
                        name="file_materi"
                        accept=".pdf,application/pdf"
                        class="{{ $inputClass }} file:mr-3 file:rounded-lg file:border-0 file:bg-[#FCE7F0] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#A83E68]"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        Format PDF, ukuran maksimal 2 MB.
                    </p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-[#F1D5E0] bg-white px-5 py-4 sm:flex-row sm:justify-end">

                <button type="button"
                        onclick="tutupModalEdukasi('modalTambahEdukasi')"
                        class="{{ $tombolBatal }}">
                    Batal
                </button>

                <button type="submit" class="{{ $tombolSimpan }}">
                    Simpan
                </button>

            </div>
        </form>
    </div>
</div>

{{-- ========================================================= --}}
{{-- MODAL EDIT MATERI --}}
{{-- ========================================================= --}}

@if ($editingEdukasi)

    <div id="modalEditEdukasi"
         class="flex fixed inset-0 z-[70] items-center justify-center overflow-y-auto bg-black/50 p-4"
         aria-modal="true"
         role="dialog"
         aria-labelledby="judulModalEdit">

        <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-2xl">

            <div class="flex items-center justify-between border-b border-[#F1D5E0] bg-[#FCE7F0] px-5 py-4">
                <h2 id="judulModalEdit" class="text-lg font-bold text-[#542D3D]">
                    Edit Materi Edukasi
                </h2>

                <button type="button"
                        onclick="tutupModalEdukasi('modalEditEdukasi')"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-xl text-[#542D3D] transition hover:bg-white"
                        aria-label="Tutup modal">
                    ×
                </button>
            </div>

            <form action="{{ route('admin.edukasi.update', $editingEdukasi->id_materi) }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5">

                    @if ($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <p class="mb-1 font-bold">Periksa kembali isian berikut:</p>
                            <ul class="list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        <label for="edit_judul" class="{{ $labelClass }}">
                            Judul <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="edit_judul"
                            type="text"
                            name="judul"
                            value="{{ old('judul', $editingEdukasi->judul) }}"
                            maxlength="255"
                            required
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <div>
                        <label for="edit_kategori" class="{{ $labelClass }}">
                            Kategori <span class="text-red-600">*</span>
                        </label>
                        <select id="edit_kategori"
                                name="kategori"
                                required
                                class="{{ $inputClass }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($kategoriMateri as $kategori)
                                <option value="{{ $kategori }}"
                                    @selected(old('kategori', $editingEdukasi->kategori) === $kategori)>
                                    {{ $kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_ringkasan" class="{{ $labelClass }}">
                            Ringkasan <span class="text-red-600">*</span>
                        </label>
                        <textarea
                            id="edit_ringkasan"
                            name="ringkasan"
                            rows="3"
                            maxlength="255"
                            required
                            class="{{ $inputClass }}"
                        >{{ old('ringkasan', $editingEdukasi->ringkasan) }}</textarea>
                    </div>

                    <div>
                        <label for="edit_isi" class="{{ $labelClass }}">
                            Isi Materi <span class="text-red-600">*</span>
                        </label>
                        <textarea
                            id="edit_isi"
                            name="isi"
                            rows="7"
                            required
                            class="{{ $inputClass }}"
                        >{{ old('isi', $editingEdukasi->isi) }}</textarea>
                    </div>

                    <div>
                        <label for="edit_file_materi" class="{{ $labelClass }}">
                            File Materi (PDF)
                            <span class="font-normal text-slate-500">Opsional</span>
                        </label>

                        @if ($editingEdukasi->file_materi)
                            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl border border-[#F1D5E0] bg-[#FCE7F0] p-3">
                                <span class="text-sm font-semibold text-[#542D3D]">
                                    File saat ini:
                                </span>

                                <a href="{{ asset('storage/' . $editingEdukasi->file_materi) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="text-sm font-bold text-[#A83E68] underline">
                                    Lihat PDF
                                </a>
                            </div>

                            <p class="mb-2 text-xs text-slate-500">
                                Kosongkan jika tidak ingin mengganti file.
                            </p>
                        @else
                            <p class="mb-2 text-xs text-slate-500">
                                Belum ada file PDF. Kamu dapat menambahkan file di sini.
                            </p>
                        @endif

                        <input
                            id="edit_file_materi"
                            type="file"
                            name="file_materi"
                            accept=".pdf,application/pdf"
                            class="{{ $inputClass }} file:mr-3 file:rounded-lg file:border-0 file:bg-[#FCE7F0] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#A83E68]"
                        >

                        <p class="mt-1.5 text-xs text-slate-500">
                            Format PDF, ukuran maksimal 2 MB.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-[#F1D5E0] bg-white px-5 py-4 sm:flex-row sm:justify-end">

                    <a href="{{ route('admin.edukasi.index', request()->query()) }}"
                       class="{{ $tombolBatal }}">
                        Batal
                    </a>

                    <button type="submit" class="{{ $tombolSimpan }}">
                        Simpan Perubahan
                    </button>

                </div>
            </form>
        </div>
    </div>

@endif

<script>
    function tutupModalEdukasi(id) {
        const modal = document.getElementById(id);

        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        window.location.href = @json(route('admin.edukasi.index'));
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            const modalTambah = document.getElementById('modalTambahEdukasi');
            const modalEdit = document.getElementById('modalEditEdukasi');

            if (modalEdit && !modalEdit.classList.contains('hidden')) {
                tutupModalEdukasi('modalEditEdukasi');
            } else if (modalTambah && !modalTambah.classList.contains('hidden')) {
                tutupModalEdukasi('modalTambahEdukasi');
            }
        }
    });
</script>

@endsection