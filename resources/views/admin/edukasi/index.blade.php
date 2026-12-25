@extends('layouts.app')

@section('title', 'Edukasi Kesehatan')

@section('content')
@php
    if (method_exists($edukasis, 'appends')) {
        $edukasis->appends(request()->query());
    }

    $pg = $edukasis;
    $sedangMencari = request()->filled('keyword') || request()->filled('kategori');

    // Menentukan halaman yang tampil: daftar, tambah, atau edit
    $edit = $editingEdukasi ?? null;
    $halamanForm = ($showCreateModal ?? false) || $edit;

    $inputClass = 'min-h-11 w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $areaClass  = $inputClass . ' py-2.5';
    $fieldClass = 'mt-1.5 w-full rounded-xl border-[1.5px] border-[#D4739A] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#B83265] focus:ring-4 focus:ring-[#E99AB7]/40';
    $labelClass = 'mb-1 block text-sm font-semibold text-[#542D3D]';
    $star = '<span class="text-[#C9517E]">*</span>';
    $errorClass = 'mt-1 text-sm text-red-600';
@endphp

@if ($halamanForm)

    {{-- ===================== HALAMAN TAMBAH / EDIT ===================== --}}
    <div class="mx-auto w-full max-w-3xl space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Edukasi Kesehatan</h1>
            <p class="mt-1 text-sm font-medium text-slate-700">Edukasi Kesehatan / {{ $edit ? 'Edit' : 'Tambah' }}</p>
        </div>

        <div class="rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <div class="rounded-t-2xl border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
                <h2 class="text-lg font-bold text-[#542D3D]">{{ $edit ? 'Edit Edukasi' : 'Tambah Edukasi' }}</h2>
                <p class="mt-0.5 text-sm text-slate-600">
                    {{ $edit ? 'Perbarui materi edukasi kesehatan.' : 'Lengkapi data materi edukasi kesehatan.' }}
                </p>
            </div>

            <form action="{{ $edit ? route('admin.edukasi.update', $edit->id_materi) : route('admin.edukasi.store') }}"
                  method="POST" enctype="multipart/form-data" class="space-y-5 p-4 sm:p-6">
                @csrf
                @if ($edit)
                    @method('PUT')
                @endif

                <div>
                    <label for="judul" class="text-sm font-semibold text-[#542D3D]">Judul Edukasi {!! $star !!}</label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul', $edit?->judul) }}" class="{{ $fieldClass }}" required>
                    @error('judul') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="kategori" class="text-sm font-semibold text-[#542D3D]">Kategori {!! $star !!}</label>
                    <select id="kategori" name="kategori" data-pink class="{{ $fieldClass }}" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($daftarKategori as $item)
                            <option value="{{ $item }}" @selected(old('kategori', $edit?->kategori) === $item)>{{ $item }}</option>
                        @endforeach
                    </select>
                    @error('kategori') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ringkasan" class="text-sm font-semibold text-[#542D3D]">Ringkasan {!! $star !!}</label>
                    <textarea id="ringkasan" name="ringkasan" rows="3" class="{{ $fieldClass }}" required>{{ old('ringkasan', $edit?->ringkasan) }}</textarea>
                    @error('ringkasan') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="isi" class="text-sm font-semibold text-[#542D3D]">Isi Materi {!! $star !!}</label>
                    <textarea id="isi" name="isi" rows="8" class="{{ $fieldClass }}" required>{{ old('isi', $edit?->isi) }}</textarea>
                    @error('isi') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="file_materi" class="text-sm font-semibold text-[#542D3D]">File Materi (PDF, opsional)</label>

                    @if ($edit?->file_materi)
                        <p class="mb-2 text-sm text-slate-600">
                            PDF saat ini:
                            <a href="{{ route('admin.edukasi.download', $edit->id_materi) }}" class="font-semibold text-[#B83265] hover:underline">Lihat PDF</a>
                        </p>
                    @endif

                    <input type="file" id="file_materi" name="file_materi" accept=".pdf,application/pdf" class="{{ $fieldClass }} file:mr-3 file:rounded-lg file:border-0 file:bg-[#FCE7F0] file:px-3 file:py-1.5 file:font-bold file:text-[#8E2059]">

                    @if ($edit)
                        <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti PDF yang sekarang.</p>
                    @endif

                    @error('file_materi') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                </div>

                <x-form-actions :cancel="route('admin.edukasi.index')" />
            </form>
        </div>
    </div>

@else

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

            <a href="{{ route('admin.edukasi.create') }}" class="sk-btn sk-btn-primary sk-btn-add">
                <span class="text-lg leading-none">+</span> Tambah Edukasi
            </a>
        </div>

        <div class="rounded-2xl border border-[#F1D5E0] bg-[#FCE7F0] p-3 sm:p-4">
            <form action="{{ route('admin.edukasi.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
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
                        :options="collect($daftarKategori)->map(fn ($i) => ['value' => $i, 'label' => $i])->values()->all()"
                        :selected="$kategoriTerpilih"
                        submit
                    />
                </div>

                <button type="submit" class="sk-btn sk-btn-primary">Cari</button>

                @if ($sedangMencari)
                    <a href="{{ route('admin.edukasi.index') }}" class="sk-btn sk-btn-secondary">Reset</a>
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
                            <a href="{{ route('admin.edukasi.show', $edukasi->id_materi) }}" class="sk-btn sk-btn-sm sk-btn-secondary " style="min-width:0">Baca</a>

                            <a href="{{ route('admin.edukasi.edit', $edukasi->id_materi) }}" class="sk-btn sk-btn-sm sk-btn-edit" style="min-width:0">Edit</a>

                            <form action="{{ route('admin.edukasi.destroy', $edukasi->id_materi) }}" method="POST" class="m-0"
                                  data-confirm-delete
                                  data-title="Apakah akan menghapus materi {{ $edukasi->judul }}?"
                                  data-text="Materi edukasi akan dihapus. Lanjutkan?"
                                  data-confirm-text="Ya, Hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="sk-btn sk-btn-sm sk-btn-delete" style="width:100%;min-width:0">Hapus</button>
                            </form>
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

@endif
@endsection