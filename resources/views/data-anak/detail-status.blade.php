@extends('layouts.app')

@section('title', 'Detail Status Anak')

@section('content')
@php
    $tanggal = $pemeriksaan?->kegiatan?->tanggal ?? $pemeriksaan?->tgl_pemeriksaan;

    $formatAngka = fn ($nilai, $desimal = 1) => $nilai !== null
        ? number_format((float) $nilai, $desimal, ',', '.')
        : '-';

    $formatTanggal = fn ($nilai) => $nilai
        ? \Carbon\Carbon::parse($nilai)->format('d/m/Y')
        : '-';

    // Data pemeriksaan terakhir.
    $berat = $pemeriksaan?->berat_badan;
    $tinggi = $pemeriksaan?->tinggi_badan;

    // Semua imunisasi dan vitamin anak: dari Admin (tanpa pemeriksaan) dan dari Posyandu.
    $idPemeriksaan = \App\Models\PemeriksaanPosyandu::query()
        ->where('anak_id', $anak->id)
        ->pluck('id');
    $milikAnak = fn ($q) => $q->where('anak_id', $anak->id)
        ->orWhereIn('id_pemeriksaan', $idPemeriksaan);

    $imunisasi = \App\Models\ImunisasiAnak::query()
        ->with('jadwalImunisasi')
        ->where($milikAnak)
        ->get()
        ->map(fn ($item) => $item->jadwalImunisasi?->jenis_vaksin)
        ->filter()
        ->unique()
        ->implode(', ') ?: 'Belum diberikan';

    $vitamin = \App\Models\PemberianVitaminAnak::query()
        ->with('jadwalVitamin')
        ->where($milikAnak)
        ->get()
        ->map(fn ($item) => $item->jadwalVitamin?->jenis_vitamin)
        ->filter()
        ->unique()
        ->implode(', ') ?: 'Belum diberikan';

    // Umur anak pada tanggal pemeriksaan terakhir.
    $umur = '-';

    if ($anak->tgl_lahir && $tanggal) {
        $lahir = \Carbon\Carbon::parse($anak->tgl_lahir)->startOfDay();
        $diperiksa = \Carbon\Carbon::parse($tanggal)->startOfDay();

        if ($lahir->lte($diperiksa)) {
            $selisih = $lahir->diff($diperiksa);
            $bagian = [];

            if ($selisih->y > 0 || $selisih->m > 0) {
                if ($selisih->y > 0) $bagian[] = $selisih->y . ' tahun';
                if ($selisih->m > 0) $bagian[] = $selisih->m . ' bulan';
                if ($selisih->d > 0) $bagian[] = $selisih->d . ' hari';
            } else {
                $minggu = intdiv($selisih->d, 7);
                $hari = $selisih->d % 7;

                if ($minggu > 0) $bagian[] = $minggu . ' minggu';
                if ($hari > 0) $bagian[] = $hari . ' hari';
            }

            $umur = implode(' ', $bagian) ?: '0 hari';
        }
    }

    $labelStunting = match ($pemeriksaan?->status_stunting) {
        'normal' => 'Normal',
        'pendek' => 'Pendek (Stunting)',
        'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
        default => 'Belum diperiksa',
    };

    $labelRisiko = match ($pemeriksaan?->tingkat_risiko) {
        'rendah' => 'Risiko Rendah',
        'sedang' => 'Risiko Sedang',
        'tinggi' => 'Risiko Tinggi',
        default => 'Belum diketahui',
    };

    $warnaStunting = match ($pemeriksaan?->status_stunting) {
        'normal' => 'bg-green-100 text-green-700',
        'pendek' => 'bg-orange-100 text-orange-700',
        'sangat_pendek' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $warnaRisiko = match ($pemeriksaan?->tingkat_risiko) {
        'rendah' => 'bg-green-100 text-green-700',
        'sedang' => 'bg-yellow-100 text-yellow-700',
        'tinggi' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $statusTersedia = $pemeriksaan
        && $pemeriksaan->z_score_tbu !== null
        && $pemeriksaan->status_stunting !== null;

    // Faktor stunting dihitung berdasarkan Z-score TB/U.
    $faktorStunting = $pemeriksaan?->z_score_tbu !== null
        ? 'Z-score TB/U: ' . $formatAngka($pemeriksaan->z_score_tbu, 2)
        : 'Belum tersedia';

    $saran = match ($pemeriksaan?->status_stunting) {
        'sangat_pendek' => 'Segera konsultasikan hasil pertumbuhan anak dengan bidan atau tenaga kesehatan untuk mendapatkan pemeriksaan dan tindak lanjut.',
        'pendek' => 'Konsultasikan hasil pertumbuhan anak dengan bidan dan lakukan pemantauan pertumbuhan secara berkala.',
        'normal' => 'Tetap jaga asupan gizi seimbang dan lakukan pemantauan pertumbuhan anak secara rutin.',
        default => 'Belum ada saran karena data pemeriksaan status stunting belum tersedia.',
    };

    $baris = [
        'Pemeriksaan terakhir' => $formatTanggal($tanggal),
        'Umur' => $umur,
        'BB / TB' => $formatAngka($berat) . ' kg / ' . $formatAngka($tinggi) . ' cm',
        'Vaksin' => $imunisasi,
        'Vitamin' => $vitamin,
     
        'Saran' => $saran,
    ];

    $kembaliDiAtas = ($base ?? 'admin') !== 'ibu';

    // Konteks asal khusus Bidan.
    $dariPosyandu = ($base ?? 'admin') === 'bidan'
        && request('dari') === 'posyandu';

    $remahRoti = $dariPosyandu ? 'Posyandu Anak' : 'Data Anak';

    $urlKembali = route($base . '.data-anak.show', $anak)
        . ($dariPosyandu ? '?dari=posyandu' : '');

    $btnKembali = 'inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
@endphp

<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul halaman --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Detail Status {{ $anak->nama_anak }}
            </h1>

            <p class="mt-1 text-sm font-medium text-slate-600">
                {{ $remahRoti }} / Detail / {{ $anak->nama_anak }}
            </p>
        </div>

        @if ($kembaliDiAtas)
            <a href="{{ $urlKembali }}" class="{{ $btnKembali }}">
                Kembali
            </a>
        @endif
    </div>

    {{-- Kartu Detail Status Anak --}}
    <section class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        <div class="px-5 py-5">

            {{-- Judul status --}}
            <h2 class="text-lg font-bold text-[#542D3D]">
                Status Anak - {{ $anak->nama_anak }}
            </h2>

            {{-- Badge status --}}
            <div class="mt-3 flex flex-wrap gap-2">
                <span class="rounded-full px-4 py-2 text-xs font-bold {{ $warnaStunting }}">
                    {{ $labelStunting }}
                </span>

                <span class="rounded-full px-4 py-2 text-xs font-bold {{ $warnaRisiko }}">
                    {{ $labelRisiko }}
                </span>
            </div>

            <div class="my-4 border-t border-[#F1D5E0]"></div>

            {{-- Informasi status anak --}}
            @if ($statusTersedia)
                <dl class="divide-y divide-[#F7E6ED]">
                    @foreach ($baris as $label => $nilai)
                        <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">

                            <dt class="text-sm font-medium text-slate-700">
                                {{ $label }}
                            </dt>

                            <dd class="break-words text-sm font-medium text-[#542D3D]">
                                {{ $nilai }}
                            </dd>

                        </div>
                    @endforeach
                </dl>
            @else
                <div class="py-8 text-center">
                    <p class="text-sm font-semibold text-slate-600">
                        Belum ada data status stunting anak.
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Detail status akan ditampilkan setelah hasil pemeriksaan tersimpan.
                    </p>
                </div>

                {{-- Tetap tampilkan vaksin dan vitamin dari data anak --}}
                <dl class="mt-3 divide-y divide-[#F7E6ED]">
                    <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-medium text-slate-700">Vaksin</dt>
                        <dd class="text-sm font-medium text-[#542D3D]">{{ $imunisasi }}</dd>
                    </div>

                    <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-medium text-slate-700">Vitamin</dt>
                        <dd class="text-sm font-medium text-[#542D3D]">{{ $vitamin }}</dd>
                    </div>
                </dl>
            @endif

        </div>
    </section>

    {{-- Tombol kembali untuk Ibu --}}
    @unless ($kembaliDiAtas)
        <div class="flex justify-end pb-3">
            <a href="{{ $urlKembali }}" class="{{ $btnKembali }}">
                Kembali
            </a>
        </div>
    @endunless

</div>
@endsection