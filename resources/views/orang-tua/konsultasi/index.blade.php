@extends('layouts.app')

@section('title', 'Konsultasi Bidan')

@section('content')
<x-tema-konsultasi />
<div class="w-full min-h-screen bg-white px-5 py-5 sm:px-7">

    {{-- Judul halaman --}}
    <div class="mb-6">
        <h1 class="text-[22px] font-bold leading-tight text-gray-900">
            Konsultasi Bidan
        </h1>
        <p class="mt-1 text-xs text-gray-600">
            Konsultasi Bidan
        </p>
    </div>

    {{-- Kartu konsultasi --}}
    <div class="mx-auto w-full max-w-[850px] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        {{-- Header Bidan --}}
        <div class="flex h-[62px] items-center justify-between border-b border-gray-200 px-4">

            <div class="flex min-w-0 items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#FCE7F0] text-sm font-bold text-[#C9517E]">
                    {{ strtoupper(substr($bidan->user->name ?? 'B', 0, 1)) }}
                </div>

               <div class="min-w-0">
    <h2 class="truncate text-[15px] font-semibold leading-tight text-gray-800">
        {{ $bidan->user->name ?? 'Bidan' }}
    </h2>

    <p class="mt-0.5 text-xs text-gray-500">
        Bidan wilayah tempat tinggal Ibu
    </p>

  @php
    $terakhirAktifBidan = $bidan->user?->last_activity_at;

    $terakhirAktifBidan = $terakhirAktifBidan
        ? \Carbon\Carbon::parse($terakhirAktifBidan)
        : null;

    $bidanOnline = $terakhirAktifBidan &&
        $terakhirAktifBidan->greaterThan(now()->subMinute());
@endphp

    <div id="status-bidan" class="mt-1 flex items-center gap-1.5">
        <span
            id="status-bidan-dot"
            class="h-2 w-2 rounded-full {{ $bidanOnline ? 'bg-green-500' : 'bg-gray-400' }}">
        </span>

        <span
            id="status-bidan-text"
            class="text-xs {{ $bidanOnline ? 'font-medium text-green-600' : 'text-gray-500' }}">
            @if ($bidanOnline)
                Online
            @elseif ($terakhirAktifBidan)
                Terakhir dilihat {{ $terakhirAktifBidan->format('d/m/Y H:i') }}
            @else
                Belum Online
            @endif
        </span>
    </div>
</div>
            </div>

            @if ($konsultasi)
                <a href="{{ route('ibu.konsultasi.riwayat', $konsultasi->id) }}"
                   class="shrink-0 rounded-md border border-[#E99AB7] bg-[#FCE7F0] px-2.5 py-1.5 text-[9px] font-semibold text-[#C9517E] transition hover:bg-[#F1D5E0]">
                    Riwayat Konsultasi
                </a>
            @endif
        </div>

        {{-- Area percakapan --}}
        <div id="area-pesan"
             data-url-pesan-baru="{{ route('ibu.konsultasi.pesan-terbaru') }}"
             data-last-id="{{ $pesan->last()?->id ?? 0 }}"
             class="flex h-[480px] flex-col gap-3 overflow-y-auto bg-white px-5 py-4">

            {{-- Penanda sesi --}}
            @if ($sesiAktif)
                <div class="flex justify-center py-1">
                    <span class="rounded-full bg-gray-200 px-4 py-1 text-[11px] font-medium text-gray-600">
                        Sesi aktif - {{ $sesiAktif->created_at->translatedFormat('l, d/m/Y') }}
                    </span>
                </div>
            @endif

            @forelse ($pesan as $item)

                {{-- Pesan Ibu --}}
                @if ($item->pengirim === 'ibu')
                    @php $sudahDibaca = ! is_null($item->dibaca_at); @endphp
                    <div class="flex justify-end">
                        <div class="max-w-[85%] rounded-xl rounded-br-sm bg-[#F3F3F3] px-3 py-1.5 sm:max-w-[75%]">
                            <div class="flex items-end gap-2">
                                <p class="min-w-0 whitespace-pre-line break-words text-sm leading-snug text-gray-800">{{ $item->isi }}</p>
                                <span class="shrink-0 text-[11px] leading-none text-gray-500">{{ $item->created_at->format('H:i') }}</span>
                                <span data-status-baca="{{ $item->id }}" class="shrink-0 text-[11px] leading-none {{ $sudahDibaca ? 'text-blue-500' : 'text-gray-400' }}">✓✓</span>
                            </div>
                        </div>
                    </div>

                {{-- Balasan otomatis Bidan --}}
                @elseif ($item->jenis === 'otomatis')

                    <div class="flex justify-start">
                        <div class="w-full max-w-[340px] rounded-lg border border-gray-300 bg-[#F5F5F5] p-3 text-gray-800">

                            <h3 class="mb-1 text-sm font-bold leading-tight">
                                Layanan Konsultasi Sedang Tutup
                            </h3>

                            <p class="mb-2 text-[13px] leading-relaxed">
                                Terima kasih sudah menghubungi {{ $bidan->user->name ?? 'Bidan' }}.
                                Pesan Ibu sudah kami terima dan akan dibalas pada jam layanan berikutnya.
                            </p>

                            <div class="rounded-md border border-gray-300 bg-white p-2">
                                <p class="mb-1 text-[13px] font-bold">
                                    Jam layanan
                                </p>

                                <div class="flex justify-between gap-2 text-[13px]">
                                    <span>Senin - Sabtu</span>
                                    <span>08.00-21.00</span>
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
                                Keadaan darurat seperti perdarahan, kontraksi, atau gerakan janin berkurang?
                                Segera ke Puskesmas atau fasilitas kesehatan terdekat.
                            </p>

                            <p class="mt-1 text-right text-[11px] text-gray-500">
                                {{ $item->created_at->format('H:i') }}
                            </p>
                        </div>
                    </div>

                {{-- Balasan manual Bidan (warna sama dengan pesan Ibu) --}}
                @else

                    <div class="flex justify-start">
                        <div class="max-w-[85%] rounded-xl rounded-bl-sm bg-[#F3F3F3] px-3 py-1.5 sm:max-w-[75%]">
                            <div class="flex items-end gap-2">
                                <p class="min-w-0 whitespace-pre-line break-words text-sm leading-snug text-gray-800">{{ $item->isi }}</p>
                                <span class="shrink-0 text-[11px] leading-none text-gray-500">{{ $item->created_at->format('H:i') }}</span>
                            </div>
                        </div>
                    </div>

                @endif

           @empty

    <div id="pesan-kosong"
         class="flex flex-1 flex-col items-center justify-center text-center">
                    <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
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

                    <p class="text-sm font-semibold text-gray-700">
                        Belum ada percakapan
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Kirim pesan untuk memulai konsultasi dengan Bidan.
                    </p>
                </div>

            @endforelse

        </div>

        {{-- Form kirim pesan --}}
        <div class="border-t border-gray-200 bg-white px-3 py-3">
            <form action="{{ route('ibu.konsultasi.kirim') }}"
                  method="POST"
                  class="flex items-center gap-2">
                @csrf

                <textarea name="isi"
                          rows="1"
                          required
                          placeholder="Tulis pesan untuk Bidan..."
                          class="h-10 min-w-0 flex-1 resize-none rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 outline-none placeholder:text-gray-400 focus:border-[#C9517E] focus:ring-1 focus:ring-[#E99AB7]">{{ old('isi') }}</textarea>

                <button type="submit"
                        class="h-10 w-20 shrink-0 rounded-lg bg-[#D5D5D5] text-sm font-semibold text-gray-700 transition hover:bg-[#C5C5C5]">
                    Kirim
                </button>
            </form>

            @error('isi')
                <p class="mt-1 text-xs text-red-500">
                    {{ $message }}
                </p>
            @enderror
        </div>

    </div>
</div>

<script>

document.addEventListener('DOMContentLoaded', function () {
    const areaPesan = document.getElementById('area-pesan');
    const form = document.querySelector('form[action*="/ibu/konsultasi/kirim"]');

    if (!areaPesan || !form) return;

    let lastId = Number(areaPesan.dataset.lastId || 0);
    let sedangMemuat = false;

    // Membuat format waktu WIB.
    function formatWaktu(createdAt) {
        return new Date(createdAt).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta'
        });
    }

    // Isi gelembung: teks dan jam (dan centang untuk pesan Ibu).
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

        if (pesan.pengirim === 'ibu' && pesan.jenis === 'manual') {
            const cek = document.createElement('span');
            cek.className = 'shrink-0 text-[11px] leading-none ' + (pesan.dibaca_at ? 'text-blue-500' : 'text-gray-400');
            cek.textContent = '✓✓';
            cek.dataset.statusBaca = pesan.id;
            baris.appendChild(cek);
        }

        return baris;
    }

    // Membuat elemen pesan secara aman.
    function buatPesan(pesan) {
        const pembungkus = document.createElement('div');

        // Pesan dari Ibu.
        if (pesan.pengirim === 'ibu') {
            pembungkus.className = 'flex justify-end';

            const gelembung = document.createElement('div');
            gelembung.className = 'max-w-[85%] rounded-xl rounded-br-sm bg-[#F3F3F3] px-3 py-1.5 sm:max-w-[75%]';

            gelembung.appendChild(buatIsiGelembung(pesan));
            pembungkus.appendChild(gelembung);

            return pembungkus;
        }

        // Pesan otomatis ketika layanan tutup.
        if (pesan.jenis === 'otomatis') {
            pembungkus.className = 'flex justify-start';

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
            senin.innerHTML = '<span>Senin - Sabtu</span><span>08.00-21.00</span>';

            const minggu = document.createElement('div');
            minggu.className = 'mt-1 flex justify-between gap-2 text-[13px]';
            minggu.innerHTML = '<span>Minggu</span><span>Libur</span>';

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

        // Balasan manual Bidan (warna sama dengan pesan Ibu).
        pembungkus.className = 'flex justify-start';

        const gelembung = document.createElement('div');
        gelembung.className = 'max-w-[85%] rounded-xl rounded-bl-sm bg-[#F3F3F3] px-3 py-1.5 sm:max-w-[75%]';

        gelembung.appendChild(buatIsiGelembung(pesan));
        pembungkus.appendChild(gelembung);

        return pembungkus;
    }

    // Mengambil pesan baru dari server.
    async function ambilPesanBaru() {
        if (sedangMemuat) return;

        sedangMemuat = true;

        try {
            const response = await fetch(
                areaPesan.dataset.urlPesanBaru + '?after_id=' + lastId,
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
    const errorText = await response.text();
    console.error('Gagal mengambil pesan:', response.status, errorText);
    return;
}

            const data = await response.json();

// Perbarui status Online / Terakhir dilihat Bidan.
const statusText = document.getElementById('status-bidan-text');
const statusDot = document.getElementById('status-bidan-dot');

if (statusText && statusDot) {
    if (data.bidan_online) {
        statusText.textContent = 'Online';
        statusText.className = 'text-xs font-medium text-green-600';
        statusDot.className = 'h-2 w-2 rounded-full bg-green-500';
    } else if (data.bidan_terakhir_dilihat) {
        statusText.textContent =
            'Terakhir dilihat ' + data.bidan_terakhir_dilihat;

        statusText.className = 'text-xs text-gray-500';
        statusDot.className = 'h-2 w-2 rounded-full bg-gray-400';
    } else {
        statusText.textContent = 'Belum Online';
        statusText.className = 'text-xs text-gray-500';
        statusDot.className = 'h-2 w-2 rounded-full bg-gray-400';
    }
}

// Perbarui centang pada pesan Ibu yang sudah dibaca Bidan.
if (Array.isArray(data.dibaca_ids)) {
    data.dibaca_ids.forEach(function (id) {
        const el = document.querySelector('[data-status-baca=\"' + id + '\"]');
       if (el) {
            el.textContent = '✓✓';
            el.className = 'shrink-0 text-[11px] leading-none text-blue-500';
        }
    });
}

// Tetap hentikan proses jika tidak ada pesan baru.
if (!Array.isArray(data.pesan) || data.pesan.length === 0) {
    return;
}

            const posisiBawah =
                areaPesan.scrollHeight - areaPesan.scrollTop - areaPesan.clientHeight;

            const sudahDiBawah = posisiBawah < 100;

            data.pesan.forEach(function (pesan) {

            // Hilangkan tulisan jika pesan pertama sudah masuk.
            document.getElementById('pesan-kosong')?.remove();

            areaPesan.appendChild(buatPesan(pesan));
                lastId = Math.max(lastId, Number(pesan.id));
            });

            if (sudahDiBawah) {
                areaPesan.scrollTop = areaPesan.scrollHeight;
            }

        } catch (error) {
            console.error('Gagal mengambil pesan baru:', error);
        } finally {
            sedangMemuat = false;
        }
    }

    // Kirim pesan tanpa memuat ulang halaman.
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const textarea = form.querySelector('[name="isi"]');
        const tombol = form.querySelector('button[type="submit"]');
        const isi = textarea.value.trim();

        // Cegah pesan terkirim dua kali saat masih proses mengirim.
        if (tombol.disabled) return;

        if (!isi) {
            textarea.focus();
            return;
        }

        tombol.disabled = true;
        tombol.textContent = 'Mengirim...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(
                    data.message || 'Pesan gagal dikirim. Silakan coba lagi.'
                );
            }

            textarea.value = '';
            textarea.focus();

            // Ambil pesan yang baru tersimpan.
            await ambilPesanBaru();

        } catch (error) {
            alert(error.message);
        } finally {
            tombol.disabled = false;
            tombol.textContent = 'Kirim';
        }
    });

    // Tekan Enter untuk mengirim, Shift + Enter untuk baris baru.
    form.querySelector('[name="isi"]').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    // Posisi awal berada di pesan terbaru.
    areaPesan.scrollTop = areaPesan.scrollHeight;

    // Periksa pesan baru setiap 2 detik.
    setInterval(ambilPesanBaru, 2000);
});
</script>
@endsection