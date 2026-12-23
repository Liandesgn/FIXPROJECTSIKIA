@extends('layouts.app')

@section('title', 'Riwayat Konsultasi')

@section('content')
<x-tema-konsultasi />
<div class="min-h-screen bg-white px-5 py-5 sm:px-7">

    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">
            Riwayat Konsultasi - {{ $konsultasi->ibu->user->name ?? 'Ibu' }}
        </h1>

        <p class="mt-1 text-xs text-gray-600">
            Konsultasi / {{ $konsultasi->ibu->user->name ?? 'Ibu' }} / Riwayat
        </p>
    </div>

    <div class="w-full max-w-[750px] overflow-hidden rounded-xl border border-gray-200 bg-white">

        <div class="flex min-h-[53px] items-center justify-between gap-2 border-b border-gray-200 px-3 py-2">
            <h2 class="text-xs font-semibold text-gray-800">
                Sesi Konsultasi Selesai
            </h2>

            <a href="{{ route('bidan.konsultasi.show', $konsultasi->id) }}"
               class="inline-flex items-center gap-1 rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium text-gray-700 hover:bg-gray-100">
                Kembali ke Chat
            </a>
        </div>

        <div class="h-[calc(clamp(18rem,60dvh,36rem)_+_4.5rem)] overflow-y-auto divide-y divide-gray-100">

           @forelse ($riwayat as $sesi)
    @php
        $namaIbu = $konsultasi->ibu->user->name ?? 'Ibu';
        $pesanTerakhir = $sesi->pesan->first();
    @endphp

    <a href="{{ route('bidan.konsultasi.riwayat.show', [
            'konsultasi' => $konsultasi->id,
            'sesi' => $sesi->id,
        ]) }}"
       class="flex items-center gap-3 px-4 py-3 transition hover:bg-[#FFF7FA]">

        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-xs font-bold text-[#C9517E]">
            {{ strtoupper(substr($namaIbu, 0, 1)) }}
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="truncate text-xs font-semibold text-gray-800">
                    {{ $namaIbu }}
                </p>

                <span class="shrink-0 text-[10px] text-gray-500">
                    {{ $sesi->tanggal_sesi?->translatedFormat('d F Y') ?? $sesi->selesai_at?->translatedFormat('d F Y') ?? '-' }}
                </span>
            </div>

            <p class="mt-1 truncate text-[10px] text-gray-500">
                {{ $pesanTerakhir?->isi ?? 'Tidak ada pesan dalam sesi ini.' }}
            </p>

            <span class="mt-1 inline-block rounded-full bg-[#FCE7F0] px-2 py-0.5 text-[9px] font-semibold text-[#C9517E]">
                Selesai
            </span>
        </div>

        <span class="shrink-0 text-gray-400">
            &rsaquo;
        </span>

    </a>

            @empty
                <div class="px-4 py-14 text-center">
                    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-5 w-5"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M8 7h8M8 11h8m-8 4h5m-9 4V5a2 2 0 0 1 2-2h10l4 4v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/>
                        </svg>
                    </div>

                    <p class="mt-3 text-xs font-semibold text-gray-700">
                        Belum ada riwayat konsultasi
                    </p>

                    <p class="mt-1 text-[10px] text-gray-400">
                        Sesi konsultasi yang sudah selesai akan muncul di sini.
                    </p>
                </div>
            @endforelse

        </div>
    </div>
</div>
@endsection