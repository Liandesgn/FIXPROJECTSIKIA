@extends('layouts.app')

@section('title', 'Detail Riwayat Konsultasi')

@section('content')
<div class="min-h-screen bg-white px-5 py-5 sm:px-7">

    <div class="mb-5">
        <h1 class="text-[22px] font-bold text-gray-900">
            Riwayat Konsultasi - {{ $konsultasi->ibu->user->name ?? 'Ibu' }}
        </h1>

        <p class="mt-1 text-xs text-gray-600">
            Konsultasi /
            {{ $konsultasi->ibu->user->name ?? 'Ibu' }} /
            Riwayat /
            {{ $sesi->tanggal_sesi?->translatedFormat('d F Y') ?? '-' }}
        </p>
    </div>

    <div class="w-full max-w-[750px] overflow-hidden rounded-xl border border-gray-200 bg-white">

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

                    <p class="truncate text-[9px] text-gray-500">
                        {{ $konsultasi->ibu->wilayahKerja?->nama_wilayah ?? 'Wilayah Ibu' }}
                    </p>
                </div>
            </div>

            <a href="{{ route('bidan.konsultasi.riwayat', [
                    'konsultasi' => $konsultasi->id,
                ]) }}"
               class="shrink-0 rounded-md border border-[#E99AB7] bg-[#FCE7F0] px-2.5 py-1.5 text-[9px] font-semibold text-[#C9517E] transition hover:bg-[#F1D5E0]">
                Riwayat Konsultasi
            </a>
        </div>

        {{-- Informasi tanggal --}}
        <div class="border-b border-gray-100 bg-[#FFF7FA] px-3 py-2 text-center">
            <span class="text-[10px] font-medium text-gray-600">
                Percakapan tanggal
                {{ $sesi->tanggal_sesi?->translatedFormat('d F Y') ?? $sesi->selesai_at?->translatedFormat('d F Y') ?? '-' }}
            </span>
        </div>

        {{-- Isi percakapan --}}
        <div id="area-riwayat"
             class="flex max-h-[600px] min-h-[350px] flex-col gap-3 overflow-y-auto bg-white px-3 py-4 sm:px-4">

            @forelse ($sesi->pesan as $pesan)

                {{-- Pesan otomatis --}}
                @if ($pesan->jenis === 'otomatis')

                    <div class="flex justify-center">
                        <div class="w-full max-w-[90%] rounded-lg border border-[#F1D5E0] bg-[#FFF7FA] px-3 py-2.5">

                            <p class="mb-1 text-center text-xs font-semibold text-[#C9517E]">
                                Informasi Otomatis
                            </p>

                            <p class="whitespace-pre-line text-center text-sm leading-relaxed text-gray-600">
                                {{ $pesan->isi }}
                            </p>

                            <p class="mt-2 text-center text-[11px] text-gray-400">
                                {{ $pesan->created_at?->format('H:i') }}
                            </p>

                        </div>
                    </div>

                {{-- Pesan dari Ibu (kiri) --}}
                @elseif ($pesan->pengirim === 'ibu')

                    <div class="flex justify-start">
                        <div class="max-w-[85%]">

                            <div class="rounded-xl rounded-tl-sm bg-[#FCE7F0] px-3 py-2.5">
                                <p class="whitespace-pre-line text-sm leading-relaxed text-gray-800">
                                    {{ $pesan->isi }}
                                </p>
                            </div>

                            <p class="mt-1 text-[11px] text-gray-400">
                                Ibu · {{ $pesan->created_at?->format('H:i') }}
                            </p>

                        </div>
                    </div>

                {{-- Pesan dari Bidan (kanan) --}}
                @else

                    <div class="flex justify-end">
                        <div class="max-w-[85%]">

                            <div class="rounded-xl rounded-tr-sm border border-gray-200 bg-gray-50 px-3 py-2.5">
                                <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700">
                                    {{ $pesan->isi }}
                                </p>
                            </div>

                            <p class="mt-1 text-right text-[11px] text-gray-400">
                                Bidan · {{ $pesan->created_at?->format('H:i') }}
                            </p>

                        </div>
                    </div>

                @endif

            @empty

                <div class="py-12 text-center">
                    <p class="text-xs text-gray-500">
                        Belum ada pesan dalam sesi ini.
                    </p>
                </div>

            @endforelse

        </div>

        {{-- Footer hanya-baca --}}
        <div class="border-t border-gray-200 bg-gray-50 px-3 py-3">
            <div class="flex items-center gap-2">

                <input type="text"
                       disabled
                       placeholder="Riwayat konsultasi hanya dapat dibaca."
                       class="h-11 min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-400">

                <button type="button"
                        disabled
                        class="h-11 w-[88px] shrink-0 rounded-lg bg-gray-300 text-sm font-semibold text-gray-500">
                    Kirim
                </button>

            </div>
        </div>

        {{-- Kembali ke riwayat Ibu yang sama --}}
        <div class="border-t border-gray-100 px-3 py-3">

            <a href="{{ route('bidan.konsultasi.riwayat', [
                    'konsultasi' => $konsultasi->id,
                ]) }}"
               class="inline-flex items-center gap-1 rounded-md border border-gray-300 px-3 py-1.5 text-[10px] font-medium text-gray-700 transition hover:bg-gray-100">

                Kembali ke Riwayat Konsultasi

            </a>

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