@extends('layouts.app')

@section('title', 'Dashboard Ibu')

@section('content')
@php
    $user = $user ?? auth()->user();

    $profil = $user?->ibu;
    $wk = $profil?->wilayahKerja;

    // Label di pill banner (tetap seperti sebelumnya).
    $wilayahLabel = $wk
        ? trim(
            ($wk->kelurahan ? 'Desa ' . $wk->kelurahan : '') .
            ($wk->kecamatan ? ', Kec. ' . $wk->kecamatan : ''),
            ', '
        )
        : null;

    $hamil = $profil?->sedangHamil() ?? false;

    $namaDepan = \Illuminate\Support\Str::of($user?->name ?? 'Ibu')->trim()->before(' ')->toString();

    $anakList   = $anakList ?? $profil?->anak ?? collect();
    $jadwalList = collect($jadwalPosyandu ?? [])->take(3);
    $notifList  = collect($notifikasiTerbaru ?? $notifikasi ?? [])->take(3);

    // Kartu ringkasan.
    $usiaKehamilan = $hamil && $profil?->usia_kehamilan_sekarang !== null
        ? $profil->usia_kehamilan_sekarang . ' minggu'
        : '-';

    $hplTeks = $hamil && $profil?->hpl
        ? $profil->hpl->translatedFormat('d M Y')
        : '-';

    // Tingkat risiko ibu dari pemeriksaan terakhir:
    // normal => Rendah, perlu_perhatian => Tinggi.
    $statusPemeriksaanIbu = $pemeriksaanIbuTerakhir?->status_kesehatan ?? null;

    $tingkatRisiko = match ($statusPemeriksaanIbu) {
        'normal' => 'Rendah',
        'perlu_perhatian' => 'Tinggi',
        default => '-',
    };

    $cards = [
        ['Usia kehamilan', $usiaKehamilan],
        ['Perkiraan lahir (HPL)', $hplTeks],
        ['Tingkat risiko', $tingkatRisiko],
        ['Anak', $anakList->count()],
    ];

    $thClass = 'whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wide text-slate-500';
    $tdClass = 'px-4 py-3 text-sm text-slate-800';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Halo, {{ $namaDepan }}
        </h1>

        <p class="mt-1 text-sm font-medium text-slate-500">Ringkasan data keluarga</p>
    </div>

    {{-- Banner sapaan --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
        <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
        <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

        <div class="relative max-w-2xl">
            <p class="text-[11px] font-bold uppercase tracking-wider text-white/90 sm:text-xs">
                Dashboard Orang Tua
            </p>

            <h2 class="mt-1 text-lg font-bold leading-tight sm:text-xl">
                <span data-greeting>Selamat datang</span>, {{ $user?->name ?? 'Ibu' }}!
            </h2>

            <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">
                Selamat datang di SI-KIA. Pantau kesehatan ibu dan anak
                serta dapatkan informasi layanan Posyandu di wilayah Anda.
            </p>

            @if ($wilayahLabel)
                <span class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-white/20 px-3 py-1 text-xs font-semibold text-white">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>
                    </svg>
                    {{ $wilayahLabel }}
                </span>
            @endif
        </div>
    </section>

    {{-- Kartu ringkasan --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as [$label, $nilai])
            <div class="rounded-2xl border border-[#F1D5E0] bg-white p-4 shadow-sm">
                <p class="text-sm font-semibold leading-snug text-[#542D3D]">{{ $label }}</p>
                <p class="mt-3 text-xl font-bold leading-none text-[#C9517E]">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>

    {{-- Jadwal Terdekat dan Notifikasi Terbaru --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Jadwal Terdekat --}}
        <section>
            <h2 class="mb-3 text-lg font-bold text-[#542D3D]">Jadwal Terdekat</h2>

            <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                @if ($jadwalList->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[22rem] text-left">
                            <thead class="border-b border-[#F1D5E0]">
                                <tr>
                                    <th class="{{ $thClass }}">Jadwal</th>
                                    <th class="{{ $thClass }}">Tanggal</th>
                                    <th class="{{ $thClass }}">Lokasi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-[#F7E6ED]">
                                @foreach ($jadwalList as $jadwal)
                                    <tr>
                                        <td class="{{ $tdClass }} font-semibold text-[#542D3D]">
                                            {{ $jadwal->jenis_kegiatan ?? $jadwal->nama_posyandu ?? 'Kegiatan Posyandu' }}
                                        </td>
                                        <td class="{{ $tdClass }} whitespace-nowrap font-semibold">
                                            {{ $jadwal->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('d M') : '-' }}
                                        </td>
                                        <td class="{{ $tdClass }}">{{ $jadwal->lokasi ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="px-4 py-8 text-center text-sm text-slate-500">Belum ada jadwal Posyandu mendatang.</p>
                @endif
            </div>
        </section>

        {{-- Notifikasi Terbaru --}}
        <section>
            <h2 class="mb-3 text-lg font-bold text-[#542D3D]">Notifikasi Terbaru</h2>

            <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
                @if ($notifList->isNotEmpty())
                    <ul class="divide-y divide-[#F7E6ED]">
                        @foreach ($notifList as $notifikasi)
                            @php
                                $teksNotif = $notifikasi->pesan
                                    ?? $notifikasi->judul
                                    ?? $notifikasi->message
                                    ?? 'Notifikasi';

                                $tglNotif = $notifikasi->tanggal
                                    ?? $notifikasi->created_at
                                    ?? null;
                            @endphp

                            <li class="flex items-center justify-between gap-3 px-4 py-3">
                                <p class="min-w-0 text-xs text-slate-600">{{ $teksNotif }}</p>

                                <span class="shrink-0 text-xs font-bold text-slate-900">
                                    {{ $tglNotif ? \Carbon\Carbon::parse($tglNotif)->translatedFormat('d M') : '-' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
                @endif
            </div>
        </section>

    </div>

</div>
@endsection