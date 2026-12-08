
@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
@php
    if (method_exists($notifikasi, 'appends')) {
        $notifikasi->appends(request()->query());
    }

    // Lencana jenis notifikasi
    $jenisNotifikasi = [
        'pengingat_h3'     => ['Pengingat H-3', 'bg-slate-100 text-slate-700'],
        'pengingat_hari_h' => ['Pengingat Hari H', 'bg-amber-100 text-amber-700'],
        'pesan_konsultasi' => ['Pesan Konsultasi', 'bg-[#FCE7F0] text-[#C9517E]'],
        'risiko_tinggi'    => ['Risiko Tinggi', 'bg-red-100 text-red-700'],
    ];
@endphp

<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul + tombol tandai semua --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Notifikasi
            </h1>

            <p class="mt-1 text-sm font-medium text-slate-700">
                {{ $jumlahBelumDibaca > 0
                    ? $jumlahBelumDibaca . ' notifikasi ditampilkan'
                    : 'Tidak ada notifikasi baru' }}
            </p>
        </div>
    </div>

    {{-- Daftar notifikasi --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        @forelse ($notifikasi as $item)
            @php
                $data = $item->data ?? [];
                $kategori = $data['kategori_jadwal'] ?? null;

                $kunciJenis = $data['jenis']
                    ?? $data['tipe']
                    ?? $data['jenis_notifikasi']
                    ?? null;

                $lencana = $jenisNotifikasi[$kunciJenis] ?? null;

                // Isi notifikasi
                if ($kategori === 'pemeriksaan' || $kategori === 'posyandu') {
                    $namaJadwal = $kategori === 'pemeriksaan'
                        ? ($data['jenis_pemeriksaan'] ?? 'Pemeriksaan Ibu Hamil')
                        : ($data['jenis_kegiatan'] ?? 'Kegiatan Posyandu');

                    $tanggalJadwal = !empty($data['tanggal'])
                        ? \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('l d/m/Y')
                        : null;

                    $waktuJadwal = !empty($data['waktu'])
                        ? \Carbon\Carbon::parse($data['waktu'])->format('H.i')
                        : null;

                    $isi = trim(
                        $namaJadwal
                        . ($tanggalJadwal ? ', ' . $tanggalJadwal : '')
                        . ($waktuJadwal ? ' pukul ' . $waktuJadwal : '')
                        . (!empty($data['lokasi']) ? ' di ' . $data['lokasi'] : '')
                    );

                    if (!empty($data['rw'])) {
                        $isi .= ' | ' . $data['rw'];
                    }

                    if (!empty($data['bidan'])) {
                        $isi .= ' | Bidan: ' . $data['bidan'];
                    }

                    if (!empty($data['kader'])) {
                        $isi .= ' | Kader: ' . $data['kader'];
                    }
                } else {
                    $isi = $data['isi'] ?? 'Ada informasi baru untuk Anda.';
                }

                // Waktu notifikasi dibuat
                $dibuat = $item->created_at;

                $waktuTampil = $dibuat?->isToday()
                    ? 'Hari ini, ' . $dibuat->format('H.i')
                    : $dibuat?->format('d/m/Y');
            @endphp

            <div class="flex gap-3 border-b border-[#F7E6ED] p-4 transition-colors last:border-b-0 hover:bg-[#FCE7F0]/40 sm:p-5
                        {{ $item->read_at ? '' : 'bg-[#FFF7FA]' }}">

                {{-- Ikon --}}
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#FCE7F0] text-[#C9517E]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8"/>
                    </svg>
                </span>

                {{-- Isi --}}
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-[#542D3D]">
                            {{ $data['judul'] ?? 'Notifikasi SI-KIA' }}
                        </h2>

                        @if (!$item->read_at)
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#C9517E] px-2.5 py-0.5 text-xs font-bold text-white">
                                Baru
                            </span>
                        @endif
                    </div>

                    <p class="mt-1 break-words text-sm font-medium leading-relaxed text-slate-700">
                        {{ $isi }}
                    </p>

                    @if (
                            ($data['jenis'] ?? null) === 'pesan_konsultasi'
                            && !empty($data['url'])
                        )
                            <a href="{{ $data['url'] }}"
                            class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#C9517E] hover:text-[#542D3D]">
                                Buka percakapan
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M7 17 17 7M7 7h10v10"/>
                                </svg>
                            </a>
                        @endif

                    @if (!empty($data['catatan']) && $kategori === 'pemeriksaan')
                        <p class="mt-1 text-xs font-medium text-slate-600">
                            Catatan: {{ $data['catatan'] }}
                        </p>
                    @endif
                </div>

                {{-- Waktu dan lencana --}}
                <div class="flex shrink-0 flex-col items-end gap-2">
                    <span class="whitespace-nowrap text-xs font-medium text-slate-500">
                        {{ $waktuTampil }}
                    </span>

                    @if ($lencana)
                        <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $lencana[1] }}">
                            {{ $lencana[0] }}
                        </span>
                    @endif
                </div>
            </div>

        @empty
            <div class="px-4 py-12 text-center">
                <svg class="mx-auto mb-3 h-10 w-10 text-[#E99AB7]"
                     viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M6 9a6 6 0 1 1 12 0c0 5 2 6.5 2 6.5H4S6 14 6 9Zm4 9.5a2 2 0 0 0 4 0"/>
                </svg>

                <p class="font-bold text-[#542D3D]">Belum ada notifikasi</p>
                <p class="mt-1 text-sm font-medium text-slate-600">
                    Notifikasi baru akan muncul di halaman ini.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if ($notifikasi->hasPages())
        @php
            $pg = $notifikasi;
            $awal = max($pg->currentPage() - 1, 1);
            $akhir = min($pg->currentPage() + 1, $pg->lastPage());

            $btn = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';

            $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
        @endphp

        <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row"
             aria-label="Navigasi halaman">

            <p class="text-xs font-medium text-slate-600">
                Menampilkan {{ $pg->firstItem() ?? 0 }}–{{ $pg->lastItem() ?? 0 }}
                dari {{ $pg->total() }} notifikasi
            </p>

            <div class="inline-flex items-center gap-1">
                @if ($pg->onFirstPage())
                    <span class="{{ $btnOff }}" aria-disabled="true">‹</span>
                @else
                    <a href="{{ $pg->previousPageUrl() }}"
                       aria-label="Halaman sebelumnya"
                       class="{{ $btn }} text-lg text-[#C9517E]">‹</a>
                @endif

                @if ($awal > 1)
                    <a href="{{ $pg->url(1) }}" class="{{ $btn }}">1</a>

                    @if ($awal > 2)
                        <span class="px-1 text-slate-400">…</span>
                    @endif
                @endif

                @for ($i = $awal; $i <= $akhir; $i++)
                    @if ($i === $pg->currentPage())
                        <span aria-current="page"
                              class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm">
                            {{ $i }}
                        </span>
                    @else
                        <a href="{{ $pg->url($i) }}" class="{{ $btn }}">
                            {{ $i }}
                        </a>
                    @endif
                @endfor

                @if ($akhir < $pg->lastPage())
                    @if ($akhir < $pg->lastPage() - 1)
                        <span class="px-1 text-slate-400">…</span>
                    @endif

                    <a href="{{ $pg->url($pg->lastPage()) }}" class="{{ $btn }}">
                        {{ $pg->lastPage() }}
                    </a>
                @endif

                @if ($pg->hasMorePages())
                    <a href="{{ $pg->nextPageUrl() }}"
                       aria-label="Halaman berikutnya"
                       class="{{ $btn }} text-lg text-[#C9517E]">›</a>
                @else
                    <span class="{{ $btnOff }}" aria-disabled="true">›</span>
                @endif
            </div>
        </nav>
    @endif

</div>
@endsection
