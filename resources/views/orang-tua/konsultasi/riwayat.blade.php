@extends('layouts.app')

@section('title', 'Riwayat Konsultasi')

@section('content')
<x-tema-konsultasi />
<div class="min-h-screen bg-white px-5 py-5 sm:px-7">
    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">Riwayat Konsultasi - {{ $bidan->user->name ?? 'Bidan' }}</h1>
        <p class="mt-1 text-xs text-gray-600">Konsultasi / Riwayat</p>
    </div>

    <div class="w-full overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="flex min-h-[53px] items-center justify-between gap-2 border-b border-gray-200 px-3 py-2">
            <h2 class="text-xs font-semibold text-gray-800">Sesi Konsultasi Selesai</h2>
            <a href="{{ route('ibu.konsultasi.index') }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium">Kembali ke Chat</a>
        </div>

        <div class="h-[calc(clamp(18rem,60dvh,36rem)_+_4.5rem)] overflow-y-auto divide-y divide-gray-100">
            @forelse ($riwayat as $sesi)
                <a href="{{ route('ibu.konsultasi.riwayat.show', ['konsultasi' => $konsultasi->id, 'sesi' => $sesi->id]) }}"
                   class="flex items-center gap-3 px-4 py-3 transition hover:bg-[#FFF7FA]">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-xs font-bold text-[#C9517E]">
                        {{ strtoupper(substr($bidan->user->name ?? 'B', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="truncate text-xs font-semibold text-gray-800">{{ $bidan->user->name ?? 'Bidan' }}</p>
                            <span class="text-[10px] text-gray-500">{{ ($sesi->tanggal_sesi ?? $sesi->selesai_at)?->locale('id')->translatedFormat('d F Y') ?? '-' }}</span>
                        </div>
                        <p class="mt-1 truncate text-[10px] text-gray-500">{{ $sesi->pesan->first()?->isi ?? 'Tidak ada pesan dalam sesi ini.' }}</p>
                        <span class="mt-1 inline-block rounded-full bg-[#FCE7F0] px-2 py-0.5 text-[9px] font-semibold text-[#C9517E]">Selesai</span>
                    </div>
                    <span class="shrink-0 text-gray-400">&rsaquo;</span>
                </a>
            @empty
                <p class="px-4 py-14 text-center text-xs text-gray-500">Belum ada riwayat konsultasi.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection