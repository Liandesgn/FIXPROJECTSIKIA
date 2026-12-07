
@extends('layouts.app')

@section('title', 'Konsultasi Bidan')

@section('content')
<div class="min-h-screen bg-white px-6 py-5 sm:px-7">

    {{-- Judul halaman --}}
    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">
            Konsultasi Bidan
        </h1>
        <p class="mt-1 text-xs text-gray-600">
            Konsultasi Bidan / Riwayat
        </p>
    </div>

    {{-- Panel Riwayat --}}
    <div class="w-full max-w-[560px] overflow-hidden rounded-xl border border-gray-200 bg-white">

        {{-- Header panel --}}
        <div class="flex min-h-[53px] items-center justify-between gap-2 border-b border-gray-200 px-3 py-2">

            <a href="{{ route('ibu.konsultasi.index') }}"
               class="inline-flex shrink-0 items-center gap-1 rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium text-gray-700 hover:bg-gray-100">
                <span class="text-sm">←</span>
                Kembali ke chat
            </a>

            <h2 class="text-xs font-semibold text-gray-800">
                Riwayat Konsultasi
            </h2>

            <span class="shrink-0 text-[9px] text-gray-500">
                Sesi yang sudah selesai
            </span>
        </div>

        {{-- Daftar sesi --}}
        <div class="min-h-[385px] space-y-2 bg-white px-4 py-4">

            @forelse ($riwayat as $item)
                @php
                    $pesanTerakhir = $item->pesan->first();
                @endphp

                <div class="flex min-h-[66px] items-center justify-between gap-3 rounded-lg border border-gray-300 bg-white px-4 py-2.5">

                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-semibold text-gray-800">
                            {{ $item->tanggal_sesi?->translatedFormat('l, d/m/Y') ?? 'Tanggal tidak tersedia' }}
                        </p>

                        <p class="mt-0.5 text-[9px] text-gray-500">
                            {{ $bidan->user->name ?? 'Bidan' }}
                        </p>

                        <p class="mt-2 truncate text-[9px] text-gray-500">
                            {{ $pesanTerakhir?->isi ?? 'Belum ada pesan.' }}
                        </p>
                    </div>

                    <a href="{{ route('ibu.konsultasi.riwayat.show', [
                        'konsultasi' => $konsultasi->id,
                        'sesi' => $item->id,
                    ]) }}"
                       class="flex h-7 w-[65px] shrink-0 items-center justify-center rounded-md bg-gray-300 text-[10px] font-semibold text-gray-800 transition hover:bg-gray-400">
                        Buka
                    </a>

                </div>

            @empty
                <div class="flex min-h-[340px] flex-col items-center justify-center text-center">
                    <p class="text-sm font-semibold text-gray-700">
                        Belum ada riwayat konsultasi
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        Sesi konsultasi yang sudah selesai akan muncul di sini.
                    </p>
                </div>
            @endforelse

        </div>

        {{-- Footer seperti wireframe, tetapi nonaktif --}}
        <div class="border-t border-gray-200 px-3 py-3">
            <div class="flex items-center gap-2">
                <input type="text"
                       disabled
                       placeholder="Tulis pesan untuk Bidan..."
                       class="h-9 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-[11px] text-gray-400 placeholder:text-gray-400">

                <button type="button"
                        disabled
                        class="h-9 w-[78px] shrink-0 rounded-lg bg-gray-300 text-xs font-semibold text-gray-600">
                    Kirim
                </button>
            </div>
        </div>

    </div>
</div>
@endsection
