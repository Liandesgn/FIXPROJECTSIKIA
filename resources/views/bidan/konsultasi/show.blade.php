@extends('layouts.app')

@section('title', 'Konsultasi')

@section('content')
<x-tema-konsultasi />
<div class="min-h-screen bg-white px-5 py-5 sm:px-7">

    {{-- Judul halaman --}}
    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">Konsultasi</h1>
        <p class="mt-1 text-xs text-gray-600">Konsultasi</p>
    </div>


    {{-- Panel daftar Ibu dan percakapan --}}
    <div class="grid w-full max-w-[1050px] grid-cols-1 gap-3 lg:grid-cols-[280px_minmax(0,1fr)]">

        {{-- PANEL KIRI --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">

            {{-- Pencarian dan filter --}}
            <div class="border-b border-gray-200 p-3">

                <div class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.5">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m16 16 4 4"/>
                    </svg>

                    <input id="cari-konsultasi"
                           type="text"
                           placeholder="Cari nama Ibu"
                           class="h-10 w-full rounded-lg border border-gray-200 pl-9 pr-3 text-[13px] outline-none focus:border-[#C9517E] focus:ring-1 focus:ring-[#E99AB7]">
                </div>

                <div class="mt-2 flex flex-wrap gap-1.5">
                    <button type="button"
                            data-filter="semua"
                            class="filter-konsultasi rounded-full bg-[#C9517E] px-3 py-1.5 text-xs font-semibold text-white">
                        Semua
                    </button>

                    <button type="button"
                            data-filter="menunggu"
                            class="filter-konsultasi rounded-full bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600">
                        Belum dibalas
                    </button>
                </div>
            </div>

            {{-- Daftar konsultasi --}}
            <div id="daftar-konsultasi" class="max-h-[590px] overflow-y-auto">

                @forelse ($konsultasiList as $item)
                    @php
                        $namaIbu = $item->ibu->user->name ?? 'Ibu';
                        $pesanTerakhir = $item->pesan_terakhir;
                        $aktif = $item->id === $konsultasi->id;
                    @endphp

                    <a href="{{ route('bidan.konsultasi.show', $item->id) }}"
                       data-nama="{{ strtolower($namaIbu) }}"
                       data-menunggu="{{ $item->belum_dibalas ? '1' : '0' }}"
                       class="item-konsultasi flex items-center gap-3 border-b border-gray-100 px-3 py-3 transition hover:bg-[#FFF7FA] {{ $aktif ? 'bg-[#FFF7FA]' : '' }}">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-semibold text-gray-700">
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
                    <div class="px-3 py-12 text-center">
                        <p class="text-sm font-semibold text-gray-600">
                            Belum ada konsultasi
                        </p>
                        <p class="mt-1 text-xs text-gray-400">
                            Pesan dari Ibu akan muncul di sini.
                        </p>
                    </div>
                @endforelse

                <div id="hasil-kosong" class="hidden px-3 py-8 text-center">
                    <p class="text-xs text-gray-500">
                        Konsultasi tidak ditemukan.
                    </p>
                </div>

            </div>
        </div>

        {{-- PANEL KANAN: RUANG CHAT --}}
        <div class="flex min-h-[450px] flex-col overflow-hidden rounded-xl border border-gray-200 bg-white">

            {{-- Header percakapan --}}
            <div class="flex min-h-[65px] items-center justify-between gap-2 border-b border-gray-200 px-3 py-2 sm:px-4">

                <div class="flex min-w-0 items-center gap-2.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-xs font-bold text-[#C9517E]">
                        {{ strtoupper(substr($konsultasi->ibu->user->name ?? 'I', 0, 1)) }}
                    </div>

                    <div class="min-w-0">
                        <h2 class="truncate text-sm font-semibold text-gray-800">
                            {{ $konsultasi->ibu->user->name ?? 'Ibu' }}
                        </h2>

                        <p class="truncate text-xs text-gray-500">
                {{ $konsultasi->ibu->wilayahKerja?->nama_wilayah ?? 'Wilayah Ibu' }}
            </p>

            <!-- Status online Ibu -->
                @php
                    $terakhirAktif = $konsultasi->ibu->user?->last_activity_at;

                    $terakhirAktif = $terakhirAktif
                        ? \Carbon\Carbon::parse($terakhirAktif)
                        : null;

                    $ibuOnline = $terakhirAktif &&
                        $terakhirAktif->greaterThan(now()->subMinute());
                @endphp

                    <div id="status-ibu" class="mt-1 flex items-center gap-1.5">
                        <span
                            id="status-ibu-dot"
                            class="h-2 w-2 rounded-full {{ $ibuOnline ? 'bg-green-500' : 'bg-gray-400' }}">
                        </span>

                        <span id="status-ibu-text" class="text-xs {{ $ibuOnline ? 'font-medium text-green-600' : 'text-gray-500' }}">
                            @if ($ibuOnline)
                                Online
                            @elseif ($terakhirAktif)
                                Terakhir dilihat {{ $terakhirAktif->format('d/m/Y H:i') }}
                            @else
                                Belum Online
                            @endif
                        </span>
                    </div>

                    </div>
                </div>

                <a href="{{ route('bidan.konsultasi.riwayat', $konsultasi->id) }}"
                   class="shrink-0 rounded-md border border-[#E99AB7] bg-[#FCE7F0] px-2.5 py-1.5 text-[9px] font-semibold text-[#C9517E] transition hover:bg-[#F1D5E0]">
                    Riwayat Konsultasi
                </a>
            </div>

            {{-- Area pesan --}}
            <div id="area-chat"
                 data-url-pesan-baru="{{ route('bidan.konsultasi.pesan-terbaru', $konsultasi->id) }}"
                 data-last-id="{{ $pesanAwal->last()?->id ?? 0 }}"
                 class="flex min-h-[300px] flex-1 flex-col gap-3 overflow-y-auto bg-white px-3 py-3 sm:px-4">

                {{-- Tombol muat pesan sebelumnya --}}
                @if ($adaPesanSebelumnya)
                    <div id="wadah-muat-pesan" class="flex justify-center">
                        <button type="button"
                                id="tombol-muat-pesan"
                                data-url="{{ route('bidan.konsultasi.pesan-sebelumnya', $konsultasi->id) }}"
                                data-sebelum="{{ $pesanAwal->first()?->id }}"
                                class="rounded-full border border-gray-300 bg-white px-4 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100">
                            ↑ Muat pesan sebelumnya
                        </button>
                    </div>
                @endif

                {{-- Pesan dikelompokkan berdasarkan tanggal --}}
                @forelse ($pesanAwal->groupBy(function ($item) {
                    return $item->created_at->toDateString();
                }) as $tanggal => $daftarPesan)

                    <div class="flex justify-center">
                        <span class="rounded-full bg-gray-200 px-3 py-1 text-[11px] text-gray-600">
                            {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d/m/Y') }}
                        </span>
                    </div>

                    @foreach ($daftarPesan as $item)

                        @if ($item->pengirim === 'ibu')
                            {{-- Pesan Ibu di kiri (sudut pandang Bidan) --}}
                            <div class="flex justify-start">
                                <div class="max-w-[85%] rounded-xl rounded-bl-sm bg-[#F1F1F1] px-3 py-1.5 sm:max-w-[75%]">
                                    <div class="flex items-end gap-2">
                                        <p class="min-w-0 whitespace-pre-line break-words text-sm leading-snug text-gray-800">{{ $item->isi }}</p>
                                        <span class="shrink-0 text-[11px] leading-none text-gray-500">{{ $item->created_at->format('H:i') }}</span>
                                    </div>
                                </div>
                            </div>

                        @elseif ($item->jenis === 'otomatis')
                            {{-- Pesan otomatis ketika layanan konsultasi tutup (atas nama Bidan, di kanan) --}}
                            <div class="flex justify-end">
                                <div class="w-full max-w-[340px] rounded-lg border border-gray-300 bg-[#F5F5F5] p-3 text-gray-800">

                                    <h3 class="mb-1 text-sm font-bold leading-tight">
                                        Layanan Konsultasi Sedang Tutup
                                    </h3>

                                    <p class="mb-2 text-[13px] leading-relaxed">
                                        Terima kasih sudah menghubungi Bidan. Pesan Ibu sudah kami terima dan akan dibalas pada jam layanan berikutnya.
                                    </p>

                                    <div class="rounded-md border border-gray-300 bg-white p-2">
                                        <p class="mb-1 text-[13px] font-bold">
                                            Jam layanan
                                        </p>

                                        <div class="flex justify-between gap-2 text-[13px]">
                                            <span>Senin - Sabtu</span>
                                            <span>08.00-21.00 WIB</span>
                                        </div>

                                        <div class="mt-1 flex justify-between gap-2 text-[13px]">
                                            <span>Minggu</span>
                                            <span>Libur</span>
                                        </div>
                                    </div>

                                    <p class="mt-2 whitespace-pre-line break-words text-[13px] leading-relaxed text-gray-600">
                                        {{ $item->isi }}
                                    </p>

                                    <p class="mt-2 text-[13px] leading-relaxed text-gray-600">
                                        Keadaan darurat seperti perdarahan, kontraksi, atau gerakan janin berkurang? Segera ke Puskesmas atau fasilitas kesehatan terdekat.
                                    </p>

                                    <p class="mt-1 text-right text-[11px] text-gray-500">
                                        {{ $item->created_at->format('H:i') }}
                                    </p>
                                </div>
                            </div>

                        @else
                            {{-- Balasan manual Bidan (di kanan) --}}
                            @php $sudahDibaca = ! is_null($item->dibaca_at); @endphp
                            <div class="flex justify-end">
                                <div class="max-w-[85%] rounded-xl rounded-br-sm border border-gray-300 bg-[#F5F5F5] px-3 py-1.5 sm:max-w-[75%]">
                                    <div class="flex items-end gap-2">
                                        <p class="min-w-0 whitespace-pre-line break-words text-sm leading-snug text-gray-800">{{ $item->isi }}</p>
                                        <span class="shrink-0 text-[11px] leading-none text-gray-500">{{ $item->created_at->format('H:i') }}</span>
                                        <span data-status-baca="{{ $item->id }}" class="shrink-0 text-[11px] leading-none {{ $sudahDibaca ? 'text-blue-500' : 'text-gray-400' }}">✓✓</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                    @endforeach

               @empty
                    <div id="pesan-kosong"
                        class="flex flex-1 items-center justify-center text-center">
                        <p class="text-xs text-gray-500">
                            Belum ada pesan dalam percakapan ini.
                        </p>
                    </div>
                @endforelse

            </div>

            {{-- Form balasan Bidan --}}
            <div class="border-t border-gray-200 px-3 py-3 sm:px-4">
                <form action="{{ route('bidan.konsultasi.balas', $konsultasi->id) }}"
                      method="POST"
                      class="flex items-center gap-2">
                    @csrf

                    <input type="text"
                           name="isi"
                           required
                           maxlength="10000"
                           placeholder="Tulis pesan untuk Ibu..."
                           class="h-10 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-700 outline-none placeholder:text-gray-400 focus:border-[#C9517E] focus:ring-1 focus:ring-[#E99AB7]">

                    <button type="submit"
                            class="h-10 w-20 shrink-0 rounded-lg bg-gray-300 text-sm font-semibold text-gray-800 transition hover:bg-gray-400">
                        Kirim
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pencarian = document.getElementById('cari-konsultasi');
    const tombolFilter = document.querySelectorAll('.filter-konsultasi');
    const itemKonsultasi = document.querySelectorAll('.item-konsultasi');
    const hasilKosong = document.getElementById('hasil-kosong');
    const areaChat = document.getElementById('area-chat');
    const tombolMuat = document.getElementById('tombol-muat-pesan');
    const formBalas = document.querySelector('form[action*="/balas"]');

    let filterAktif = sessionStorage.getItem('filterKonsultasiBidan') || 'semua';

    function tampilkanKonsultasi() {
        const keyword = pencarian?.value.toLowerCase().trim() || '';
        let jumlah = 0;

        itemKonsultasi.forEach(function (item) {
            const nama = item.dataset.nama || '';
            const menunggu = item.dataset.menunggu === '1';

            const cocokNama = nama.includes(keyword);

            const cocokFilter =
                filterAktif === 'semua' ||
                (filterAktif === 'menunggu' && menunggu);

            const tampil = cocokNama && cocokFilter;

            item.classList.toggle('hidden', !tampil);

            if (tampil) {
                jumlah++;
            }
        });

        hasilKosong?.classList.toggle('hidden', jumlah > 0);
    }

    pencarian?.addEventListener('input', tampilkanKonsultasi);

    tombolFilter.forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            filterAktif = tombol.dataset.filter;
            sessionStorage.setItem('filterKonsultasiBidan', filterAktif);

            tombolFilter.forEach(function (lainnya) {
                lainnya.classList.remove('bg-[#C9517E]', 'text-white');
                lainnya.classList.add('bg-gray-100', 'text-gray-600');
            });

            tombol.classList.remove('bg-gray-100', 'text-gray-600');
            tombol.classList.add('bg-[#C9517E]', 'text-white');

            tampilkanKonsultasi();
        });
    });

    // Pulihkan filter terakhir ketika membuka percakapan.
    tombolFilter.forEach(function (tombol) {
        tombol.classList.remove('bg-[#C9517E]', 'text-white');
        tombol.classList.add('bg-gray-100', 'text-gray-600');

        if (tombol.dataset.filter === filterAktif) {
            tombol.classList.remove('bg-gray-100', 'text-gray-600');
            tombol.classList.add('bg-[#C9517E]', 'text-white');
        }
    });

    tampilkanKonsultasi();

    if (!areaChat) return;

    let lastId = Number(areaChat.dataset.lastId || 0);
    let sedangMemuatPesanBaru = false;

    function formatWaktu(createdAt) {
        return new Date(createdAt).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta'
        });
    }

    // Isi gelembung: teks, jam, dan centang untuk pesan Bidan.
    function buatIsiGelembung(pesan) {
        const baris = document.createElement('div');
        baris.className = 'flex items-end gap-2';

        const teks = document.createElement('p');
        teks.className = 'min-w-0 whitespace-pre-line break-words text-sm leading-snug text-gray-800';
        teks.textContent = pesan.isi;

        const waktu = document.createElement('span');
        waktu.className = 'shrink-0 text-[11px] leading-none text-gray-500';
        waktu.textContent = formatWaktu(pesan.created_at);

        baris.append(teks, waktu);

       if (pesan.pengirim === 'bidan' && pesan.jenis === 'manual') {
            const cek = document.createElement('span');
            cek.className = 'shrink-0 text-[11px] leading-none ' + (pesan.dibaca_at ? 'text-blue-500' : 'text-gray-400');
            cek.textContent = '✓✓';
            cek.dataset.statusBaca = pesan.id;
            baris.appendChild(cek);
        }

        return baris;
    }

    function buatPesan(pesan) {
        const pembungkus = document.createElement('div');

        // Pesan dari Ibu: di kiri (sudut pandang Bidan).
        if (pesan.pengirim === 'ibu') {
            pembungkus.className = 'flex justify-start';

            const gelembung = document.createElement('div');
            gelembung.className = 'max-w-[85%] rounded-xl rounded-bl-sm bg-[#F1F1F1] px-3 py-1.5 sm:max-w-[75%]';

            gelembung.appendChild(buatIsiGelembung(pesan));
            pembungkus.appendChild(gelembung);

            return pembungkus;
        }

        // Pesan otomatis ketika layanan konsultasi tutup: di kanan (atas nama Bidan).
        if (pesan.jenis === 'otomatis') {
            pembungkus.className = 'flex justify-end';

            const kartu = document.createElement('div');
            kartu.className = 'w-full max-w-[340px] rounded-lg border border-gray-300 bg-[#F5F5F5] p-3 text-gray-800';

            const judul = document.createElement('h3');
            judul.className = 'mb-1 text-sm font-bold leading-tight';
            judul.textContent = 'Layanan Konsultasi Sedang Tutup';

            const keterangan = document.createElement('p');
            keterangan.className = 'mb-2 text-[13px] leading-relaxed';
            keterangan.textContent = 'Terima kasih sudah menghubungi Bidan. Pesan Ibu sudah kami terima dan akan dibalas pada jam layanan berikutnya.';

            const jamLayanan = document.createElement('div');
            jamLayanan.className = 'rounded-md border border-gray-300 bg-white p-2';

            const judulJam = document.createElement('p');
            judulJam.className = 'mb-1 text-[13px] font-bold';
            judulJam.textContent = 'Jam layanan';

            const senin = document.createElement('div');
            senin.className = 'flex justify-between gap-2 text-[13px]';

            const labelSenin = document.createElement('span');
            labelSenin.textContent = 'Senin - Sabtu';

            const jamSenin = document.createElement('span');
            jamSenin.textContent = '08.00-21.00';

            senin.append(labelSenin, jamSenin);

            const minggu = document.createElement('div');
            minggu.className = 'mt-1 flex justify-between gap-2 text-[13px]';

            const labelMinggu = document.createElement('span');
            labelMinggu.textContent = 'Minggu';

            const jamMinggu = document.createElement('span');
            jamMinggu.textContent = 'Libur';

            minggu.append(labelMinggu, jamMinggu);

            jamLayanan.append(judulJam, senin, minggu);

            const isiOtomatis = document.createElement('p');
            isiOtomatis.className = 'mt-2 whitespace-pre-line break-words text-[13px] leading-relaxed text-gray-600';
            isiOtomatis.textContent = pesan.isi;

            const darurat = document.createElement('p');
            darurat.className = 'mt-2 text-[13px] leading-relaxed text-gray-600';
            darurat.textContent = 'Keadaan darurat seperti perdarahan, kontraksi, atau gerakan janin berkurang? Segera ke Puskesmas atau fasilitas kesehatan terdekat.';

            const waktu = document.createElement('p');
            waktu.className = 'mt-1 text-right text-[11px] text-gray-500';
            waktu.textContent = formatWaktu(pesan.created_at);

            kartu.append(
                judul,
                keterangan,
                jamLayanan,
                isiOtomatis,
                darurat,
                waktu
            );

            pembungkus.appendChild(kartu);

            return pembungkus;
        }

        // Balasan manual Bidan: di kanan.
        pembungkus.className = 'flex justify-end';

        const gelembung = document.createElement('div');
        gelembung.className = 'max-w-[85%] rounded-xl rounded-br-sm border border-gray-300 bg-[#F5F5F5] px-3 py-1.5 sm:max-w-[75%]';

        gelembung.appendChild(buatIsiGelembung(pesan));
        pembungkus.appendChild(gelembung);

        return pembungkus;
    }

    async function ambilPesanBaru() {
        if (sedangMemuatPesanBaru) return;

        sedangMemuatPesanBaru = true;

        try {
            const response = await fetch(
                areaChat.dataset.urlPesanBaru + '?after_id=' + lastId,
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            if (!response.ok) {
                console.error('Gagal mengambil pesan:', response.status);
                return;
            }

            const data = await response.json();


            // Perbarui status Online / Terakhir dilihat Ibu.
            const statusText = document.getElementById('status-ibu-text');
            const statusDot = document.getElementById('status-ibu-dot');

            if (statusText && statusDot) {
                if (data.ibu_online) {
                    statusText.textContent = 'Online';
                    statusText.className = 'text-xs font-medium text-green-600';

                    statusDot.className = 'h-2 w-2 rounded-full bg-green-500';
                } else if (data.ibu_terakhir_dilihat) {
                    statusText.textContent =
                        'Terakhir dilihat ' + data.ibu_terakhir_dilihat;

                    statusText.className = 'text-xs text-gray-500';

                    statusDot.className = 'h-2 w-2 rounded-full bg-gray-400';
                } else {
                    statusText.textContent = 'Belum Online';
                    statusText.className = 'text-xs text-gray-500';

                    statusDot.className = 'h-2 w-2 rounded-full bg-gray-400';
                }
            }

            // Perbarui centang pada pesan Bidan yang sudah dibaca Ibu.
           if (Array.isArray(data.dibaca_ids)) {
            data.dibaca_ids.forEach(function (id) {
                const el = document.querySelector('[data-status-baca=\"' + id + '\"]');
                if (el) {
                    el.textContent = '✓✓';
                    el.className = 'shrink-0 text-[11px] leading-none text-blue-500';
                }
            });
        }

            if (!Array.isArray(data.pesan) || data.pesan.length === 0) {
                return;
            }

            const posisiBawah =
                areaChat.scrollHeight - areaChat.scrollTop - areaChat.clientHeight;

            const sudahDiBawah = posisiBawah < 100;

           data.pesan.forEach(function (pesan) {
            const idPesan = Number(pesan.id);

            // Cegah pesan yang sama ditampilkan berulang.
            if (idPesan <= lastId) return;

            // Hilangkan tulisan jika pesan pertama sudah masuk.
            document.getElementById('pesan-kosong')?.remove();

            areaChat.appendChild(buatPesan(pesan));

                lastId = idPesan;
                areaChat.dataset.lastId = String(lastId);
            });

            if (sudahDiBawah) {
                areaChat.scrollTop = areaChat.scrollHeight;
            }

        } catch (error) {
            console.error('Gagal mengambil pesan baru:', error);
        } finally {
            sedangMemuatPesanBaru = false;
        }
    }

    if (formBalas) {
        formBalas.addEventListener('submit', async function (event) {
            event.preventDefault();

            const input = formBalas.querySelector('[name="isi"]');
            const tombol = formBalas.querySelector('button[type="submit"]');

            // Cegah pesan terkirim dua kali saat masih proses mengirim.
            if (tombol.disabled) return;

            if (!input.value.trim()) {
                input.focus();
                return;
            }

            tombol.disabled = true;
            tombol.textContent = 'Mengirim...';

            try {
                const response = await fetch(formBalas.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(formBalas)
                });

                const data = await response.json();
                

                if (!response.ok) {
                    throw new Error(data.message || 'Balasan gagal dikirim.');
                }

                input.value = '';
                input.focus();

                await ambilPesanBaru();

            } catch (error) {
                alert(error.message);
            } finally {
                tombol.disabled = false;
                tombol.textContent = 'Kirim';
            }
        });
    }

    if (tombolMuat) {
        tombolMuat.addEventListener('click', async function () {
            const url = this.dataset.url;
            const sebelumId = this.dataset.sebelum;

            this.disabled = true;
            this.textContent = 'Memuat pesan...';

            const tinggiLama = areaChat.scrollHeight;

            try {
                const response = await fetch(
                    url + '?sebelum_id=' + encodeURIComponent(sebelumId),
                    {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    }
                );

                if (!response.ok) {
                    throw new Error('Gagal memuat pesan.');
                }

                const data = await response.json();
                const fragmen = document.createDocumentFragment();

                data.pesan.forEach(function (pesan) {
                    fragmen.appendChild(buatPesan(pesan));
                });

                const wadahMuat = document.getElementById('wadah-muat-pesan');

                if (wadahMuat) {
                    areaChat.insertBefore(fragmen, wadahMuat.nextSibling);
                } else {
                    areaChat.insertBefore(fragmen, areaChat.firstChild);
                }

                if (data.pesan.length > 0) {
                    this.dataset.sebelum = data.pesan[0].id;
                }

                if (data.ada_pesan_sebelumnya && data.pesan.length > 0) {
                    this.disabled = false;
                    this.textContent = '↑ Muat pesan sebelumnya';
                } else {
                    wadahMuat?.remove();
                }

                areaChat.scrollTop += areaChat.scrollHeight - tinggiLama;

            } catch (error) {
                this.disabled = false;
                this.textContent = 'Coba muat pesan lagi';
                alert(error.message);
            }
        });
    }

    areaChat.scrollTop = areaChat.scrollHeight;

    // Polling pesan baru setiap 2 detik.
    ambilPesanBaru();
    setInterval(ambilPesanBaru, 2000);
});
</script>
@endsection