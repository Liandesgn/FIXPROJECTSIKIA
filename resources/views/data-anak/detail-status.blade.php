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

    $z = $pemeriksaan?->z_score_tbu;
    $zFloat = $z !== null ? (float) $z : null;

    // Sama dengan BE: bandingkan dengan pemeriksaan sebelumnya.
    $sebelumnya = $pemeriksaan?->tgl_pemeriksaan
        ? \App\Models\PemeriksaanPosyandu::query()
            ->where('anak_id', $anak->id)
            ->whereDate('tgl_pemeriksaan', '<', \Carbon\Carbon::parse($pemeriksaan->tgl_pemeriksaan)->toDateString())
            ->orderByDesc('tgl_pemeriksaan')
            ->orderByDesc('id')
            ->first()
        : null;

    $waspada = $pemeriksaan?->status_stunting === 'normal' && (
        $pemeriksaan->tingkat_risiko === 'sedang'
        || ($sebelumnya && $pemeriksaan->tinggi_badan !== null
            && (float) $pemeriksaan->tinggi_badan <= (float) $sebelumnya->tinggi_badan)
    );

    $labelStunting = match (true) {
        $pemeriksaan?->status_stunting === null => 'Belum diperiksa',
        $waspada => 'Normal (Waspada)',
        $pemeriksaan->status_stunting === 'normal' => 'Normal',
        $pemeriksaan->status_stunting === 'pendek' => 'Pendek (Stunting)',
        $pemeriksaan->status_stunting === 'sangat_pendek' => 'Sangat Pendek (Stunting Berat)',
        default => 'Belum diperiksa',
    };

    $labelRisiko = match (true) {
        $waspada => 'Risiko Sedang',
        $pemeriksaan?->tingkat_risiko === 'rendah' => 'Risiko Rendah',
        $pemeriksaan?->tingkat_risiko === 'sedang' => 'Risiko Sedang',
        $pemeriksaan?->tingkat_risiko === 'tinggi' => 'Risiko Tinggi',
        default => 'Belum diketahui',
    };

    $warnaStunting = match (true) {
        $pemeriksaan?->status_stunting === null => 'bg-slate-100 text-slate-600',
        $waspada => 'bg-yellow-100 text-yellow-700',
        $pemeriksaan->status_stunting === 'normal' => 'bg-green-100 text-green-700',
        $pemeriksaan->status_stunting === 'pendek' => 'bg-orange-100 text-orange-700',
        $pemeriksaan->status_stunting === 'sangat_pendek' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $warnaRisiko = match (true) {
        $waspada => 'bg-yellow-100 text-yellow-700',
        $pemeriksaan?->tingkat_risiko === 'rendah' => 'bg-green-100 text-green-700',
        $pemeriksaan?->tingkat_risiko === 'sedang' => 'bg-yellow-100 text-yellow-700',
        $pemeriksaan?->tingkat_risiko === 'tinggi' => 'bg-red-100 text-red-700',
        default => 'bg-slate-100 text-slate-600',
    };

    $statusTersedia = $pemeriksaan
        && $pemeriksaan->z_score_tbu !== null
        && $pemeriksaan->status_stunting !== null;

    // Faktor stunting dihitung berdasarkan Z-score TB/U.
    $z = $pemeriksaan?->z_score_tbu;
    $zFloat = $z !== null ? (float) $z : null;
    $zTeks = $zFloat !== null ? $formatAngka($zFloat, 2) : '-';

    // Risiko sedang karena tinggi badan tidak bertambah, walau Z-score >= -1.
    $tbTetap = $waspada && $zFloat !== null && $zFloat >= -1;

    $kriteriaStunting = match (true) {
        $zFloat === null => 'Belum ada Z-score TB/U.',
        $tbTetap => "Normal (waspada): tinggi badan tidak bertambah (Z-score: {$zTeks}).",
        $waspada => "Normal (waspada): -2 <= Z-score TB/U < -1 (Z-score: {$zTeks}).",
        $zFloat >= -1 => "Normal: Z-score TB/U >= -1 (Z-score: {$zTeks}).",
        $zFloat >= -3 && $zFloat < -2 => "Pendek (stunting): -3 <= Z-score TB/U < -2 (Z-score: {$zTeks}).",
        $zFloat < -3 => "Sangat pendek (stunting berat): Z-score TB/U < -3 (Z-score: {$zTeks}).",
        default => "Z-score TB/U: {$zTeks}.",
    };

    $dampakFaktor = match (true) {
        $zFloat === null => 'Belum ada data karena status stunting belum diperiksa.',
        $tbTetap => 'Belum stunting. Namun jika tinggi badan terus tidak bertambah, anak bisa turun menjadi stunting.',
        $waspada => 'Belum stunting, tetapi mendekati batas. Jika penyebabnya (asupan gizi, sering sakit, pola asuh) tidak diperbaiki, anak bisa turun menjadi stunting.',
        $zFloat >= -1 => 'Pertumbuhan sesuai standar. Lanjutkan penimbangan dan pengukuran rutin tiap bulan.',
        $zFloat >= -3 && $zFloat < -2 => 'Jangka pendek: mudah sakit, perkembangan motorik dan bicara lambat. Jangka panjang: kemampuan belajar dan kecerdasan berkurang, tinggi badan dewasa kurang, serta risiko penyakit tidak menular (diabetes, hipertensi) dan produktivitas lebih rendah.',
        $zFloat < -3 => 'Dampaknya sama dengan stunting tetapi lebih berat dan lebih sulit dipulihkan, terutama kalau sudah melewati 2 tahun pertama. Perlu intervensi gizi dan pemeriksaan lanjutan (misalnya ke Puskesmas atau dokter anak) untuk mencari penyebab.',
        default => 'Belum ada data.',
    };

    $faktorStunting = match (true) {
        $zFloat === null => 'Belum tersedia.',
        $tbTetap => 'Normal (waspada). Risiko sedang. Tinggi badan tidak bertambah dibanding pemeriksaan sebelumnya. Kemungkinan penyebab: asupan gizi kurang, sering sakit, atau kesalahan pengukuran.',
        $waspada => "Normal (waspada). Risiko sedang. Faktor penyebab: MP-ASI kurang beragam atau porsi kurang; infeksi ringan berulang (diare, ISPA); pola asuh makan tidak responsif; kunjungan Posyandu tidak rutin; keterbatasan ekonomi; kesalahan pengukuran atau tanda awal gagal tumbuh.",
        $zFloat >= -1 => "Normal. Risiko rendah. Faktor pelindung: ASI eksklusif, MP-ASI bergizi, protein hewani cukup, imunisasi lengkap, sanitasi baik, pemantauan rutin.",
        $zFloat >= -3 && $zFloat < -2 => "Pendek/stunting. Risiko tinggi. Faktor penyebab: kurang gizi kronis (energi, protein, zat besi, zinc, kalsium, vitamin A); ibu anemia/KEK saat hamil; BBLR/prematur; tidak ASI eksklusif; infeksi kronis/kecacingan; sanitasi dan air tidak layak; kemiskinan/rawan pangan; imunisasi tidak lengkap; pengetahuan gizi orang tua rendah.",
        $zFloat < -3 => "Sangat pendek/stunting berat. Risiko tinggi. Faktor penyebab: seluruh faktor stunting ditambah kurang gizi sangat berat sejak 1.000 HPK; penyakit penyerta/kelainan medis; gizi buruk bersamaan; intervensi terlambat/gagal; kemiskinan ekstrem; pengasuhan terbatas.",
        default => 'Belum tersedia.',
    };

    $alasanStunting = match (true) {
        $zFloat === null => '-',
        $tbTetap => 'Tinggi badan tidak bertambah',
        $waspada => 'Pertumbuhan perlu dipantau',
        $zFloat >= -1 => '-',
        $zFloat >= -3 && $zFloat < -2 => 'Tinggi badan di bawah standar',
        $zFloat < -3 => 'Tinggi badan jauh di bawah standar',
        default => '-',
    };

    $saran = match (true) {
        $zFloat === null => 'Belum ada saran karena data pemeriksaan status stunting belum tersedia.',
        $tbTetap => 'Ukur ulang tinggi badan untuk memastikan; tambah porsi dan variasi makanan, terutama protein hewani; segera berobat bila sakit; jangan lewatkan jadwal Posyandu berikutnya.',
        $waspada => 'Tambah variasi dan porsi makanan, terutama protein hewani; beri makan dengan sabar dan responsif (3x makan utama + 2x selingan); segera berobat bila sakit dan tetap lanjutkan pemberian makan saat sakit; jangan lewatkan jadwal Posyandu berikutnya.',
        $zFloat >= -1 => 'Bawa anak ke Posyandu tiap bulan untuk ditimbang/diukur; beri makanan bergizi seimbang dengan protein hewani setiap hari (telur, ikan, ayam, daging, hati); lengkapi imunisasi; biasakan cuci tangan pakai sabun dan air bersih; ajak anak bermain dan berinteraksi.',
        $zFloat >= -3 && $zFloat < -2 => 'Patuhi anjuran bidan, termasuk makanan tambahan/suplemen bila diberikan; beri makanan padat gizi dengan protein hewani di setiap waktu makan; tuntaskan pengobatan bila sakit; perbaiki sanitasi (air minum matang, jamban sehat); ibu hamil dalam keluarga rutin periksa dan minum TTD.',
        $zFloat < -3 => 'Segera bawa anak ke Puskesmas/dokter sesuai rujukan, jangan ditunda; ikuti seluruh anjuran pengobatan dan gizi dari dokter; jangan memberi suplemen/obat tanpa arahan tenaga kesehatan; tetap berikan makanan bergizi dan kontrol rutin.',
        default => 'Lakukan pemantauan pertumbuhan secara rutin.',
    };

    $baris = [
        'Pemeriksaan terakhir' => $formatTanggal($tanggal),
        'BB / TB' => $formatAngka($berat) . ' kg / ' . $formatAngka($tinggi) . ' cm',
        'Vaksin' => $imunisasi,
        'Vitamin' => $vitamin,
        'Alasan' => $alasanStunting,
        'Penyebab' => $faktorStunting,
        'Dampak' => $dampakFaktor,
        'Saran' => $saran,
    ];

    $kembaliDiAtas = true;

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
            <a href="{{ $urlKembali }}" class="sk-btn sk-btn-secondary sk-btn-kecil">
                Kembali
            </a>
        @endif
    </div>

    {{-- Kartu Detail Status Anak --}}
    <section class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">

        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-4 sm:px-6">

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

            </div>

        <div class="px-5 py-2 sm:px-6">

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

                    <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-medium text-slate-700">Alasan</dt>
                        <dd class="text-sm font-medium text-[#542D3D]">{{ $alasanStunting }}</dd>
                    </div>

                    <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-medium text-slate-700">Faktor</dt>
                        <dd class="text-sm font-medium text-[#542D3D]">{{ $faktorStunting }}</dd>
                    </div>

                    <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-medium text-slate-700">Dampak</dt>
                        <dd class="text-sm font-medium text-[#542D3D]">{{ $dampakFaktor }}</dd>
                    </div>

                    <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-[210px_1fr] sm:gap-4">
                        <dt class="text-sm font-medium text-slate-700">Saran</dt>
                        <dd class="text-sm font-medium text-[#542D3D]">{{ $saran }}</dd>
                    </div>
                </dl>
            @endif

        </div>
    </section>

</div>
@endsection