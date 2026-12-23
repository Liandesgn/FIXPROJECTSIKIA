@extends('layouts.app')

@section('title', 'Konsultasi')

@section('content')
<x-tema-konsultasi />
<div class="min-h-screen bg-white px-5 py-5 sm:px-7">

    {{-- Judul --}}
    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">Konsultasi</h1>
        <p class="mt-1 text-xs text-gray-600">Konsultasi</p>
    </div>

    {{-- Dua panel --}}
    <div class="grid w-full max-w-[1050px] grid-cols-1 gap-3 lg:grid-cols-[280px_minmax(0,1fr)]">

        {{-- Panel kiri: daftar Ibu --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">

            <div class="border-b border-gray-200 p-3">
                <div class="relative">
                    <input id="cari-konsultasi"
                           type="text"
                           placeholder="Cari nama Ibu..."
                           class="h-10 w-full rounded-lg border border-gray-200 px-3 text-[13px] outline-none focus:border-[#C9517E] focus:ring-1 focus:ring-[#E99AB7]">
                </div>

                <div class="mt-2 flex gap-1.5">
                    <button type="button"
                            data-filter="semua"
                            class="filter-konsultasi rounded-md bg-[#C9517E] px-3 py-1.5 text-xs font-semibold text-white">
                        Semua
                    </button>

                    <button type="button"
                            data-filter="menunggu"
                            class="filter-konsultasi rounded-md bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600">
                        Belum dibalas
                    </button>
                </div>
            </div>

            <div id="daftar-konsultasi" class="max-h-[590px] overflow-y-auto">

                @forelse ($konsultasiList as $item)
                    @php
                        $namaIbu = $item->ibu->user->name ?? 'Ibu';
                        $pesanTerakhir = $item->pesan_terakhir;
                    @endphp

                    <a href="{{ route('bidan.konsultasi.show', $item->id) }}"
                       data-nama="{{ strtolower($namaIbu) }}"
                       data-menunggu="{{ $item->belum_dibalas ? '1' : '0' }}"
                       class="item-konsultasi flex items-center gap-3 border-b border-gray-100 px-3 py-3 transition hover:bg-[#FFF7FA]">

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-bold text-gray-700">
                            {{ strtoupper(substr($namaIbu, 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-1">
                                <p class="truncate text-sm font-semibold text-gray-800">
                                    {{ $namaIbu }}
                                </p>

                                @if ($pesanTerakhir)
                                    <span class="shrink-0 text-[11px] text-gray-400">
                                        {{ $pesanTerakhir->created_at->format('H:i') }}
                                    </span>
                                @endif
                            </div>

                        @if ($pesanTerakhir)
                            <p class="mt-0.5 truncate text-[13px] text-gray-500">
                                {{ $pesanTerakhir->isi }}
                            </p>
                        @endif

                            @if ($item->belum_dibalas)
                                <span class="mt-1 inline-block rounded-full bg-[#FCE7F0] px-2 py-0.5 text-[11px] font-semibold text-[#C9517E]">
                                    Belum dibalas
                                </span>
                            @endif
                        </div>

                    </a>

                @empty
                    <div class="px-4 py-12 text-center">
                        <p class="text-sm font-semibold text-gray-600">
                            Belum ada konsultasi
                        </p>
                        <p class="mt-1 text-xs text-gray-400">
                            Pesan dari Ibu akan muncul di sini.
                        </p>
                    </div>
                @endforelse

                <div id="hasil-kosong" class="hidden px-4 py-8 text-center">
                    <p class="text-xs text-gray-500">
                        Konsultasi tidak ditemukan.
                    </p>
                </div>

            </div>
        </div>

        {{-- Panel kanan: kondisi awal --}}
        <div class="flex min-h-[450px] items-center justify-center rounded-xl border border-gray-200 bg-white p-5 text-center">
            <div>
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-6 w-6"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.5">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M8 10h8M8 14h5m-8 6 3.5-3H17a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3Z"/>
                    </svg>
                </div>

                <h2 class="text-sm font-semibold text-gray-700">
                    Pilih Percakapan
                </h2>
                <p class="mt-1 text-xs text-gray-500">
                    Pilih salah satu Ibu di sebelah kiri untuk membuka konsultasi.
                </p>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pencarian = document.getElementById('cari-konsultasi');
    const tombolFilter = document.querySelectorAll('.filter-konsultasi');
    const item = document.querySelectorAll('.item-konsultasi');
    const hasilKosong = document.getElementById('hasil-kosong');

    let filterAktif = sessionStorage.getItem('filterKonsultasiBidan') || 'semua';

    function tampilkanKonsultasi() {
        const keyword = pencarian.value.toLowerCase().trim();
        let jumlah = 0;

        item.forEach(function (baris) {
            const cocokNama = baris.dataset.nama.includes(keyword);
            const cocokFilter = filterAktif === 'semua'
                || baris.dataset.menunggu === '1';

            const tampil = cocokNama && cocokFilter;

            baris.classList.toggle('hidden', !tampil);

            if (tampil) jumlah++;
        });

        hasilKosong.classList.toggle('hidden', jumlah > 0);
    }

    function aturTampilanTombol() {
        tombolFilter.forEach(function (tombol) {
            const aktif = tombol.dataset.filter === filterAktif;

            tombol.classList.toggle('bg-[#C9517E]', aktif);
            tombol.classList.toggle('text-white', aktif);
            tombol.classList.toggle('bg-gray-100', !aktif);
            tombol.classList.toggle('text-gray-600', !aktif);
        });
    }

    pencarian.addEventListener('input', tampilkanKonsultasi);

    tombolFilter.forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            filterAktif = tombol.dataset.filter;
            sessionStorage.setItem('filterKonsultasiBidan', filterAktif);

            aturTampilanTombol();
            tampilkanKonsultasi();
        });
    });

    // Pulihkan filter terakhir ketika halaman dibuka kembali.
    aturTampilanTombol();
    tampilkanKonsultasi();
});
</script>
@endsection