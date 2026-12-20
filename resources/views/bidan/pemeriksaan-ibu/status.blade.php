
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

    $alasanRisiko = match ($tingkatRisiko) {
        'tinggi' => 'Indikasi preeklamsia',
        'sedang' => 'Tekanan darah meningkat',
        'rendah' => '-',
        default => '-',
    };

    $faktorRisiko = collect(explode(';', $pemeriksaan->faktor_risiko ?? ''))
        ->map(fn ($faktor) => trim($faktor))
        ->filter()
        ->values();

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

    $kodeFaktorDitemukan = $faktorRisiko
        ->filter(fn ($kode) => isset($daftarKeteranganFaktor[$kode]))
        ->values();

    $jumlahFaktor = $kodeFaktorDitemukan
        ->filter(fn ($kode) => str_starts_with($kode, 'T') || str_starts_with($kode, 'S'))
        ->count();

    $formatTanggal = fn ($tanggal) => $tanggal
        ? \Carbon\Carbon::parse($tanggal)->format('d/m/Y')
        : '-';

    $namaIbu = $ibu->user?->name ?? 'Ibu';

    $base = $base ?? 'bidan';
    $dariDataIbu = request('dari') === 'data-ibu';

    if ($base === 'admin') {
        $remahRoti = 'Data Master / Data Ibu / Detail / Detail Status';
        $urlKembali = route('admin.data-ibu.show', $ibu->id);
    } elseif ($base === 'ibu') {
        $remahRoti = 'Data Ibu / Detail / Detail Status';
        $urlKembali = route('ibu.data-ibu.show', $ibu->id);
    } elseif ($base === 'kader') {
        $remahRoti = 'Data Ibu / Detail / Detail Status';
        $urlKembali = route('kader.data-ibu.show', $ibu->id);
    } else {
        $remahRoti = $dariDataIbu
            ? 'Data Ibu / Detail / Detail Status'
            : 'Pemeriksaan / Detail / Detail Status';

        $urlKembali = $dariDataIbu
            ? route('bidan.data-ibu.show', $ibu->id)
            : route('bidan.pemeriksaan-ibu.show', $ibu->id);
    }

    $usiaKehamilanTeks = $ibu->usia_kehamilan_sekarang !== null
        ? $ibu->usia_kehamilan_sekarang . ' minggu'
        : '-';

    $hplTeks = $formatTanggal($ibu->hpl);

    if ($tinggi) {
        $aturan = 'Terdapat faktor risiko tinggi yang memerlukan perhatian segera.';
    } elseif ($sedang) {
        $aturan = 'Terdapat faktor risiko sedang yang memerlukan pemantauan.';
    } elseif ($tingkatRisiko === 'rendah') {
        $aturan = 'Tidak ditemukan faktor risiko tinggi atau sedang.';
    } else {
        $aturan = 'Belum ada aturan klasifikasi yang tersedia.';
    }

    // Penyebab berdasarkan tingkat risiko.
    $penyebabRisiko = match ($tingkatRisiko) {
        'rendah' => 'Tidak ditemukan faktor risiko atau kelainan selama pemeriksaan kehamilan.',

        'sedang' => 'Adanya peningkatan tekanan darah, riwayat hipertensi, anemia, atau faktor kesehatan lain yang memerlukan pemantauan lebih lanjut.',

        'tinggi' => 'Adanya indikasi preeklamsia, tekanan darah tinggi disertai tanda gangguan organ, perdarahan, atau komplikasi kehamilan lainnya.',

        default => 'Belum ada informasi penyebab karena status risiko belum diklasifikasikan.',
    };

    // Saran berdasarkan tingkat risiko.
    $saran = match ($tingkatRisiko) {
        'rendah' => 'Pertahankan pola hidup sehat, konsumsi makanan bergizi seimbang, minum tablet tambah darah sesuai anjuran, dan lakukan pemeriksaan kehamilan secara rutin.',

        'sedang' => 'Lakukan pemantauan tekanan darah secara berkala, perhatikan pola makan dan istirahat, konsumsi obat atau suplemen sesuai anjuran tenaga kesehatan, serta lakukan pemeriksaan kehamilan sesuai jadwal atau lebih sering jika dianjurkan bidan.',

        'tinggi' => 'Segera lakukan pemeriksaan lanjutan ke dokter atau rumah sakit sesuai arahan bidan. Jangan menunda pemeriksaan, pantau kondisi ibu dan janin, serta ikuti penanganan medis yang diberikan untuk mencegah komplikasi lebih lanjut.',

        default => 'Lakukan pemeriksaan lebih lanjut kepada Bidan untuk mengetahui kondisi kehamilan.',
    };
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

            {{-- Hari Perkiraan Lahir --}}
            <div class="grid grid-cols-1 gap-1 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
                <dt class="font-semibold text-slate-600">
                    Hari Perkiraan Lahir (HPL)
                </dt>
                <dd class="font-bold text-[#542D3D]">
                    {{ $hplTeks }}
                </dd>
            </div>

            {{-- Alasan perhatian --}}
            <div class="grid grid-cols-1 gap-2 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
                <dt class="font-semibold text-slate-600">
                    Alasan
                </dt>
                <dd class="text-slate-700 leading-relaxed">
                    {{ $alasanRisiko }}
                </dd>
            </div>

            {{-- Penyebab --}}
            <div class="grid grid-cols-1 gap-2 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
                <dt class="font-semibold text-slate-600">
                    Penyebab
                </dt>
                <dd class="text-slate-700 leading-relaxed">
                    {{ $penyebabRisiko }}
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

            {{-- Saran --}}
            <div class="grid grid-cols-1 gap-2 py-3.5 text-sm sm:grid-cols-[11rem_1fr] sm:gap-4">
                <dt class="font-semibold text-slate-600">
                    Saran
                </dt>
                <dd class="text-slate-700 leading-relaxed">
                    {{ $saran }}
                </dd>
            </div>

        </dl>
    </div>
</div>
@endsection
