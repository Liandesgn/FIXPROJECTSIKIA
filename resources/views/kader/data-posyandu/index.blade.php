@extends('layouts.app')

@section('title', 'Pendataan Anak')

@section('content')
@php
    $routePrefix = match (true) {
        request()->routeIs('bidan.*') => 'bidan',
        request()->routeIs('kader.*') => 'kader',
        default => 'admin',
    };

    // Judul halaman
    $judulHalaman = $routePrefix === 'bidan' ? 'Posyandu Anak' : 'Pendataan Anak';
    $remahRoti    = $routePrefix === 'bidan' ? 'Posyandu' : 'Pendataan Posyandu';

    if (method_exists($anakList, 'appends')) {
        $anakList->appends(request()->query());
    }

    $nomorAwal = $anakList->firstItem() ?? 1;

    $sedangMencari = request()->hasAny([
        'search',
        'status',
        'periode',
        'kegiatan',
    ]);

    $pilihClass = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3 py-2.5 text-sm font-semibold text-gray-900 outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    $btnAksi = 'inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg px-3 text-xs font-bold shadow-sm transition focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40';

    // Pilihan status
    $opsiStatus = [
        'normal'        => 'Normal',
        'waspada'       => 'Normal (Waspada)',
        'pendek'        => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
    ];

    // Samakan penulisan status dari server
    $kunciStatus = function ($s) {
        $t = strtolower(str_replace('_', ' ', (string) $s));

        return match (true) {
            $t === '' => '',
            str_contains($t, 'belum') => 'belum',
            str_contains($t, 'sangat') => 'sangat_pendek',
            str_contains($t, 'waspada') => 'waspada',
            str_contains($t, 'pendek') => 'pendek',
            str_contains($t, 'normal') => 'normal',
            default => $t,
        };
    };

    $infoStatus = [
        'normal'        => ['Normal', 'bg-green-100 text-green-700'],
        'waspada'       => ['Normal (Waspada)', 'bg-yellow-100 text-yellow-700'],
        'pendek'        => ['Pendek (Stunting)', 'bg-orange-100 text-orange-700'],
        'sangat_pendek' => ['Sangat Pendek (Stunting Berat)', 'bg-red-100 text-red-700'],
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            {{ $judulHalaman }}
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            {{ $remahRoti }}
        </p>
    </div>

    @foreach (['success' => 'border-green-200 bg-green-50 text-green-800', 'warning' => 'border-amber-200 bg-amber-50 text-amber-800'] as $tipe => $warnaPesan)
        @if (session($tipe))
            <div class="rounded-xl border px-4 py-3 text-sm font-medium {{ $warnaPesan }}">
                {{ session($tipe) }}
            </div>
        @endif
    @endforeach

    {{-- Kegiatan hari ini (kiri) dan ringkasan (kanan) --}}
    @if (in_array($routePrefix, ['bidan', 'kader'], true))
    <div class="grid gap-3 {{ $selectedKegiatanId ? 'lg:grid-cols-[minmax(0,1fr)_22rem]' : '' }}">
    {{-- Informasi kegiatan Posyandu hari ini --}}
@if (in_array($routePrefix, ['bidan', 'kader'], true))
    <div class="rounded-2xl border border-[#F1D5E0] bg-white px-5 py-4 shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md">
        @if ($jadwalPosyanduTerpilih)
            @php
                $kegiatan = $jadwalPosyanduTerpilih->kegiatan;
                $jadwal = $jadwalPosyanduTerpilih->jadwal;

                $namaKegiatan = $kegiatan?->jenis_kegiatan
                    ?? 'Kegiatan Posyandu';

                $lokasi = $jadwal?->lokasi
                    ?? $kegiatan?->lokasi
                    ?? '-';
            @endphp

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#542D3D]">
                        {{ $namaKegiatan }}
                    </h2>

                    <p class="mt-1 text-sm font-medium text-slate-700">
                        Kegiatan
                        {{ $jadwal?->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->format('d/m/Y') : '-' }}
                        - {{ $lokasi }}
                    </p>

                    <p class="mt-0.5 text-xs font-medium text-slate-600">
                        Pukul
                        {{ $jadwal?->waktu ? \Carbon\Carbon::parse($jadwal->waktu)->format('H:i') : '-' }}
                    </p>
                </div>

                @php
                    $waktuMulai = ($jadwal?->tanggal && $jadwal?->waktu)
                        ? \Carbon\Carbon::parse($jadwal->tanggal)->setTimeFromTimeString($jadwal->waktu)
                        : null;
                    $sedangBerlangsung = $waktuMulai && $waktuMulai->between(now()->copy()->subHours(24), now());
                @endphp
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold {{ $sedangBerlangsung ? 'border-green-300 bg-green-50 text-green-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                    <span class="h-2 w-2 rounded-full {{ $sedangBerlangsung ? 'bg-green-500' : 'bg-slate-400' }}" aria-hidden="true"></span>
                    {{ $sedangBerlangsung ? 'Berlangsung' : 'Selesai' }}
                </span>
            </div>
        @elseif ($kegiatanHariIni->isNotEmpty())
            <div>
                <h2 class="text-base font-bold text-[#542D3D]">
                    Informasi Kegiatan Posyandu Hari Ini
                </h2>

                <p class="mt-1 text-sm font-medium text-slate-700">
                    Silakan pilih kegiatan Posyandu yang ingin dibuka.
                </p>
            </div>
        @else
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#542D3D]">
                        Informasi Kegiatan Posyandu Hari Ini
                    </h2>

                    <p class="mt-1 text-sm font-medium text-slate-700">
                        Tidak ada kegiatan Posyandu yang sedang berlangsung.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                    Tidak Ada Kegiatan
                </span>
            </div>
        @endif
    </div>
@endif

    @if (in_array($routePrefix, ['bidan', 'kader'], true) && $selectedKegiatanId)
        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col justify-center rounded-2xl border border-green-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-2xl font-bold leading-none text-green-700">{{ $jumlahSudahDiperiksa }}</p>
                <p class="mt-2 text-sm font-bold text-[#542D3D]">Sudah diinput</p>
                <p class="text-xs font-medium text-slate-500">Anak hadir</p>
            </div>
            <div class="flex flex-col justify-center rounded-2xl border border-amber-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-2xl font-bold leading-none text-amber-600">{{ $jumlahBelumDiperiksa }}</p>
                <p class="mt-2 text-sm font-bold text-[#542D3D]">Belum diinput</p>
                <p class="text-xs font-medium text-slate-500">Anak belum diperiksa</p>
            </div>
        </div>
    @endif
    </div>
    @endif

    {{-- Daftar --}}
<div class="rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

    {{-- Pencarian + filter --}}
    <div class="border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4 rounded-t-2xl">

        <form action="{{ route($routePrefix . '.data-posyandu.index') }}" method="GET"
                  class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1.6fr)_minmax(0,1.2fr)_minmax(0,1fr)_auto] md:items-center">
                <div class="relative">
                    <label for="searchInput" class="sr-only">Cari nama / NIK</label>
                    <input id="searchInput" type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NIK"
                           class="w-full rounded-xl border-2 border-[#C9517E]/60 bg-white py-2.5 pl-3.5 pr-10 text-sm font-medium text-gray-900 outline-none focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
                    @if (request()->filled('search'))
                        <a href="{{ route($routePrefix . '.data-posyandu.index', request()->except('search', 'page')) }}"
                           aria-label="Reset pencarian"
                           class="absolute right-2 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full text-gray-500 hover:bg-[#FCE7F0] hover:text-[#C9517E]">&times;</a>
                    @endif
                </div>

                <x-filter-pink
                    name="status"
                    label="Filter status"
                    placeholder="Semua Status"
                    :options="collect($opsiStatus)->map(fn ($label, $nilai) => ['value' => $nilai, 'label' => $label])->values()->all()"
                    :selected="request('status')"
                />

                <x-periode-pink name="periode" :value="request('periode')" clearable />

                <button type="submit" class="sk-btn sk-btn-primary">Cari</button>
            </form>

        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                    <tr>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">No</th>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">Anak</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 md:table-cell">NIK</th>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">Usia</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Status</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($anakList as $anak)
                        @php
                            $usia = $anak->tgl_lahir
                                ? \Carbon\Carbon::parse($anak->tgl_lahir)->diff(now())
                                : null;

                            $kunci = $kunciStatus($anak->status_stunting);

                            if ($kunci === 'normal' && $anak->tingkat_risiko === 'sedang') {
                                $kunci = 'waspada';
                            }

                            [$labelStatus, $warnaStatus] = $infoStatus[$kunci]
                                ?? [
                                    ($anak->status_stunting ?: 'Sudah Diperiksa'),
                                    'bg-slate-100 text-slate-600'
                                ];
                        @endphp

                        <tr class="transition hover:bg-[#FCE7F0]/50">
                            <td class="px-3 py-3.5 text-sm font-semibold text-slate-700 sm:px-4">
                                {{ $nomorAwal + $loop->index }}
                            </td>

                            <td class="px-3 py-3.5 sm:px-4">
                                <p class="break-words text-sm font-bold text-[#542D3D]">
                                    {{ $anak->nama_anak }}
                                </p>

                                <p class="text-xs text-slate-700">
                                    {{ $anak->jenis_kelamin ?? '-' }}
                                </p>

                                <p class="text-xs text-slate-700 md:hidden">
                                    {{ $anak->nik_anak ?? '-' }}
                                </p>
                            </td>

                            <td class="hidden whitespace-nowrap px-4 py-3.5 text-sm text-slate-800 md:table-cell">
                                {{ $anak->nik_anak ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-3.5 text-sm text-slate-800 sm:px-4">
                                @if ($usia)
                                    {{ ($usia->y * 12) + $usia->m }} bulan
                                @else
                                    -
                                @endif
                            </td>

                            <td class="px-3 py-3.5 text-center sm:px-4">
                                @if (!$anak->pemeriksaan_id)
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                                        Belum Diperiksa
                                    </span>
                                @else
                                    <span class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $warnaStatus }}">
                                        {{ $labelStatus }}
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-3.5 sm:px-4">
                                <div class="flex items-center justify-center gap-2">

                                    @if (in_array($routePrefix, ['bidan', 'kader'], true))
                                        @php
                                            $aksi = null;
                                            $keterangan = null;

                                            if (! $selectedKegiatanId) {
                                                $keterangan = 'Tidak Ada Kegiatan';
                                            } elseif ($routePrefix === 'kader') {
                                                if (! $anak->pemeriksaan_id) {
                                                    $aksi = 'Input';
                                                } elseif ((int) $anak->kader_id === (int) auth()->user()->kader?->id) {
                                                    $aksi = 'Edit';
                                                } else {
                                                    $keterangan = 'Sudah Diinput';
                                                }
                                            } else {
                                                if (! $anak->pemeriksaan_id) {
                                                    $keterangan = 'Menunggu Kader';
                                                } else {
                                                    $aksi = $anak->bidan_id ? 'Edit' : 'Input';
                                                }
                                            }

                                            $url = null;

                                            if ($aksi) {
                                                $url = $anak->pemeriksaan_id
                                                    ? route($routePrefix . '.data-posyandu.pemeriksaan.edit', [
                                                        'kegiatan' => $selectedKegiatanId,
                                                        'anak' => $anak->anak_id,
                                                        'pemeriksaan' => $anak->pemeriksaan_id,
                                                    ])
                                                    : route($routePrefix . '.data-posyandu.pemeriksaan.create', [
                                                        'kegiatan' => $selectedKegiatanId,
                                                        'anak' => $anak->anak_id,
                                                    ]);
                                            }
                                        @endphp

                                        @if ($aksi)
                                            <a href="{{ $url }}"
                                               class="sk-btn sk-btn-sm {{ $aksi === 'Edit' ? 'sk-btn-edit' : 'sk-btn-input' }}">
                                                {{ $aksi }}
                                            </a>
                                        @else
                                            <span class="{{ $btnAksi }} cursor-not-allowed bg-slate-100 text-slate-400">
                                                {{ $keterangan }}
                                            </span>
                                        @endif
                                    @endif

                                    <a href="{{ route($routePrefix . '.data-anak.show', $anak->anak_id) }}{{ $routePrefix === 'bidan' ? '?dari=posyandu' : '' }}"
                                       class="sk-btn sk-btn-sm sk-btn-secondary">
                                        Detail
                                    </a>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="font-bold text-[#542D3D]">
                                    {{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum Ada Data Anak' }}
                                </p>

                                @unless ($sedangMencari)
                                    <p class="mt-1 text-sm font-medium text-slate-600">
                                        Belum terdapat anak yang terdaftar di wilayah kerja Anda.
                                    </p>
                                @endunless
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="rounded-b-2xl border-t border-[#F1D5E0] bg-white px-4 py-3">
            @php
                $pg = $anakList;
            @endphp

            <x-pagination :paginator="$pg" satuan="anak" />
        </div>
    </div>

</div>
@endsection