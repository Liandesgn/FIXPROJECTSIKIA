@extends('layouts.app')

@section('title', 'Detail Riwayat Konsultasi')

@section('content')
<x-tema-konsultasi />
<div class="min-h-screen bg-white px-5 py-5 sm:px-7">
    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">Riwayat Konsultasi - {{ $konsultasi->ibu->user->name ?? 'Ibu' }}</h1>
        <p class="mt-1 text-xs text-gray-600">Konsultasi / Riwayat / {{ $sesi->tanggal_sesi?->locale('id')->translatedFormat('d F Y') ?? '-' }}</p>
    </div>

    <div class="w-full overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="flex min-h-[65px] items-center justify-between gap-2 border-b border-gray-200 px-4 py-2">
            <h2 class="truncate text-sm font-semibold text-gray-800">{{ $konsultasi->ibu->user->name ?? 'Ibu' }}</h2>
            <a href="{{ route('bidan.konsultasi.riwayat', $konsultasi->id) }}" class="shrink-0 rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium">Daftar Riwayat</a>
        </div>

        <div id="area-riwayat" class="flex h-[clamp(18rem,60dvh,36rem)] flex-col gap-3 overflow-y-auto px-4 py-4">
            <div class="flex justify-center">
                <span class="rounded-full bg-gray-200 px-4 py-1 text-[11px]">Sesi selesai, hanya dapat dibaca</span>
            </div>

            @forelse ($sesi->pesan as $item)
                <div class="flex {{ $item->pengirim !== 'ibu' ? 'justify-end' : 'justify-start' }}">
                    @if ($item->jenis === 'otomatis')
                        <div class="w-full max-w-[340px] rounded-lg border p-3 text-[13px]">
                            <p class="font-bold">Layanan Konsultasi Sedang Tutup</p>
                            <p class="mt-1 whitespace-pre-line break-words">{{ $item->isi }}</p>
                            <p class="mt-1 text-right text-[11px] text-gray-500">{{ $item->created_at->format('H:i') }}</p>
                        </div>
                    @else
                        <div class="flex max-w-[85%] items-end gap-2 rounded-xl px-3 py-1.5 sm:max-w-[75%] {{ $item->pengirim !== 'ibu' ? 'rounded-br-sm' : 'rounded-bl-sm' }}">
                            <p class="min-w-0 whitespace-pre-line break-words text-sm leading-snug">{{ $item->isi }}</p>
                            <span class="shrink-0 text-[11px] leading-none">{{ $item->created_at->format('H:i') }}</span>
                        </div>
                    @endif
                </div>
            @empty
                <p class="m-auto text-xs text-gray-500">Belum ada pesan dalam sesi ini.</p>
            @endforelse
        </div>

        <div class="border-t border-gray-200 px-3 py-3">
            <input type="text" disabled placeholder="Riwayat hanya dapat dibaca" class="h-10 w-full rounded-lg border border-gray-300 bg-gray-50 px-3 text-sm">
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const area = document.getElementById('area-riwayat');
        if (area) area.scrollTop = area.scrollHeight;
    });
</script>
@endsection