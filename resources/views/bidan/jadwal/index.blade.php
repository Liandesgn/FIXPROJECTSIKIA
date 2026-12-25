@extends('layouts.app')

@section('title', 'Jadwal')

@section('content')
@php
    // Jadwal Pemeriksaan Ibu Hamil: 30 hari terakhir sampai 3 hari ke depan (default tampil hari ini, riwayat via kalender)
    $hariIni = \Carbon\Carbon::today();
    $batasAwal = $hariIni->copy()->subDays(30);
    $batasAkhir = $hariIni->copy()->addDays(3);

    $jadwalPemeriksaan = collect($jadwalPemeriksaan ?? [])
        ->filter(function ($jadwal) use ($batasAwal, $batasAkhir) {
            if (!$jadwal->tanggal) {
                return false;
            }

            $tanggal = \Carbon\Carbon::parse($jadwal->tanggal)->startOfDay();

            return $tanggal->betweenIncluded($batasAwal, $batasAkhir);
        })
        ->sortBy(fn ($j) => \Carbon\Carbon::parse($j->tanggal)->format('Y-m-d') . ' ' . ($j->waktu ?? ''))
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

    $totalHariIni = collect($jadwalPemeriksaan ?? [])->merge($jadwalPosyandu ?? [])
        ->filter(fn ($j) => $j->tanggal && \Carbon\Carbon::parse($j->tanggal)->toDateString() === today()->toDateString())
        ->count();

    $thClass = 'whitespace-nowrap px-3 py-3 text-xs font-bold uppercase tracking-wide text-[#542D3D] sm:px-4';
    $tdClass = 'px-3 py-3.5 text-sm text-slate-800 sm:px-4';
    $kontrol = 'min-h-11 w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3 text-sm font-semibold text-gray-900 outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-4 sm:space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Jadwal</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Informasi jadwal pemeriksaan ibu hamil dan kegiatan Posyandu di wilayah kerja Anda.</p>
    </div>

    {{-- Tab --}}
    <div class="flex w-full gap-1.5 overflow-x-auto rounded-2xl border border-[#F1D5E0] bg-white p-1.5 shadow-sm sm:w-fit"
        role="tablist" aria-label="Jenis jadwal">

        <button type="button" id="tab-pemeriksaan" role="tab" aria-selected="true"
                class="tab-jadwal min-h-10 flex-1 whitespace-nowrap rounded-xl bg-[#C9517E] px-4 py-2 text-xs font-semibold text-white shadow-sm transition sm:flex-none sm:text-sm">
            Pemeriksaan Ibu Hamil
        </button>

        <button type="button" id="tab-posyandu" role="tab" aria-selected="false"
                class="tab-jadwal min-h-10 flex-1 whitespace-nowrap rounded-xl px-4 py-2 text-xs font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0] sm:flex-none sm:text-sm">
            Posyandu
        </button>
    </div>

    <div class="inline-flex items-center rounded-xl border border-[#F1D5E0] bg-white px-4 py-2.5 shadow-sm">
        <div class="leading-tight">
            <p class="text-xs font-semibold text-slate-700">Total data jadwal</p>
            <p class="text-xl font-bold text-[#B83265]">{{ $totalHariIni }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative w-full lg:w-[28rem]">
                    <label for="search-jadwal" class="sr-only">Cari jadwal</label>

                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>

                    <input type="search" id="search-jadwal" autocomplete="off" placeholder="Cari Kegiatan"
                           class="{{ $kontrol }} pl-11 font-medium placeholder:text-slate-500">
                </div>

                <div class="w-full lg:w-64">
                    <input type="date" id="filter-tanggal" data-pink-date aria-label="Pilih tanggal jadwal" class="{{ $kontrol }}">
                </div>
                <div id="kotak-rw" class="hidden w-full [&>div]:mt-0 lg:w-40">
                    <select id="filter-rw" data-pink aria-label="Filter RW" class="{{ $kontrol }}">
                        <option value="semua" selected>Semua RW</option>
                        @foreach ($opsiRw as $nomorRw)
                            <option value="{{ $nomorRw }}">RW {{ $nomorRw }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="btn-cari" class="sk-btn sk-btn-primary min-h-11 w-full lg:w-auto">Cari</button>
            </div>
        </div>

        <div id="panel-pemeriksaan" class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0]"><tr><th class="{{ $thClass }}">No</th><th class="{{ $thClass }}">Jenis Kegiatan</th><th class="{{ $thClass }}">Tanggal</th><th class="{{ $thClass }}">Waktu</th><th class="{{ $thClass }}">Lokasi</th><th class="{{ $thClass }}">Bidan Pemeriksa</th><th class="{{ $thClass }}">Catatan</th></tr></thead>
                <tbody class="divide-y divide-[#F7E6ED]">
                @forelse ($jadwalPemeriksaan as $jadwal)
                    <tr class="jadwal-row transition-colors hover:bg-[#FCE7F0]/50" data-type="pemeriksaan"
                        data-date="{{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d') : '' }}"
                        data-search="{{ strtolower(($jadwal->jenis_kegiatan) . ' ' . ($jadwal->lokasi ?: '-') . ' ' . ($jadwal->jadwalPemeriksaan?->bidan?->user?->name ?? '-') . ' ' . ($jadwal->jadwalPemeriksaan?->catatan ?: '-')) }}">
                        <td class="{{ $tdClass }} font-semibold" data-no>{{ $loop->iteration }}</td>
                        <td class="{{ $tdClass }} font-bold">{{ $jadwal->jenis_kegiatan ?? 'Pemeriksaan Ibu Hamil' }}</td>
                        <td class="{{ $tdClass }}">{{ $formatTanggal($jadwal->tanggal) }}</td>
                        <td class="{{ $tdClass }}">{{ $formatWaktu($jadwal->waktu) }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->lokasi ?: '-' }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->jadwalPemeriksaan?->bidan?->user?->name ?? '-' }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->jadwalPemeriksaan?->catatan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center font-bold text-[#542D3D]">Belum ada jadwal pemeriksaan ibu hamil.</td></tr>
                @endforelse
                    <tr id="pemeriksaan-no-result" class="hidden"><td colspan="7" class="px-5 py-12 text-center font-bold text-[#542D3D]">Jadwal tidak ditemukan.</td></tr>
                </tbody>
            </table>
        </div>

        <div id="panel-posyandu" class="hidden overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0]"><tr><th class="{{ $thClass }}">No</th><th class="{{ $thClass }}">Jenis Kegiatan</th><th class="{{ $thClass }}">Tanggal</th><th class="{{ $thClass }}">Waktu</th><th class="{{ $thClass }}">Lokasi</th><th class="{{ $thClass }}">Kader</th><th class="{{ $thClass }}">Bidan Pemeriksa</th><th class="{{ $thClass }}">RW</th></tr></thead>
                <tbody class="divide-y divide-[#F7E6ED]">
                @forelse ($jadwalPosyandu as $jadwal)
                    <tr class="jadwal-row transition-colors hover:bg-[#FCE7F0]/50" data-type="posyandu"
                        data-date="{{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d') : '' }}"
                        data-rw="{{ $jadwal->jadwalPosyandu?->kegiatan?->rw?->nomor_rw }}"
                        data-search="{{ strtolower(($jadwal->jenis_kegiatan) . ' ' . ($jadwal->lokasi ?: '-') . ' ' . ($jadwal->jadwalPosyandu?->kader?->user?->name ?? '-') . ' ' . ($jadwal->jadwalPosyandu?->bidan?->user?->name ?? '-') . ' ' . ($jadwal->jadwalPosyandu?->kegiatan?->rw?->nomor_rw ? 'RW ' . $jadwal->jadwalPosyandu->kegiatan->rw->nomor_rw : '-')) }}">
                        <td class="{{ $tdClass }} font-semibold" data-no>{{ $loop->iteration }}</td>
                        <td class="{{ $tdClass }} font-bold">{{ $jadwal->jenis_kegiatan ?? 'Kegiatan Posyandu' }}</td>
                        <td class="{{ $tdClass }}">{{ $formatTanggal($jadwal->tanggal) }}</td>
                        <td class="{{ $tdClass }}">{{ $formatWaktu($jadwal->waktu) }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->lokasi ?: '-' }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->jadwalPosyandu?->kader?->user?->name ?? '-' }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->jadwalPosyandu?->bidan?->user?->name ?? '-' }}</td>
                        <td class="{{ $tdClass }}">{{ $jadwal->jadwalPosyandu?->kegiatan?->rw?->nomor_rw ? 'RW ' . $jadwal->jadwalPosyandu->kegiatan->rw->nomor_rw : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-12 text-center font-bold text-[#542D3D]">Belum ada jadwal Posyandu.</td></tr>
                @endforelse
                    <tr id="posyandu-no-result" class="hidden"><td colspan="8" class="px-5 py-12 text-center font-bold text-[#542D3D]">Jadwal tidak ditemukan.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-[#F1D5E0] bg-white px-4 py-3 sm:flex-row">
            <p id="info-jadwal" class="text-xs font-medium text-slate-600"></p>
            <div id="nav-jadwal" class="inline-flex items-center gap-1"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const PER_HALAMAN = 10;

    const tabPosyandu = document.getElementById('tab-posyandu');
    const tabPemeriksaan = document.getElementById('tab-pemeriksaan');
    const panelPosyandu = document.getElementById('panel-posyandu');
    const panelPemeriksaan = document.getElementById('panel-pemeriksaan');
    const searchInput = document.getElementById('search-jadwal');
    const filterTanggal = document.getElementById('filter-tanggal');
    const filterRw = document.getElementById('filter-rw');
    const kotakRw = document.getElementById('kotak-rw');
    const info = document.getElementById('info-jadwal');
    const nav = document.getElementById('nav-jadwal');

    const BTN = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
    const BTN_ON = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm';
    const BTN_OFF = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';

    let tipeAktif = document.getElementById('tab-pemeriksaan') ? 'pemeriksaan' : 'posyandu';


    let halaman = 1;

    function aturTab(tombol, aktif) {
        tombol.classList.toggle('bg-[#C9517E]', aktif);
        tombol.classList.toggle('text-white', aktif);
        tombol.classList.toggle('shadow-sm', aktif);
        tombol.classList.toggle('text-[#542D3D]', !aktif);
        tombol.classList.toggle('hover:bg-[#FCE7F0]', !aktif);
        tombol.setAttribute('aria-selected', String(aktif));
    }

    function tombol(teks, kelas, aksi, label) {
        const el = document.createElement(aksi ? 'button' : 'span');
        el.className = kelas;
        el.textContent = teks;

        if (label) el.setAttribute('aria-label', label);

        if (aksi) {
            el.type = 'button';
            el.addEventListener('click', aksi);
        } else if (kelas === BTN_OFF) {
            el.setAttribute('aria-disabled', 'true');
        }

        return el;
    }

    const hariIniJadwal = '{{ now()->toDateString() }}';

    function tampilkan() {
        const kataKunci = searchInput.value.toLowerCase().trim();
        const tanggalDipilih = filterTanggal.value;

        const semua = Array.from(
            document.querySelectorAll('.jadwal-row[data-type="' + tipeAktif + '"]')
        );

        const cocok = semua.filter(function (row) {
            const cocokKata = (row.dataset.search || '').includes(kataKunci);
            const tanggalRow = row.dataset.date || '';
            const cocokTanggal = tanggalDipilih === ''
                ? (kataKunci !== '' ? (tanggalRow !== '' && tanggalRow <= hariIniJadwal) : tanggalRow === hariIniJadwal)
                : tanggalRow === tanggalDipilih;

            const rw = tipeAktif === 'posyandu' && filterRw ? filterRw.value : 'semua';

            return cocokKata && cocokTanggal && (rw === 'semua' || row.dataset.rw === rw);
        });

        const total = cocok.length;
        const jumlahHalaman = Math.max(1, Math.ceil(total / PER_HALAMAN));

        if (halaman > jumlahHalaman) halaman = jumlahHalaman;

        const awal = (halaman - 1) * PER_HALAMAN;
        const akhir = Math.min(awal + PER_HALAMAN, total);

        semua.forEach(function (row) { row.classList.add('hidden'); });

        cocok.slice(awal, akhir).forEach(function (row, i) {
            row.classList.remove('hidden');

            const nomor = row.querySelector('[data-no]');
            if (nomor) nomor.textContent = String(awal + i + 1);
        });

        const noResult = document.getElementById(tipeAktif + '-no-result');
        if (noResult) {
            noResult.classList.toggle('hidden', total > 0 || semua.length === 0);
        }

        info.textContent = total
            ? 'Menampilkan ' + (awal + 1) + '–' + akhir + ' dari ' + total + ' data'
            : 'Tidak ada data';

        nav.innerHTML = '';

        if (jumlahHalaman <= 1) return;

        const ke = function (p) {
            return function () { halaman = p; tampilkan(); };
        };

        nav.appendChild(halaman === 1
            ? tombol('‹', BTN_OFF)
            : tombol('‹', BTN + ' text-lg text-[#C9517E]', ke(halaman - 1), 'Halaman sebelumnya'));

        const dari = Math.max(halaman - 1, 1);
        const sampai = Math.min(halaman + 1, jumlahHalaman);

        if (dari > 1) {
            nav.appendChild(tombol('1', BTN, ke(1)));
            if (dari > 2) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
        }

        for (let i = dari; i <= sampai; i++) {
            nav.appendChild(i === halaman ? tombol(String(i), BTN_ON) : tombol(String(i), BTN, ke(i)));
        }

        if (sampai < jumlahHalaman) {
            if (sampai < jumlahHalaman - 1) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
            nav.appendChild(tombol(String(jumlahHalaman), BTN, ke(jumlahHalaman)));
        }

        nav.appendChild(halaman === jumlahHalaman
            ? tombol('›', BTN_OFF)
            : tombol('›', BTN + ' text-lg text-[#C9517E]', ke(halaman + 1), 'Halaman berikutnya'));
    }

    function gantiTab(tipe) {
        tipeAktif = tipe;
        halaman = 1;

        const posyanduAktif = tipe === 'posyandu';

        panelPosyandu?.classList.toggle('hidden', !posyanduAktif);
        panelPemeriksaan?.classList.toggle('hidden', posyanduAktif);
        if (tabPosyandu) aturTab(tabPosyandu, posyanduAktif);
        if (tabPemeriksaan) aturTab(tabPemeriksaan, !posyanduAktif);
        kotakRw?.classList.toggle('hidden', !posyanduAktif);

        searchInput.placeholder = posyanduAktif ? 'Cari Posyandu' : 'Cari Kegiatan';
        searchInput.value = '';
        filterTanggal.value = '';

        tampilkan();
    }

    // Pencarian dan kalender: kembali ke halaman 1 setiap filter berubah.
    function filterBerubah() {
        halaman = 1;
        tampilkan();
    }

    document.getElementById('btn-cari').addEventListener('click', filterBerubah);
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); filterBerubah(); }
    });
    function resetCari() {
        if (searchInput.value !== '') return;
        filterTanggal.value = '';
        if (filterRw) filterRw.value = 'semua';
        filterBerubah();
    }
    searchInput.addEventListener('input', resetCari);
    searchInput.addEventListener('search', resetCari);
    filterTanggal.addEventListener('input', filterBerubah);
    filterTanggal.addEventListener('change', filterBerubah);

    filterTanggal.addEventListener('click', function () {
        if (filterTanggal.value === '') filterBerubah();
    });

    filterRw?.addEventListener('change', filterBerubah);
    tabPosyandu?.addEventListener('click', function () { gantiTab('posyandu'); });
    tabPemeriksaan?.addEventListener('click', function () { gantiTab('pemeriksaan'); });

    gantiTab(tipeAktif);
});
</script>
@endpush