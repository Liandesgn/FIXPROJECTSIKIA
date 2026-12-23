@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
@php
    if (method_exists($notifikasi, 'appends')) {
        $notifikasi->appends(request()->query());
    }

    $ikonJadwal = 'M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z';
    $ikonUmum = 'M6 9a6 6 0 1 1 12 0c0 5 2 6.5 2 6.5H4S6 14 6 9Zm4 9.5a2 2 0 0 0 4 0';

    // [label, warna, ikon]
    $jenisNotifikasi = [
        'pengingat_h3'     => ['Pengingat H-3', 'bg-emerald-100 text-emerald-800', $ikonJadwal],
        'pengingat_hari_h' => ['Pengingat Hari H', 'bg-amber-100 text-amber-800', $ikonJadwal],
        'pesan_konsultasi' => ['Pesan Konsultasi', 'bg-[#FCE7F0] text-[#8F3157]', 'M21 11.5a8.5 8.5 0 0 1-12.8 7.3L3 20l1.2-4.2A8.5 8.5 0 1 1 21 11.5Z'],
        'risiko_tinggi'    => ['Risiko Tinggi', 'bg-red-100 text-red-700', 'M12 3 2 21h20L12 3Zm0 7v5m0 3h.01'],
    ];
@endphp

<div class="w-full space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-[#542D3D] sm:text-3xl">Notifikasi</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            {{ $jumlahBelumDibaca > 0 ? $jumlahBelumDibaca . ' notifikasi belum dibaca' : 'Tidak ada notifikasi baru' }}
        </p>
    </div>

    <div class="max-h-[calc(clamp(18rem,60dvh,36rem)_+_8rem)] overflow-y-auto rounded-xl border border-[#F1D5E0] bg-white shadow-sm">
        @forelse ($notifikasi as $item)
            @php
                $data = $item->data ?? [];
                $kategori = $data['kategori_jadwal'] ?? null;
                $kunci = $data['jenis'] ?? $data['tipe'] ?? $data['jenis_notifikasi'] ?? null;
                [$label, $warna, $ikon] = $jenisNotifikasi[$kunci] ?? [null, 'bg-[#FCE7F0] text-[#C9517E]', $ikonUmum];

                if (in_array($kategori, ['pemeriksaan', 'posyandu'])) {
                    $isi = $kategori === 'pemeriksaan'
                        ? ($data['jenis_pemeriksaan'] ?? 'Pemeriksaan Ibu Hamil')
                        : ($data['jenis_kegiatan'] ?? 'Kegiatan Posyandu');

                    if (!empty($data['tanggal'])) {
                        $isi .= ', ' . \Carbon\Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('l d/m/Y');
                    }
                    if (!empty($data['waktu'])) {
                        $isi .= ' pukul ' . \Carbon\Carbon::parse($data['waktu'])->format('H.i');
                    }
                    if (!empty($data['lokasi'])) $isi .= ' di ' . $data['lokasi'];
                    if (!empty($data['rw'])) $isi .= ' | ' . $data['rw'];
                    if (!empty($data['bidan'])) $isi .= ' | Bidan: ' . $data['bidan'];
                    if (!empty($data['kader'])) $isi .= ' | Kader: ' . $data['kader'];
                } else {
                    $isi = $data['isi'] ?? 'Ada informasi baru untuk Anda.';
                }

                $dibuat = $item->created_at;
                $waktuTampil = $dibuat?->isToday() ? 'Hari ini, ' . $dibuat->format('H.i') : $dibuat?->format('d/m/Y');
            @endphp

            <div class="flex gap-3 border-b border-l-4 border-b-[#F7E6ED] p-4 last:border-b-0 sm:p-5 {{ $item->read_at ? 'border-l-transparent' : 'border-l-[#C9517E] bg-[#FFF7FA]' }}">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $warna }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/>
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-[#542D3D]">{{ $data['judul'] ?? 'Notifikasi SI-KIA' }}</h2>
                        @unless ($item->read_at)
                            <span class="rounded-full bg-[#C9517E] px-2.5 py-0.5 text-xs font-bold text-white">Baru</span>
                        @endunless
                    </div>

                    <p class="mt-1 break-words text-sm leading-relaxed text-slate-700">{{ $isi }}</p>

                    @if (!empty($data['catatan']) && $kategori === 'pemeriksaan')
                        <p class="mt-1 text-xs text-slate-600">Catatan: {{ $data['catatan'] }}</p>
                    @endif

                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        @if ($label)
                            <span class="rounded-full px-3 py-1 font-bold {{ $warna }}">{{ $label }}</span>
                        @endif
                        <span class="text-slate-500">{{ $waktuTampil }}</span>
                        @if (($data['jenis'] ?? null) === 'pesan_konsultasi' && !empty($data['url']))
                            <a href="{{ $data['url'] }}" class="ml-auto rounded-md bg-[#C9517E] px-3 py-2 font-semibold text-white hover:bg-[#A93D67]">Buka percakapan</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="px-4 py-12 text-center">
                <p class="font-bold text-[#542D3D]">Belum ada notifikasi</p>
                <p class="mt-1 text-sm text-slate-600">Notifikasi baru akan muncul di halaman ini.</p>
            </div>
        @endforelse
    </div>

    @if ($notifikasi->hasPages())
        <x-pagination :paginator="$notifikasi" satuan="notifikasi" />
    @endif
</div>
@endsection