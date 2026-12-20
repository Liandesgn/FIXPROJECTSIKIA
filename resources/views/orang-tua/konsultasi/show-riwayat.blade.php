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
            Konsultasi Bidan / Riwayat / {{ $sesi->tanggal_sesi?->translatedFormat('d/m/Y') }}
        </p>
    </div>

    {{-- Panel Detail --}}
    <div class="w-full max-w-[560px] overflow-hidden rounded-xl border border-gray-200 bg-white">

        {{-- Header detail --}}
        <div class="flex min-h-[45px] items-center justify-between gap-2 border-b border-gray-200 px-3 py-2">

            <a href="{{ route('ibu.konsultasi.index') }}"
               class="inline-flex shrink-0 items-center gap-1 rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium text-gray-700 hover:bg-gray-100">
                <span class="text-sm">←</span>
                Kembali ke chat
            </a>

            <h2 class="text-xs font-semibold text-gray-800">
                {{ $sesi->tanggal_sesi?->translatedFormat('l, d/m/Y') }}
            </h2>

            <a href="{{ route('ibu.konsultasi.riwayat', [
                'konsultasi' => $konsultasi->id,
            ]) }}"
               class="inline-flex shrink-0 items-center gap-1 rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium text-gray-700 hover:bg-gray-100">
                Daftar riwayat
            </a>
        </div>

        {{-- Informasi hanya baca --}}
        <div class="mx-4 mt-2 flex min-h-[22px] items-center justify-center rounded-md border border-gray-300 bg-gray-100 px-2 py-1">
            <p class="text-center text-xs text-gray-600">
                Sesi ini sudah selesai dan hanya dapat dibaca
            </p>
        </div>

        {{-- Area percakapan --}}
        <div id="area-riwayat"
             class="flex min-h-[315px] max-h-[480px] flex-col gap-5 overflow-y-auto bg-white px-3 py-5">

            @forelse ($sesi->pesan as $item)

                @if ($item->pengirim === 'ibu')

                    {{-- Pesan Ibu: kanan --}}
                    <div class="flex justify-end">
                        <div class="max-w-[85%]">
                            <div class="rounded-xl rounded-br-sm bg-[#F1F1F1] px-3 py-2.5 text-sm leading-relaxed text-gray-800">
                                <p class="whitespace-pre-line break-words">{{ $item->isi }}</p>

                                <p class="mt-2 text-right text-[11px] text-gray-500">
                                    {{ $item->created_at->format('H:i') }}
                                </p>
                            </div>
                        </div>
                    </div>

                @else

                    {{-- Pesan Bidan: kiri --}}
                    <div class="flex justify-start">
                        <div class="max-w-[85%]">
                            <div class="rounded-xl rounded-bl-sm border border-gray-300 bg-[#F5F5F5] px-3 py-2.5 text-sm leading-relaxed text-gray-800">
                                <p class="whitespace-pre-line break-words">{{ $item->isi }}</p>

                                <p class="mt-2 text-right text-[11px] text-gray-500">
                                    {{ $item->created_at->format('H:i') }}
                                </p>
                            </div>
                        </div>
                    </div>

                @endif

            @empty
                <div class="flex flex-1 items-center justify-center text-center">
                    <p class="text-xs text-gray-500">
                        Belum ada pesan dalam sesi ini.
                    </p>
                </div>
            @endforelse

        </div>

        {{-- Footer nonaktif --}}
        <div class="border-t border-gray-200 px-3 py-3">
            <div class="flex items-center gap-2">
                <input type="text"
                       disabled
                       placeholder="Tulis pesan untuk Bidan..."
                       class="h-11 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-400 placeholder:text-gray-400">

                <button type="button"
                        disabled
                        class="h-11 w-[88px] shrink-0 rounded-lg bg-gray-300 text-sm font-semibold text-gray-600">
                    Kirim
                </button>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const areaRiwayat = document.getElementById('area-riwayat');

        if (areaRiwayat) {
            areaRiwayat.scrollTop = areaRiwayat.scrollHeight;
        }
    });
</script>
@endsection