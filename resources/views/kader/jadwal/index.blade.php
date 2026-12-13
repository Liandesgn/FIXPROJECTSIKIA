@extends('layouts.app')

@section('title', 'Jadwal Posyandu')

@section('content')
@php
    // Data dari controller; mendukung nama variabel lama maupun baru
    $daftar = collect($jadwalPosyandu ?? $jadwalMendatang ?? []);

    // Jadwal terbaru di atas, yang lama di bawah
    $daftar = $daftar
        ->sortByDesc(fn ($j) => ($j->tanggal ? \Carbon\Carbon::parse($j->tanggal)->format('Y-m-d') : '') . ' ' . ($j->waktu ?? ''))
        ->values();

    // Daftar RW untuk filter: dari controller, atau dari data jadwal bila kosong
    $opsiRw = collect($daftarRw ?? [])->pluck('nomor_rw')->filter()->unique()->sort()->values();

    if ($opsiRw->isEmpty()) {
        $opsiRw = $daftar
            ->map(fn ($j) => $j->jadwalPosyandu?->kegiatan?->rw?->nomor_rw)
            ->filter()->unique()->sort()->values();
    }

    $formatTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('l, d/m/Y') : '-';
    $formatWaktu   = fn ($w) => $w ? \Carbon\Carbon::parse($w)->format('H.i') : '-';

    // Gaya bersama (sama dengan jadwal Bidan dan Ibu)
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
            Lihat jadwal kegiatan Posyandu di wilayah kerja Anda.
        </p>
    </div>

    {{-- Judul daftar dan jumlah jadwal --}}
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-base font-bold text-[#542D3D] sm:text-lg">Jadwal Posyandu</h2>

        <span data-jumlah class="rounded-full bg-[#FCE7F0] px-3 py-1 text-xs font-bold text-[#C9517E] sm:text-sm">
            {{ $daftar->count() }} Jadwal
        </span>
    </div>

    <div data-panel class="space-y-4">

        {{-- Pencarian, RW, dan kalender tanggal --}}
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

        {{-- Daftar jadwal Posyandu --}}
        <div class="space-y-3 sm:space-y-4">
            <div class="overflow-x-auto rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
            <table class="w-full text-left text-sm max-md:block">
                <thead class="bg-[#FCE7F0] text-xs font-bold text-[#542D3D] max-md:hidden"><tr><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Lokasi</th><th class="px-4 py-3">Kader</th><th class="px-4 py-3">Bidan pemeriksa</th></tr></thead>
                <tbody class="divide-y divide-[#F1D5E0] max-md:block">
            @foreach ($daftar as $jadwal)
                @php
                    $detail    = $jadwal->jadwalPosyandu;
                    $kegiatan  = $detail?->kegiatan;
                    $rw        = $kegiatan?->rw;
                    $namaKader = $detail?->kader?->user?->name ?? '-';
                    $namaBidan = $detail?->bidan?->user?->name ?? '-';

                    $baris = [
                        'Tanggal'         => $formatTanggal($jadwal->tanggal),
                        'Waktu'           => $formatWaktu($jadwal->waktu),
                        'Lokasi'          => $jadwal->lokasi ?? $kegiatan?->lokasi ?? '-',
                        'Kader'           => $namaKader,
                        'Bidan Pemeriksa' => $namaBidan,
                    ];

                    $judulKegiatan = $kegiatan?->jenis_kegiatan ?? $jadwal->jenis_kegiatan ?? 'Kegiatan Posyandu';

                    $teksCari = strtolower(
                        $judulKegiatan . ' ' . ($jadwal->lokasi ?? '') . ' ' . $namaKader . ' ' . $namaBidan . ' ' . ($rw?->nomor_rw ?? '')
                    );
                @endphp

                <tr data-item
                         data-cari="{{ $teksCari }}"
                         data-rw="{{ $rw?->nomor_rw ?? '' }}"
                         data-tanggal="{{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d') : '' }}"
                         class="align-top transition hover:bg-[#FCE7F0]/40 max-md:block max-md:py-2">
                    <td class="px-4 py-2 font-bold text-[#542D3D] max-md:block md:py-3">{{ $judulKegiatan }}</td>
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

            <div data-kosong class="{{ $kartu }} px-4 py-10 text-center sm:py-12 {{ $daftar->isEmpty() ? '' : 'hidden' }}">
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

    var panel = document.querySelector('[data-panel]');
    var jumlah = document.querySelector('[data-jumlah]');

    function terapkan() {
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

        if (jumlah) jumlah.textContent = tampil + ' Jadwal';
    }

    panel.addEventListener('input', terapkan);
    panel.addEventListener('change', terapkan);
    terapkan();
});
</script>
@endpush