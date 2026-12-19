
@extends('layouts.app')

@section('title', 'Detail Status Kehamilan')

@section('content')
@php
    $tingkatRisiko = strtolower($pemeriksaan->tingkat_risiko ?? '');

    $tinggi = $tingkatRisiko === 'tinggi';
    $sedang = $tingkatRisiko === 'sedang';

    $labelRisiko = $tinggi
        ? 'Tinggi'
        : ($sedang ? 'Sedang' : ($tingkatRisiko === 'rendah' ? 'Rendah' : 'Belum Diklasifikasikan'));

    $warnaRisiko = $tinggi
        ? 'bg-red-100 text-red-700'
        : ($sedang
            ? 'bg-amber-100 text-amber-700'
            : ($tingkatRisiko === 'rendah' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600'));

    // Mengambil kode faktor risiko dari database.
    $faktorRisiko = collect(explode(';', $pemeriksaan->faktor_risiko ?? ''))
        ->map(fn ($faktor) => trim($faktor))
        ->filter()
        ->values();

    // Keterangan setiap kode faktor risiko.
   // Menyiapkan nilai pemeriksaan untuk keterangan faktor risiko.
$tekananDarah = $pemeriksaan->tekanan_sistolik . '/' . $pemeriksaan->tekanan_diastolik;

$usiaMinggu = (int) $pemeriksaan->usia_kehamilan;

$proteinAsli = strtolower(trim((string) $pemeriksaan->proteinuria));

$proteinTampilan = match ($proteinAsli) {
    '+', '+1', '1', '1+' => '+1',
    '+2', '2', '2+' => '+2',
    '+3', '3', '3+' => '+3',
    '+4', '4', '4+' => '+4',
    'negatif', '0' => 'negatif',
    default => $pemeriksaan->proteinuria,
};

// Keterangan dan status setiap kode faktor risiko.
$daftarKeteranganFaktor = [
    'T1' => [
        'status' => 'Tinggi, segera rujuk',
        'faktor' => "Tekanan darah sangat tinggi ({$tekananDarah} mmHg)",
    ],
    'T2' => [
        'status' => 'Tinggi, segera rujuk',
        'faktor' => 'Gejala berat',
    ],
    'T3' => [
        'status' => 'Tinggi',
        'faktor' => "Tekanan darah tinggi ({$tekananDarah} mmHg) disertai protein urin {$proteinTampilan}",
    ],
    'T4' => [
        'status' => 'Tinggi',
        'faktor' => "Tekanan darah tinggi ({$tekananDarah} mmHg) sebelum usia kehamilan 20 minggu",
    ],
    'T5' => [
        'status' => 'Tinggi',
        'faktor' => "Usia kehamilan {$usiaMinggu} minggu dan belum melahirkan",
    ],
    'S1' => [
        'status' => 'Sedang',
        'faktor' => "Tekanan darah meningkat ({$tekananDarah} mmHg) tanpa protein urin",
    ],
    'S2' => [
        'status' => 'Sedang',
        'faktor' => "Ada protein urin {$proteinTampilan} meski tekanan darah normal",
    ],
    'S3' => [
        'status' => 'Sedang',
        'faktor' => 'Gejala berat sebelum usia kehamilan 20 minggu',
    ],
    'N1' => [
        'status' => 'Normal',
        'faktor' => 'Tidak ditemukan faktor risiko berdasarkan pemeriksaan ini',
    ],
    'N2' => [
        'status' => 'Normal + peringatan',
        'faktor' => "Ada protein urin {$proteinTampilan} pada usia kehamilan sebelum 20 minggu",
    ],
];

    // Mengambil hanya kode yang dikenal.
    $kodeFaktorDitemukan = $faktorRisiko
        ->filter(fn ($kode) => isset($daftarKeteranganFaktor[$kode]))
        ->values();

    // Menghitung faktor risiko yang benar-benar termasuk kategori risiko.
    $jumlahFaktor = $kodeFaktorDitemukan
        ->filter(fn ($kode) => str_starts_with($kode, 'T') || str_starts_with($kode, 'S'))
        ->count();

    $formatTanggal = fn ($tanggal) => $tanggal
        ? \Carbon\Carbon::parse($tanggal)->format('d/m/Y')
        : '-';

    $namaIbu = $ibu->user?->name ?? 'Ibu';

    // Menentukan asal halaman dan tombol kembali.
    $base = $base ?? 'bidan';
    $dariDataIbu = request('dari') === 'data-ibu';

    if ($base === 'admin') {
        $remahRoti = 'Data Master / Data Ibu / Detail / Detail Status';
        $urlKembali = route('admin.data-ibu.show', $ibu->id);
    } elseif ($base === 'ibu') {
        $remahRoti = 'Data Ibu / Detail / Detail Status';
        $urlKembali = route('ibu.data-ibu.show', $ibu->id);
    } else {
        $remahRoti = $dariDataIbu
            ? 'Data Ibu / Detail / Detail Status'
            : 'Pemeriksaan / Detail / Detail Status';

        $urlKembali = route('bidan.pemeriksaan-ibu.show', $ibu->id)
            . ($dariDataIbu ? '?dari=data-ibu' : '');
    }

    $usiaKehamilanTeks = $ibu->usia_kehamilan_sekarang !== null
        ? $ibu->usia_kehamilan_sekarang . ' minggu'
        : '-';

    $hplTeks = $formatTanggal($ibu->hpl);

    // Menentukan aturan klasifikasi berdasarkan hasil perhitungan.
    if ($tinggi) {
        $aturan = 'Terdapat faktor risiko tinggi yang memerlukan perhatian segera.';
    } elseif ($sedang) {
        $aturan = 'Terdapat faktor risiko sedang yang memerlukan pemantauan.';
    } elseif ($tingkatRisiko === 'rendah') {
        $aturan = 'Tidak ditemukan faktor risiko tinggi atau sedang.';
    } else {
        $aturan = 'Belum ada aturan klasifikasi yang tersedia.';
    }

    $saran = $tinggi
        ? 'Segera hubungi Bidan atau datang ke Puskesmas'
        : ($sedang
            ? 'Konsultasikan hasil pemeriksaan kepada Bidan'
            : ($tingkatRisiko === 'rendah'
                ? 'Lanjutkan pemeriksaan kehamilan secara rutin'
                : 'Lakukan pemeriksaan lebih lanjut kepada Bidan'));
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul halaman --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Detail Status {{ $namaIbu }}
            </h1>

            <p class="mt-1 text-sm font-medium text-slate-700">
                {{ $remahRoti }}
            </p>
        </div>

        <a href="{{ $urlKembali }}"
           class="inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30">
            Kembali
        </a>
    </div>

    {{-- Kartu status risiko --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">

        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-4 sm:px-6">

            <h2 class="text-lg font-bold text-[#542D3D]">
                Status Risiko Kehamilan - {{ $namaIbu }}
            </h2>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex min-w-[6.5rem] justify-center rounded-full px-4 py-1 text-xs font-bold {{ $warnaRisiko }}">
                    {{ $labelRisiko }}
                </span>

                <span class="inline-flex rounded-full bg-white px-4 py-1 text-xs font-bold text-[#542D3D] ring-1 ring-[#E99AB7]">
                    Skor {{ $pemeriksaan->skor_risiko ?? 0 }} • {{ $jumlahFaktor }} faktor
                </span>
            </div>
        </div>

        
<dl class="divide-y divide-[#F7E6ED] px-5 sm:px-6">

    {{-- Pemeriksaan terakhir --}}
    <div class="grid grid-cols-1 gap-1 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
        <dt class="font-semibold text-slate-600">
            Pemeriksaan terakhir
        </dt>
        <dd class="font-bold text-[#542D3D]">
            {{ $formatTanggal($pemeriksaan->tgl_pemeriksaan) }}
        </dd>
    </div>

    {{-- Usia kehamilan --}}
    <div class="grid grid-cols-1 gap-1 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
        <dt class="font-semibold text-slate-600">
            Usia Kehamilan
        </dt>
        <dd class="font-bold text-[#542D3D]">
            {{ $usiaKehamilanTeks }}
        </dd>
    </div>

    {{-- HPL --}}
    <div class="grid grid-cols-1 gap-1 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
        <dt class="font-semibold text-slate-600">
            HPL
        </dt>
        <dd class="font-bold text-[#542D3D]">
            {{ $hplTeks }}
        </dd>
    </div>

    {{-- Faktor risiko --}}
    <div class="grid grid-cols-1 gap-2 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
        <dt class="font-semibold text-slate-600">
            Faktor Risiko
        </dt>

        <dd class="space-y-3">
            @forelse ($kodeFaktorDitemukan as $kode)
                @php
                    $detail = $daftarKeteranganFaktor[$kode];

                    if (str_starts_with($kode, 'T')) {
                        $warnaKartu = 'border-red-200 bg-red-50';
                        $warnaKode = 'bg-red-100 text-red-700';
                    } elseif (str_starts_with($kode, 'S')) {
                        $warnaKartu = 'border-amber-200 bg-amber-50';
                        $warnaKode = 'bg-amber-100 text-amber-700';
                    } else {
                        $warnaKartu = 'border-green-200 bg-green-50';
                        $warnaKode = 'bg-green-100 text-green-700';
                    }
                @endphp

                <div class="rounded-xl border {{ $warnaKartu }} p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $warnaKode }}">
                            {{ $kode }}
                        </span>

                        <span class="font-bold text-[#542D3D]">
                            {{ $detail['status'] }}
                        </span>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-slate-700">
                        {{ $detail['faktor'] }}
                    </p>
                </div>
            @empty
                <p class="font-bold text-[#542D3D]">
                    Tidak ada faktor risiko yang tercatat.
                </p>
            @endforelse
        </dd>
    </div>

    {{-- Dampak faktor --}}
    @php
        $dampakFaktor = match ($tingkatRisiko) {
            'tinggi' => 'Pada ibu: kejang (eklamsia), stroke, gangguan fungsi hati dan ginjal, perdarahan, bahkan kematian ibu. Pada bayi: pertumbuhan terhambat, lahir prematur, gawat janin, dan kematian dalam kandungan.',
            'sedang' => 'Bisa berkembang menjadi preeklamsia. Meningkatkan risiko gangguan aliran darah ke plasenta, janin tumbuh kurang optimal, dan persalinan lebih awal.',
            'rendah' => 'Kehamilan berjalan normal. Tetap lanjutkan pemeriksaan rutin supaya perubahan kondisi cepat terdeteksi.',
            default => 'Belum ada data dampak karena status risiko belum diklasifikasikan.',
        };
    @endphp
    <div class="grid grid-cols-1 gap-2 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
        <dt class="font-semibold text-slate-600">
            Dampak 
        </dt>
        <dd class="text-slate-700 leading-relaxed">
            {{ $dampakFaktor }}
        </dd>
    </div>

    {{-- Aturan --}}
    <div class="grid grid-cols-1 gap-2 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
        <dt class="font-semibold text-slate-600">
            Aturan
        </dt>

        <dd class="space-y-3">
            <div>
                <p class="mt-1 text-slate-700">{{ $aturan }}</p>
            </div>
        </dd>
    </div>

</dl>

    </div>

</div>
@endsection
