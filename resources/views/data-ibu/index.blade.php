
@extends('layouts.app')

@section('title', 'Data Ibu')

@section('content')


@php
    $user = auth()->user();

    $base = $base ?? match (true) {
        $user?->hasRole('ibu') => 'ibu',
        $user?->hasRole('kader') => 'kader',
        $user?->hasRole('bidan') => 'bidan',
        default => 'admin',
    };

    $isAdmin = $base === 'admin';

    $pg = $ibus instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
        ? $ibus
        : null;

    $total = $pg ? $pg->total() : $ibus->count();
    $nomorAwal = $pg ? ($pg->firstItem() ?? 1) : 1;

    if ($pg) {
        $pg->appends(request()->query());
    }

    $daftarWilayah = collect($wilayahs ?? []);

    $namaFilterWilayah = in_array($base, ['kader', 'bidan'], true)
        ? 'rw_id'
        : 'wilayah_kerja_id';

    $sedangMencari = request()->hasAny([
        'search',
        'wilayah_kerja_id',
        'rw_id',
        'status_kehamilan',
    ]);

    $inputClass = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    // Mengambil relasi.
    $relasi = function ($w, string $nama) {
        if (! $w) {
            return null;
        }

        if ($w->relationLoaded($nama)) {
            return $w->getRelation($nama);
        }

        return method_exists($w, $nama)
            ? $w->{$nama}()->first()
            : null;
    };

    // Mengambil nama Kelurahan/Desa.
    $namaDesa = function ($w) use ($relasi) {
        $d = $w ? $relasi($w, 'kelurahanDesa') : null;

        if (! $d) {
            return null;
        }

        $jenis = ucfirst(strtolower($d->jenis ?? 'Desa'));

        $nama = preg_replace(
            '/^(?:(?:Desa|Kelurahan)\s+)+/i',
            '',
            trim($d->nama_kelurahan_desa ?? '')
        );

        return trim($jenis . ' ' . $nama);
    };

    // Mengambil alamat ibu.
    $alamatDari = function ($ibu) use ($relasi, $namaDesa) {
        $wilayah = $ibu->wilayahKerja ?? null;

        $kecamatan = $wilayah
            ? $relasi($wilayah, 'masterKecamatan')
            : null;

        $rt = $ibu->rt ?? null;

        $rw = $rt
            ? $relasi($rt, 'rw')
            : null;

        $bagian = [];

        if ($kecamatan?->nama_kecamatan) {
            $bagian[] = 'Kecamatan ' . $kecamatan->nama_kecamatan;
        }

        if ($wilayah) {
            $bagian[] = $namaDesa($wilayah);
        }

        if ($rt?->nomor_rt) {
            $bagian[] = 'RT ' . $rt->nomor_rt;
        }

        if ($rw?->nomor_rw) {
            $bagian[] = 'RW ' . $rw->nomor_rw;
        }

        return implode(', ', array_filter($bagian)) ?: '-';
    };

    // Link detail sesuai role.
    $linkDetail = function ($ibu) use ($base) {
        if ($base === 'bidan') {
            return route('bidan.pemeriksaan-ibu.show', $ibu->id)
                . '?dari=data-ibu';
        }

        $routeName = $base . '.data-ibu.show';

        return \Illuminate\Support\Facades\Route::has($routeName)
            ? route($routeName, $ibu->id)
            : null;
    };

   // Label dropdown sesuai role.
$labelFilter = function ($w) use ($base, $namaDesa) {
    if (in_array($base, ['bidan', 'kader'], true)) {
        return 'Posyandu RW ' . str_pad(
            (string) ($w->nomor_rw ?? ''),
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    return $namaDesa($w) ?? 'Wilayah';
};

$placeholderFilter = in_array($base, ['bidan', 'kader'], true)
    ? 'Pilih Posyandu'
    : 'Desa/Kelurahan';


    // Nilai dropdown.
    $nilaiFilterWilayah = function ($w) {
        return $w->id;
    };
@endphp


<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Data Ibu
            </h1>

            @if ($isAdmin)
                <p class="mt-1 text-sm font-medium text-slate-700">
                    Data Master / Data Ibu
                </p>
            @endif
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        {{-- Pencarian dan filter --}}
        <div class="border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4">
            <form method="GET" action="{{ route($base.'.data-ibu.index') }}" class="flex flex-col gap-3 md:flex-row">

                <div class="relative flex-1">
                    <label for="searchInput" class="sr-only">Cari ibu</label>

                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>

                    <input
                        id="searchInput"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        autocomplete="off"
                        placeholder="Cari nama / NIK"
                        class="{{ $inputClass }} pl-11">
                </div>

                @if ($daftarWilayah->isNotEmpty())
                    <div class="md:w-64">
                        <label for="filterWilayah" class="sr-only">
                            {{ $placeholderFilter }}
                        </label>

                        <select
                            id="filterWilayah"
                            name="{{ $namaFilterWilayah }}"
                            onchange="this.form.submit()"
                            class="{{ $inputClass }}"
                        >
                            <option value="">{{ $placeholderFilter }}</option>

                            @foreach ($daftarWilayah as $w)
                                @php
                                    $nilaiW = $nilaiFilterWilayah($w);
                                @endphp

                                <option
                                    value="{{ $nilaiW }}"
                                    @selected((string) request($namaFilterWilayah) === (string) $nilaiW)
                                >
                                    {{ $labelFilter($w) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="md:w-60">
                    <label for="filterStatus" class="sr-only">
                        Filter status kehamilan
                    </label>

                    <select
                        id="filterStatus"
                        name="status_kehamilan"
                        onchange="this.form.submit()"
                        class="{{ $inputClass }}"
                    >
                        <option value="">Semua status kehamilan</option>

                        @foreach ($statuses as $s)
                            <option
                                value="{{ $s->value }}"
                                @selected(request('status_kehamilan') === $s->value)
                            >
                                {{ $s->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40">
                    Cari
                </button>
            </form>
        </div>

        {{-- Tabel Desktop --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3">No</th>
                        <th class="whitespace-nowrap px-4 py-3">Nama Ibu</th>
                        <th class="whitespace-nowrap px-4 py-3">Alamat</th>
                        <th class="whitespace-nowrap px-4 py-3">Status Kehamilan</th>
                        <th class="whitespace-nowrap px-4 py-3">Usia Kehamilan</th>
                        <th class="whitespace-nowrap px-4 py-3">Status Perhatian</th>
                        <th class="whitespace-nowrap px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($ibus as $ibu)
                        @php
                            $alamat = $alamatDari($ibu);
                            $detail = $linkDetail($ibu);
                        @endphp

                        <tr class="transition-colors hover:bg-[#FCE7F0]/50">
                            <td class="px-4 py-3.5 text-sm font-semibold text-slate-700">
                                {{ $nomorAwal + $loop->index }}
                            </td>

                            <td class="px-4 py-3.5 text-sm font-bold text-[#542D3D]">
                                {{ $ibu->user?->name ?? '-' }}
                                <span class="mt-0.5 block whitespace-nowrap text-xs font-normal text-slate-500">
                                    NIK {{ $ibu->nik ?? '-' }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 text-sm text-slate-800">
                                {{ $alamat }}
                            </td>

                            <td class="px-4 py-3.5">
                                @include('data-ibu.partials.badge', ['status' => $ibu->status_kehamilan])
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 text-sm text-slate-800">
                                {{ $ibu->usia_kehamilan_sekarang !== null ? $ibu->usia_kehamilan_sekarang . ' minggu' : '-' }}
                            </td>

                            <td class="px-4 py-3.5">
                                @if ($ibu->status_perhatian === 'Perlu Perhatian')
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Perlu Perhatian
                                    </span>
                                @elseif ($ibu->status_perhatian === 'Tidak Perlu Perhatian')
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Tidak Perlu Perhatian
                                    </span>
                                @else
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        Belum Ada Pemeriksaan
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="flex items-center justify-center gap-2">
                                    @if ($detail)
                                        <a href="{{ $detail }}" class="inline-flex h-8 items-center justify-center rounded-lg bg-[#C9517E] px-3 text-xs font-bold text-white shadow-sm hover:bg-[#B7436D]">
                                            Detail
                                        </a>
                                    @endif

                                    @if ($isAdmin)
                                        @can('ibu.update')
                                            <a href="{{ route('admin.data-ibu.edit', $ibu) }}" class="inline-flex h-8 items-center justify-center rounded-lg bg-[#E99AB7] px-3 text-xs font-bold text-[#542D3D] shadow-sm hover:bg-[#DD87A8]">
                                                Edit
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-12 text-center">
                                <p class="font-bold text-[#542D3D]">
                                    {{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum ada data ibu.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="divide-y divide-[#F7E6ED] md:hidden">
            @forelse ($ibus as $ibu)
                @php
                    $alamat = $alamatDari($ibu);
                    $detail = $linkDetail($ibu);
                @endphp

                <div class="space-y-3 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-sm font-bold text-[#542D3D]">
                            {{ $nomorAwal + $loop->index }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="break-words font-bold text-[#542D3D]">
                                {{ $ibu->user?->name ?? '-' }}
                            </p>
                            <p class="mt-1 break-all text-xs text-slate-600">
                                NIK: {{ $ibu->nik ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2 rounded-xl bg-[#FFF8FA] p-3 text-sm">
                        <div>
                            <p class="text-xs text-slate-500">Alamat</p>
                            <p class="font-medium text-slate-800">{{ $alamat }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Status Kehamilan</p>
                            <div class="mt-1">
                                @include('data-ibu.partials.badge', ['status' => $ibu->status_kehamilan])
                            </div>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Nama Anak</p>

                            @if ($ibu->anak->isNotEmpty())
                                <p class="font-medium text-slate-800">
                                    {{ $ibu->anak->count() }} Anak
                                </p>

                                @foreach ($ibu->anak as $anak)
                                    <p class="text-slate-700">
                                        {{ $loop->iteration }}. {{ $anak->nama_anak }}
                                    </p>
                                @endforeach
                            @else
                                <p class="text-slate-500">Belum ada anak</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-slate-500">Usia Kehamilan</p>
                                <p class="font-medium text-slate-800">
                                    {{ $ibu->usia_kehamilan_sekarang !== null ? $ibu->usia_kehamilan_sekarang . ' minggu' : '-' }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Status Perhatian</p>

                            @if ($ibu->status_perhatian === 'Perlu Perhatian')
                                <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                    Perlu Perhatian
                                </span>
                            @elseif ($ibu->status_perhatian === 'Tidak Perlu Perhatian')
                                <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Tidak Perlu Perhatian
                                </span>
                            @else
                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                    Belum Ada Pemeriksaan
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex justify-end gap-2">
                        @if ($detail)
                            <a href="{{ $detail }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-[#C9517E] px-4 text-xs font-bold text-white shadow-sm hover:bg-[#B7436D]">
                                Detail
                            </a>
                        @endif

                        @if ($isAdmin)
                            @can('ibu.update')
                                <a href="{{ route('admin.data-ibu.edit', $ibu) }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-[#E99AB7] px-4 text-xs font-bold text-[#542D3D] shadow-sm hover:bg-[#DD87A8]">
                                    Edit
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center">
                    <p class="font-bold text-[#542D3D]">
                        {{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum ada data ibu.' }}
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
            @if ($pg)
                <x-pagination :paginator="$pg" satuan="data" />
            @endif
        </div>
    </div>
</div>
@endsection
