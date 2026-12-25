@extends('layouts.app')

@section('title', 'Detail Status Kehamilan')

@section('content')
@php
    $tingkatRisiko = strtolower($pemeriksaan->tingkat_risiko ?? '');

    $tinggi = $tingkatRisiko === 'tinggi';
    $sedang = $tingkatRisiko === 'sedang';

    $labelRisiko = $tinggi
        ? 'Tinggi'
        : ($sedang ? 'Sedang' : ($tingkatRisiko === 'rendah' ? 'Rendah' : 'Belum diperiksa'));

    $warnaRisiko = $tinggi
        ? 'bg-red-100 text-red-700'
        : ($sedang
            ? 'bg-amber-100 text-amber-700'
            : ($tingkatRisiko === 'rendah' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600'));

            $faktorRisiko = collect(explode(';', $pemeriksaan->faktor_risiko ?? ''))
    ->map(fn ($faktor) => trim($faktor))
    ->filter()
    ->values();

$usiaMinggu = (int) ($pemeriksaan->usia_kehamilan ?? 0);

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

if (!$pemeriksaan) {
    $labelRisiko = 'Belum diperiksa';
    $warnaRisiko = 'bg-slate-100 text-slate-600';
    $alasanRisiko = '-';
    $penyebabRisiko = 'Belum tersedia.';
    $dampakFaktor = 'Belum ada data karena ibu belum diperiksa.';
    $saran = 'Lakukan pemeriksaan kehamilan untuk mengetahui status risiko ibu.';
    $jumlahFaktor = 0;
    $pesanHpl = null;
}

  $daftarDetailRisiko = [
    'T1' => [
        'alasan' => 'Tekanan darah ≥ 160/110 mmHg pada usia kehamilan ≥ 20 minggu.',
        'penyebab' => 'Preeklamsia berat, hipertensi kronis yang memburuk, atau hipertensi gestasional yang semakin berat. Faktor pendukung antara lain kehamilan pertama, kehamilan kembar, obesitas, riwayat hipertensi, serta usia ibu di bawah 20 atau di atas 35 tahun.',
        'dampak' => 'Ibu: kejang (eklamsia), stroke, gangguan hati dan ginjal, HELLP, dan solusio plasenta. Janin: pertumbuhan terhambat, lahir prematur, dan gawat janin.',
        'saran' => 'Segera rujuk ke fasilitas kesehatan. Ukur ulang tekanan darah setelah istirahat singkat tanpa menunda rujukan. Posisikan ibu berbaring miring ke kiri, jangan ditinggal sendiri, dan dampingi selama rujukan.',
    ],
    'T2' => [
        'alasan' => 'Sakit kepala hebat, pandangan kabur, atau nyeri ulu hati pada usia kehamilan ≥ 20 minggu.',
        'penyebab' => 'Dapat menjadi tanda preeklamsia berat atau ancaman eklamsia. Nyeri ulu hati juga dapat menunjukkan gangguan hati (HELLP), meskipun penyebab lain tetap mungkin.',
        'dampak' => 'Kejang, gangguan penglihatan, kerusakan hati, perdarahan, dan gawat janin.',
        'saran' => 'Segera rujuk dan jangan menunggu pemeriksaan ulang. Ukur tekanan darah dan periksa protein urin sambil menyiapkan rujukan. Dampingi ibu dan catat gejalanya.',
    ],
    'T3' => [
        'alasan' => 'Tekanan darah ≥ 140/90 mmHg disertai protein urin ≥ +1 pada usia kehamilan ≥ 20 minggu.',
        'penyebab' => 'Gangguan pembentukan plasenta dan pembuluh darah. Faktor pendukung meliputi kehamilan pertama, riwayat preeklamsia, hipertensi kronis, diabetes, penyakit ginjal, kehamilan kembar, dan obesitas.',
        'dampak' => 'Dapat berkembang menjadi preeklamsia berat atau eklamsia. Janin berisiko mengalami pertumbuhan terhambat dan lahir prematur.',
        'saran' => 'Konsultasikan ke dokter atau rujuk sesuai SOP. Pantau tekanan darah dan protein urin lebih sering. Edukasi tanda bahaya dan rencanakan persalinan di fasilitas yang memadai.',
    ],
    'T4' => [
        'alasan' => 'Tekanan darah ≥ 140/90 mmHg pada usia kehamilan di bawah 20 minggu.',
        'penyebab' => 'Kemungkinan hipertensi kronis yang sudah ada sebelum hamil, penyakit ginjal, obesitas, atau usia ibu lebih tua. Pengukuran yang kurang tepat juga perlu dipertimbangkan.',
        'dampak' => 'Risiko preeklamsia tambahan, pertumbuhan janin terhambat, lahir prematur, dan solusio plasenta.',
        'saran' => 'Ukur ulang setelah istirahat 5–10 menit menggunakan manset yang sesuai. Jika tetap tinggi, konsultasikan ke dokter. Pantau tekanan darah setiap kunjungan.',
    ],
    'T5' => [
        'alasan' => 'Usia kehamilan ≥ 42 minggu dan ibu belum melahirkan.',
        'penyebab' => 'HPL tidak akurat, kehamilan pertama, riwayat kehamilan lewat waktu, dan obesitas. Penyebabnya juga dapat tidak diketahui.',
        'dampak' => 'Plasenta dapat mengalami penurunan fungsi, air ketuban berkurang, bayi besar, gawat janin, peningkatan risiko lahir mati, serta persalinan sulit atau operasi.',
        'saran' => 'Rujuk ke fasilitas dengan dokter kandungan untuk evaluasi dan pertimbangan persalinan. Periksa gerak dan denyut jantung janin. Pastikan HPL, idealnya dibandingkan dengan USG awal.',
    ],


    'L1' => [
        'alasan' => 'Lingkar lengan atas (LILA) kurang dari 23,5 cm.',
        'penyebab' => 'Dapat menunjukkan kekurangan energi kronis pada ibu hamil. Kondisi ini dapat berkaitan dengan asupan energi dan protein yang kurang, pola makan tidak seimbang, atau kebutuhan gizi yang meningkat selama kehamilan.',
        'dampak' => 'Ibu berisiko mengalami kekurangan gizi dan anemia. Janin berisiko mengalami pertumbuhan terhambat dan berat badan lahir rendah.',
        'saran' => 'Konsultasikan kondisi gizi kepada bidan atau tenaga kesehatan. Perbaiki pola makan dengan gizi seimbang, konsumsi makanan sumber energi dan protein, serta lakukan pemantauan berat badan dan LILA secara berkala.',
    ],

    'H1' => [
        'alasan' => 'Kadar hemoglobin (Hb) kurang dari 11 g/dL.',
        'penyebab' => 'Dapat berkaitan dengan kekurangan zat besi, asupan gizi yang kurang, kekurangan folat atau vitamin B12, maupun kondisi kesehatan tertentu.',
        'dampak' => 'Ibu dapat mengalami anemia, mudah lelah, dan lemas. Jika tidak ditangani, anemia dapat meningkatkan risiko komplikasi kehamilan dan berat badan lahir rendah.',
        'saran' => 'Konsultasikan hasil Hb kepada tenaga kesehatan. Ikuti anjuran konsumsi tablet tambah darah, perbaiki asupan makanan kaya zat besi, dan lakukan pemeriksaan Hb ulang sesuai jadwal.',
    ],

    'S1' => [
        'alasan' => 'Tekanan darah ≥ 140/90 mmHg pada usia kehamilan ≥ 20 minggu dengan protein urin negatif.',
        'penyebab' => 'Hipertensi gestasional yang dapat dipengaruhi kehamilan pertama, kehamilan kembar, obesitas, dan riwayat keluarga.',
        'dampak' => 'Sebagian kasus dapat berkembang menjadi preeklamsia dan tekanan darah dapat terus meningkat.',
        'saran' => 'Ukur ulang tekanan darah dan ulangi pemeriksaan protein urin pada kunjungan berikutnya. Jadwalkan kunjungan lebih sering dan edukasi tanda bahaya.',
    ],
    'S2' => [
        'alasan' => 'Protein urin ≥ +1 pada usia kehamilan ≥ 20 minggu meskipun tekanan darah belum tinggi.',
        'penyebab' => 'Kemungkinan tanda awal preeklamsia, infeksi saluran kemih, penyakit ginjal, sampel urin terkontaminasi, atau dehidrasi.',
        'dampak' => 'Jika merupakan preeklamsia awal, tekanan darah dapat meningkat dalam beberapa hari hingga minggu. ISK yang tidak diobati dapat berkembang menjadi infeksi ginjal dan meningkatkan risiko persalinan prematur.',
        'saran' => 'Ulangi tes urin menggunakan urin porsi tengah dan ukur ulang tekanan darah. Tanyakan gejala ISK dan tanda bahaya. Jadwalkan kontrol dalam waktu dekat serta rujuk jika hasil menetap atau tekanan darah naik.',
    ],
    'S3' => [
        'alasan' => 'Gejala berat pada usia kehamilan di bawah 20 minggu dengan tekanan darah normal.',
        'penyebab' => 'Dapat disebabkan mual muntah kehamilan, asam lambung, migrain, kurang tidur, dehidrasi, atau anemia. Hipertensi yang belum terdeteksi juga perlu dipertimbangkan.',
        'dampak' => 'Dapat mengganggu asupan makanan dan menyebabkan dehidrasi. Gejala juga mungkin menjadi tanda penyakit lain.',
        'saran' => 'Ukur ulang tekanan darah dan evaluasi keluhan. Pertimbangkan pemeriksaan hemoglobin bila diperlukan. Anjurkan makan sedikit tetapi sering, cukup minum, dan istirahat. Kontrol bila keluhan menetap atau memburuk.',
    ],
    'S4' => [
        'alasan' => 'Usia kehamilan 41 sampai kurang dari 42 minggu dan ibu belum melahirkan.',
        'penyebab' => 'HPL kurang akurat, kehamilan pertama, riwayat melahirkan lewat waktu, dan obesitas. Penyebabnya sering tidak diketahui.',
        'dampak' => 'Risiko meningkat secara bertahap apabila kehamilan berlanjut hingga postterm, antara lain penurunan fungsi plasenta, air ketuban berkurang, bayi besar, dan gawat janin.',
        'saran' => 'Lakukan pemantauan lebih sering terhadap kondisi ibu dan gerak janin. Periksa denyut jantung janin dan pastikan ketepatan HPL, termasuk membandingkan dengan USG awal bila tersedia. Konsultasikan rencana persalinan dengan dokter kandungan dan siapkan rujukan lebih awal.',
    ],
    'N1' => [
        'alasan' => 'Tidak ada kriteria risiko T1 sampai S4 yang terpenuhi.',
        'penyebab' => 'Tidak ditemukan penyebab khusus berdasarkan data pemeriksaan ini.',
        'dampak' => 'Risiko rendah berdasarkan data pemeriksaan saat ini.',
        'saran' => 'Lanjutkan kunjungan ANC rutin. Edukasi tanda bahaya kehamilan, gizi seimbang, dan istirahat cukup.',
    ],
    'N2' => [
        'alasan' => 'Protein urin ≥ +1 pada usia kehamilan di bawah 20 minggu, tekanan darah normal, dan tanpa gejala berat.',
        'penyebab' => 'Infeksi saluran kemih, sampel urin terkontaminasi, dehidrasi, atau penyakit ginjal yang sudah ada.',
        'dampak' => 'ISK yang tidak diobati dapat berkembang menjadi infeksi ginjal dan meningkatkan risiko persalinan prematur.',
        'saran' => 'Ulangi tes urin dengan urin porsi tengah. Tanyakan gejala ISK seperti nyeri atau sering buang air kecil. Konsultasikan atau rujuk bila hasil menetap dan periksa kembali pada kunjungan berikutnya.',
    ],
];

// Mengambil kode faktor yang ditemukan pada pemeriksaan.
$kodeFaktorDitemukan = $faktorRisiko
    ->filter(fn ($kode) => isset($daftarDetailRisiko[$kode]))
    ->values();

// Menggabungkan keterangan setiap faktor risiko.
$gabungkanDetail = function (string $kolom) use (
    $kodeFaktorDitemukan,
    $daftarDetailRisiko
) {
    return $kodeFaktorDitemukan
        ->map(fn ($kode) => $daftarDetailRisiko[$kode][$kolom])
        ->unique()
        ->implode(' ');
};

$alasanRisiko = $gabungkanDetail('alasan');
$penyebabRisiko = $gabungkanDetail('penyebab');
$dampakFaktor = $gabungkanDetail('dampak');
$saran = $gabungkanDetail('saran');

// Pesan informasi HPL pada usia 40 minggu.
$pesanHpl = $usiaMinggu === 40
    ? 'Sudah mencapai HPL, siapkan rencana persalinan.'
    : null;

if ($pemeriksaan && $kodeFaktorDitemukan->isEmpty()) {
    $alasanRisiko = 'Belum ada informasi alasan risiko.';
    $penyebabRisiko = 'Belum ada informasi penyebab risiko.';
    $dampakFaktor = 'Belum ada informasi dampak risiko.';
    $saran = 'Lakukan pemeriksaan lebih lanjut kepada tenaga kesehatan.';
}

$jumlahFaktor = $pemeriksaan
    ? $kodeFaktorDitemukan->reject(fn ($kode) => $kode === 'N1')->count()
    : 0;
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
           class="sk-btn sk-btn-secondary sk-btn-kecil">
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
                    @if ($pemeriksaan)
                        Skor {{ $pemeriksaan->skor_risiko ?? 0 }} • {{ $jumlahFaktor }} faktor
                    @else
                        Belum ada pemeriksaan
                    @endif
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
                    {{ $pemeriksaan ? $formatTanggal($pemeriksaan->tgl_pemeriksaan) : '-' }}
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
            @if ($pesanHpl)
    <div class="mx-5 mb-3 rounded-xl border border-[#E99AB7] bg-[#FCE7F0] px-4 py-3 text-sm text-[#542D3D] sm:mx-6">
        <span class="font-bold">Informasi HPL:</span>
        {{ $pesanHpl }}
    </div>
@endif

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