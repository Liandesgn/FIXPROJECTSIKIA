@extends('layouts.app')

@section('title', 'Jadwal')

@section('content')
@php
    // Jadwal terbaru di atas, yang lama di bawah
    $urutkan = fn ($daftar) => collect($daftar ?? [])
        ->sortByDesc(fn ($j) => ($j->tanggal ? \Carbon\Carbon::parse($j->tanggal)->format('Y-m-d') : '') . ' ' . ($j->waktu ?? ''))
        ->values();

    $jadwalPemeriksaan = $urutkan($jadwalPemeriksaan ?? []);
    $jadwalPosyandu    = $urutkan($jadwalPosyandu ?? []);

    $formatTanggal = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('l, d/m/Y') : '-';
    $formatWaktu   = fn ($w) => $w ? \Carbon\Carbon::parse($w)->format('H.i') : '-';

    // Gaya bersama (sama dengan jadwal Bidan dan Kader)
    $kartu  = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
    $kepala = 'border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-4 py-3 sm:px-5 sm:py-3.5';

    $ikonKosong = '<svg class="mx-auto mb-3 h-10 w-10 text-[#E99AB7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/></svg>';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-4 sm:space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-xl font-bold tracking-tight text-[#542D3D] sm:text-2xl lg:text-3xl">Jadwal</h1>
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

    {{-- Pemeriksaan Ibu Hamil --}}
    <div data-panel="pemeriksaan" role="tabpanel" aria-labelledby="tab-pemeriksaan" class="space-y-3 sm:space-y-4">

        @forelse ($jadwalPemeriksaan as $jadwal)
            @php
                $baris = [
                    'Tanggal'         => $formatTanggal($jadwal->tanggal),
                    'Waktu'           => $formatWaktu($jadwal->waktu),
                    'Lokasi'          => $jadwal->lokasi ?: '-',
                    'Bidan Pemeriksa' => $jadwal->jadwalPemeriksaan?->bidan?->user?->name ?? 'Belum ditentukan',
                    'Catatan'         => $jadwal->jadwalPemeriksaan?->catatan ?: '-',
                ];
            @endphp

            <article class="{{ $kartu }}">
                <header class="{{ $kepala }}">
                    <h3 class="text-sm font-bold text-[#542D3D] sm:text-base">{{ $jadwal->jenis_kegiatan }}</h3>
                </header>

                <dl class="divide-y divide-[#F7E6ED] px-4 sm:px-5">
                    @foreach ($baris as $label => $nilai)
                        <div class="flex flex-col gap-0.5 py-2.5 text-sm sm:flex-row sm:gap-4 sm:py-3">
                            <dt class="shrink-0 font-semibold text-slate-600 sm:w-2/5">{{ $label }}</dt>
                            <dd class="min-w-0 break-words font-semibold text-[#542D3D] sm:w-3/5">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        @empty
            <div class="{{ $kartu }} px-4 py-10 text-center sm:py-12">
                {!! $ikonKosong !!}
                <p class="font-bold text-[#542D3D]">Belum ada jadwal</p>
            </div>
        @endforelse

    </div>

    {{-- Posyandu --}}
    <div data-panel="posyandu" role="tabpanel" aria-labelledby="tab-posyandu" class="hidden space-y-3 sm:space-y-4">

        @forelse ($jadwalPosyandu as $jadwal)
            @php
                $baris = [
                    'Tanggal'         => $formatTanggal($jadwal->tanggal),
                    'Waktu'           => $formatWaktu($jadwal->waktu),
                    'Lokasi'          => $jadwal->lokasi ?: '-',
                    'Kader'           => $jadwal->jadwalPosyandu?->kader?->user?->name ?? 'Belum ditentukan',
                    'Bidan Pemeriksa' => $jadwal->jadwalPosyandu?->bidan?->user?->name ?? 'Belum ditentukan',
                    'RW'              => $jadwal->jadwalPosyandu?->kegiatan?->rw?->nomor_rw
                        ? 'RW ' . $jadwal->jadwalPosyandu->kegiatan->rw->nomor_rw
                        : '-',
                ];
            @endphp

            <article class="{{ $kartu }}">
                <header class="{{ $kepala }}">
                    <h3 class="text-sm font-bold text-[#542D3D] sm:text-base">{{ $jadwal->jenis_kegiatan }}</h3>
                </header>

                <dl class="divide-y divide-[#F7E6ED] px-4 sm:px-5">
                    @foreach ($baris as $label => $nilai)
                        <div class="flex flex-col gap-0.5 py-2.5 text-sm sm:flex-row sm:gap-4 sm:py-3">
                            <dt class="shrink-0 font-semibold text-slate-600 sm:w-2/5">{{ $label }}</dt>
                            <dd class="min-w-0 break-words font-semibold text-[#542D3D] sm:w-3/5">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        @empty
            <div class="{{ $kartu }} px-4 py-10 text-center sm:py-12">
                {!! $ikonKosong !!}
                <p class="font-bold text-[#542D3D]">Belum ada jadwal</p>
            </div>
        @endforelse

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

    tabs.forEach(function (t) {
        t.addEventListener('click', function () { gantiTab(t.dataset.tab); });
    });

    gantiTab('pemeriksaan');
});
</script>
@endpush