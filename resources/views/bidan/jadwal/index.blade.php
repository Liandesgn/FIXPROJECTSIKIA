@extends('layouts.app')

@section('title', 'Jadwal')

@section('content')
@php
    // Jadwal Pemeriksaan Ibu Hamil hanya H-3 sampai Hari H
$hariIni = \Carbon\Carbon::today();
$batasAwal = $hariIni->copy()->subDays(3);

$jadwalPemeriksaan = collect($jadwalPemeriksaan ?? [])
    ->filter(function ($jadwal) use ($hariIni, $batasAwal) {
        if (!$jadwal->tanggal) {
            return false;
        }

        $tanggal = \Carbon\Carbon::parse($jadwal->tanggal)->startOfDay();

        return $tanggal->betweenIncluded($batasAwal, $hariIni);
    })
    ->sortByDesc(fn ($j) => \Carbon\Carbon::parse($j->tanggal)->format('Y-m-d') . ' ' . ($j->waktu ?? ''))
    ->values();

// Jadwal Posyandu tetap seperti sebelumnya
$jadwalPosyandu = collect($jadwalPosyandu ?? [])
    ->sortByDesc(fn ($j) => ($j->tanggal ? \Carbon\Carbon::parse($j->tanggal)->format('Y-m-d') : '') . ' ' . ($j->waktu ?? ''))
    ->values();

    // Daftar RW untuk filter: dari controller, atau dari data jadwal bila kosong
    $opsiRw = collect($daftarRw ?? [])->pluck('nomor_rw')->filter()->unique()->sort()->values();

    if ($opsiRw->isEmpty()) {
        $opsiRw = $jadwalPosyandu
            ->map(fn ($j) => $j->jadwalPosyandu?->kegiatan?->rw?->nomor_rw)
            ->filter()->unique()->sort()->values();
    }

    $formatTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('l, d/m/Y') : '-';
    $formatWaktu   = fn ($w) => $w ? \Carbon\Carbon::parse($w)->format('H.i') : '-';

    // Gaya bersama
    $kartu  = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
    $kepala = 'border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-4 py-3 sm:px-5 sm:py-3.5';
    $band   = 'rounded-2xl border border-[#F1D5E0] bg-[#FCE7F0] p-3 sm:p-4';
    $kontrol = 'min-h-11 w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3 text-sm font-semibold text-gray-900 outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    $ikonCari = '<svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>';
    $ikonKosong = '<svg class="mx-auto mb-3 h-10 w-10 text-[#E99AB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/></svg>';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-4 sm:space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-xl font-bold tracking-tight text-[#542D3D] sm:text-2xl lg:text-3xl">Jadwal</h1>
        <p class="mt-1 text-xs font-medium text-slate-700 sm:text-sm">
            Informasi jadwal pemeriksaan ibu hamil dan kegiatan Posyandu di wilayah kerja Anda.
        </p>
    </div>

    {{-- Tab --}}
    <div class="flex w-full gap-1.5 overflow-x-auto rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-fit"
         role="tablist" aria-label="Jenis jadwal">

        <button type="button" id="tab-pemeriksaan" role="tab" aria-selected="true" data-tab="pemeriksaan"
                class="min-h-10 flex-1 whitespace-nowrap rounded-xl bg-[#C9517E] px-4 py-2 text-xs font-semibold text-white shadow-sm transition sm:flex-none sm:text-sm">
            Pemeriksaan Ibu Hamil
        </button>

        <button type="button" id="tab-posyandu" role="tab" aria-selected="false" data-tab="posyandu"
                class="min-h-10 flex-1 whitespace-nowrap rounded-xl px-4 py-2 text-xs font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0] sm:flex-none sm:text-sm">
            Posyandu
        </button>
    </div>

    {{-- ===================== TAB PEMERIKSAAN IBU HAMIL ===================== --}}
    <div data-panel="pemeriksaan" role="tabpanel" aria-labelledby="tab-pemeriksaan" class="space-y-4">

        <div class="{{ $band }}">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative min-w-0 flex-1">
                    <label for="cari-pemeriksaan" class="sr-only">Cari pemeriksaan</label>
                    {!! $ikonCari !!}
                    <input type="search" id="cari-pemeriksaan" data-f-cari autocomplete="off"
                           placeholder="Cari Pemeriksaan" class="{{ $kontrol }} pl-11 font-medium placeholder:text-slate-500">
                </div>

                <div class="sm:w-1/3 lg:w-1/4">
                    <label for="tanggal-pemeriksaan" class="sr-only">Pilih tanggal pemeriksaan</label>
                    <input type="date" id="tanggal-pemeriksaan" data-f-tanggal title="Pilih tanggal pemeriksaan" class="{{ $kontrol }}">
                </div>
            </div>
        </div>

        <div class="space-y-3 sm:space-y-4">
            <div class="overflow-x-auto rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <table class="w-full text-left text-sm max-md:block">
                <thead class="bg-[#FCE7F0] text-xs font-bold text-[#542D3D] max-md:hidden"><tr><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Lokasi</th><th class="px-4 py-3">Bidan pemeriksa</th><th class="px-4 py-3">Catatan</th><th class="px-4 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y divide-[#F1D5E0] max-md:block">
            @foreach ($jadwalPemeriksaan as $jadwal)
                @php
                    $detail    = $jadwal->jadwalPemeriksaan;
                    $namaBidan = $detail?->bidan?->user?->name ?? '-';
                    $catatan   = $detail?->catatan ?: '-';

                    $baris = [
                        'Tanggal'         => $formatTanggal($jadwal->tanggal),
                        'Waktu'           => $formatWaktu($jadwal->waktu),
                        'Lokasi'          => $jadwal->lokasi ?? '-',
                        'Bidan Pemeriksa' => $namaBidan,
                        'Catatan'         => $catatan,
                    ];

                    $teksCari = strtolower(
                        ($jadwal->jenis_kegiatan ?? '') . ' ' . ($jadwal->lokasi ?? '') . ' ' . $namaBidan . ' ' . ($detail?->catatan ?? '')
                    );
                @endphp

                <tr data-item
                         data-cari="{{ $teksCari }}"
                         data-tanggal="{{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d') : '' }}"
                         class="align-top transition hover:bg-[#FCE7F0]/40 max-md:block max-md:py-2">
                    <td class="px-4 py-2 font-bold text-[#542D3D] max-md:block md:py-3">{{ $jadwal->jenis_kegiatan ?? 'Pemeriksaan Ibu Hamil' }}</td>
                    @foreach ($baris as $label => $nilai)
                        <td class="px-4 py-1.5 text-slate-700 max-md:flex max-md:justify-between max-md:gap-4 md:py-3">
                            <span class="shrink-0 font-semibold text-slate-500 md:hidden">{{ $label }}</span>
                            <span class="break-words max-md:text-right">{{ $nilai }}</span>
                        </td>
                    @endforeach
                    <td class="px-4 py-2 max-md:block md:py-3">
                    @if ($detail)
    <div class="">

        @if (\Carbon\Carbon::parse($jadwal->tanggal)->isToday())
            <a href="{{ route('bidan.pemeriksaan-ibu.index', [
                'jadwal_pemeriksaan' => $detail->id_jadwal_pemeriksaan
            ]) }}"
               class="inline-flex items-center justify-center rounded-lg bg-[#C9517E] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#B7436D]">
                Pilih Ibu untuk Diperiksa
            </a>
        @else
            <span class="inline-flex items-center rounded-lg bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-500">
                Jadwal belum dapat digunakan untuk pemeriksaan
            </span>
        @endif

    </div>
@endif
                    </td>
                </tr>
            @endforeach
                </tbody>
            </table>
            </div>

            <div data-kosong class="{{ $kartu }} px-4 py-10 text-center sm:py-12 {{ $jadwalPemeriksaan->isEmpty() ? '' : 'hidden' }}">
                {!! $ikonKosong !!}
                <p class="font-bold text-[#542D3D]">Belum ada jadwal pemeriksaan ibu hamil atau jadwal tidak ditemukan.</p>
            </div>
        </div>
    </div>

    {{-- ===================== TAB POSYANDU ===================== --}}
    <div data-panel="posyandu" role="tabpanel" aria-labelledby="tab-posyandu" class="hidden space-y-4">

        <div class="{{ $band }}">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative min-w-0 flex-1">
                    <label for="cari-posyandu" class="sr-only">Cari Posyandu</label>
                    {!! $ikonCari !!}
                    <input type="search" id="cari-posyandu" data-f-cari autocomplete="off"
                           placeholder="Cari Posyandu" class="{{ $kontrol }} pl-11 font-medium placeholder:text-slate-500">
                </div>

                <div class="sm:w-1/4 lg:w-1/6">
                    <label for="rw-posyandu" class="sr-only">Filter RW</label>
                    <select id="rw-posyandu" data-f-rw class="{{ $kontrol }}">
                        <option value="">RW</option>
                        @foreach ($opsiRw as $nomorRw)
                            <option value="{{ $nomorRw }}">RW {{ $nomorRw }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:w-1/3 lg:w-1/4">
                    <label for="tanggal-posyandu" class="sr-only">Pilih tanggal Posyandu</label>
                    <input type="date" id="tanggal-posyandu" data-f-tanggal title="Pilih tanggal Posyandu" class="{{ $kontrol }}">
                </div>
            </div>
        </div>

        <div class="space-y-3 sm:space-y-4">
            <div class="overflow-x-auto rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <table class="w-full text-left text-sm max-md:block">
                <thead class="bg-[#FCE7F0] text-xs font-bold text-[#542D3D] max-md:hidden"><tr><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Lokasi</th><th class="px-4 py-3">Kader</th><th class="px-4 py-3">Bidan pemeriksa</th><th class="px-4 py-3">RW</th></tr></thead>
                <tbody class="divide-y divide-[#F1D5E0] max-md:block">
            @foreach ($jadwalPosyandu as $jadwal)
                @php
                    $detail    = $jadwal->jadwalPosyandu;
                    $rw        = $detail?->kegiatan?->rw;
                    $namaKader = $detail?->kader?->user?->name ?? '-';
                    $namaBidan = $detail?->bidan?->user?->name ?? '-';

                    $baris = [
                        'Tanggal'         => $formatTanggal($jadwal->tanggal),
                        'Waktu'           => $formatWaktu($jadwal->waktu),
                        'Lokasi'          => $jadwal->lokasi ?? '-',
                        'Kader'           => $namaKader,
                        'Bidan Pemeriksa' => $namaBidan,
                        'RW'              => $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : '-',
                    ];

                    $teksCari = strtolower(
                        ($jadwal->jenis_kegiatan ?? '') . ' ' . ($jadwal->lokasi ?? '') . ' ' . $namaKader . ' ' . $namaBidan . ' ' . ($rw?->nomor_rw ?? '')
                    );
                @endphp

                <tr data-item
                         data-cari="{{ $teksCari }}"
                         data-rw="{{ $rw?->nomor_rw ?? '' }}"
                         data-tanggal="{{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d') : '' }}"
                         class="align-top transition hover:bg-[#FCE7F0]/40 max-md:block max-md:py-2">
                    <td class="px-4 py-2 font-bold text-[#542D3D] max-md:block md:py-3">{{ $jadwal->jenis_kegiatan ?? 'Kegiatan Posyandu' }}</td>
                    @foreach ($baris as $label => $nilai)
                        <td class="px-4 py-1.5 text-slate-700 max-md:flex max-md:justify-between max-md:gap-4 md:py-3">
                            <span class="shrink-0 font-semibold text-slate-500 md:hidden">{{ $label }}</span>
                            <span class="break-words max-md:text-right">{{ $nilai }}</span>
                        </td>
                    @endforeach
                </tr>
            @endforeach
                </tbody>
            </table>
            </div>

            <div data-kosong class="{{ $kartu }} px-4 py-10 text-center sm:py-12 {{ $jadwalPosyandu->isEmpty() ? '' : 'hidden' }}">
                {!! $ikonKosong !!}
                <p class="font-bold text-[#542D3D]">Belum ada jadwal Posyandu atau jadwal tidak ditemukan.</p>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    var tabs = document.querySelectorAll('[data-tab]');
    var panels = document.querySelectorAll('[data-panel]');

    function gantiTab(nama) {
        tabs.forEach(function (t) {
            var aktif = t.dataset.tab === nama;

            t.classList.toggle('bg-[#C9517E]', aktif);
            t.classList.toggle('text-white', aktif);
            t.classList.toggle('shadow-sm', aktif);
            t.classList.toggle('text-[#542D3D]', !aktif);
            t.classList.toggle('hover:bg-[#FCE7F0]', !aktif);
            t.setAttribute('aria-selected', String(aktif));
        });

        panels.forEach(function (p) {
            p.classList.toggle('hidden', p.dataset.panel !== nama);
        });
    }

    function terapkan(panel) {
        var cari = panel.querySelector('[data-f-cari]');
        var rwEl = panel.querySelector('[data-f-rw]');
        var tglEl = panel.querySelector('[data-f-tanggal]');

        var kata = cari ? cari.value.toLowerCase().trim() : '';
        var rw = rwEl ? rwEl.value : '';
        var tgl = tglEl ? tglEl.value : '';
        var tampil = 0;

        panel.querySelectorAll('[data-item]').forEach(function (el) {
            var cocok = (el.dataset.cari || '').indexOf(kata) !== -1
                && (!rw || el.dataset.rw === rw)
                && (!tgl || el.dataset.tanggal === tgl);

            el.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });

        var kosong = panel.querySelector('[data-kosong]');
        if (kosong) kosong.classList.toggle('hidden', tampil > 0);
    }

    tabs.forEach(function (t) {
        t.addEventListener('click', function () { gantiTab(t.dataset.tab); });
    });

    panels.forEach(function (panel) {
        panel.addEventListener('input', function () { terapkan(panel); });
        panel.addEventListener('change', function () { terapkan(panel); });
        terapkan(panel);
    });

    gantiTab('pemeriksaan');
});
</script>
@endpush