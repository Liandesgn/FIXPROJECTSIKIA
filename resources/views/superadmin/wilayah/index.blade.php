@extends('layouts.app')

@section('title', 'Kelola Wilayah Kerja')

@section('content')
@php
    $pg = $wilayahs instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $wilayahs : null;
    $total = $pg ? $pg->total() : $wilayahs->count();

    if ($pg) {
        $pg->appends(request()->query());
    }

    $daftarPuskesmas = collect($puskesmasList ?? [])->filter()->unique('id')->sortBy('nama_puskesmas')->values();

    // Daftar kecamatan untuk filter: pakai kiriman controller bila ada, jika tidak diambil dari relasi Puskesmas
    $daftarKecamatan = collect($daftarKecamatan ?? $kecamatans ?? [])
        ->whenEmpty(fn () => $daftarPuskesmas->map(fn ($p) => $p->kecamatan)->filter())
        ->unique('id')
        ->sortBy('nama_kecamatan', SORT_NATURAL | SORT_FLAG_CASE)
        ->values();

    $sedangMencari = request()->hasAny(['search', 'puskesmas_id', 'kecamatan_id']);
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Wilayah</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Kelola data Puskesmas dan wilayah kerjanya.</p>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex items-center gap-3 rounded-xl border border-[#F1D5E0] bg-white px-4 py-2.5 shadow-sm">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>
                </svg>
            </span>
            <div class="leading-tight">
                <p class="text-xs font-semibold text-slate-700">Total Puskesmas</p>
                <p class="text-xl font-bold text-[#B83265]">{{ $total }}</p>
            </div>
        </div>

        <a href="{{ route('superadmin.wilayah-kerja.create') }}" class="sk-btn sk-btn-primary sk-btn-add">
            <span class="text-lg leading-none">+</span> Tambah Wilayah
        </a>
    </div>

    <div class="rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        <div class="rounded-t-2xl border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4">
            <form method="GET" action="{{ url()->current() }}" class="flex flex-col gap-3 sm:flex-row">

                <div class="relative flex-1">
                    <label for="searchInput" class="sr-only">Cari Puskesmas</label>

                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>

                    <input id="searchInput" type="search" name="search" value="{{ request('search') }}" autocomplete="off"
                           placeholder="Cari nama Puskesmas / kecamatan"
                           class="w-full rounded-xl border-2 border-[#C9517E]/60 bg-white py-2.5 pl-11 pr-3 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
                </div>

                @if ($daftarKecamatan->isNotEmpty())
                    <div class="sm:w-64">
                        <x-filter-pink
                            name="kecamatan_id"
                            label="Filter kecamatan"
                            placeholder="Semua kecamatan"
                            :options="$daftarKecamatan->map(fn ($k) => ['value' => $k->id, 'label' => $k->nama_kecamatan])->all()"
                            :selected="request('kecamatan_id')"
                            submit
                        />
                    </div>
                @endif

                <button type="submit" class="sk-btn sk-btn-primary">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                    <tr>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">No</th>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">Kecamatan</th>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">Puskesmas</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Desa / Kelurahan</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">RW</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">RT</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($wilayahs as $puskesmas)
                        @php
                            $jumlahDesa = $puskesmas->wilayahKerja->pluck('kelurahan_desa_id')->unique()->count();
                            $jumlahRw = $puskesmas->wilayahKerja->count();
                            $jumlahRt = $puskesmas->wilayahKerja->sum(fn ($wilayah) => $wilayah->rw?->rt?->count() ?? 0);
                            $nomor = $wilayahs->firstItem() + $loop->index;
                        @endphp

                        <tr class="transition-colors hover:bg-[#FCE7F0]/50">
                            <td class="px-3 py-3.5 text-sm font-semibold text-slate-700 sm:px-4">{{ $nomor }}</td>
                            <td class="px-3 py-3.5 text-sm text-slate-800 sm:px-4">{{ $puskesmas->kecamatan?->nama_kecamatan ?? '-' }}</td>
                            <td class="px-3 py-3.5 sm:px-4"><p class="text-sm font-bold text-[#542D3D]">{{ $puskesmas->nama_puskesmas }}</p></td>
                            <td class="px-3 py-3.5 text-center text-sm font-semibold text-slate-800 sm:px-4">{{ $jumlahDesa }}</td>
                            <td class="px-3 py-3.5 text-center text-sm font-semibold text-slate-800 sm:px-4">{{ $jumlahRw }}</td>
                            <td class="px-3 py-3.5 text-center text-sm font-semibold text-slate-800 sm:px-4">{{ $jumlahRt }}</td>

                            <td class="whitespace-nowrap px-3 py-3.5 sm:px-4">
                                <div class="flex flex-nowrap items-center justify-center gap-2">
                                    <a href="{{ route('superadmin.wilayah-kerja.show', $puskesmas) }}" class="sk-btn sk-btn-sm sk-btn-secondary">Detail</a>

                                    <a href="{{ route('superadmin.wilayah-kerja.edit', $puskesmas) }}" class="sk-btn sk-btn-sm sk-btn-edit">Edit</a>

                                    <form action="{{ route('superadmin.wilayah-kerja.destroy', $puskesmas) }}" method="POST" class="m-0"
                                          data-confirm-delete
                                          data-name="{{ $puskesmas->nama_puskesmas }}"
                                          data-title="Apakah akan menghapus Puskesmas {{ preg_replace('/^(Puskesmas\s*)+/i', '', trim($puskesmas->nama_puskesmas)) }}?"
                                          data-text="Puskesmas hanya dapat dihapus jika belum memiliki data wilayah atau data terkait. Lanjutkan?"
                                          data-confirm-text="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sk-btn sk-btn-sm sk-btn-delete">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <p class="font-bold text-[#542D3D]">{{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum ada data Puskesmas.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rounded-b-2xl border-t border-[#F1D5E0] bg-white px-4 py-3">
            @if ($pg)
                <x-pagination :paginator="$pg" satuan="Puskesmas" />
            @else
                <p class="text-xs font-medium text-slate-600">Total {{ $total }} Puskesmas</p>
            @endif
        </div>
    </div>
</div>
@endsection