@extends('layouts.app')

@section('title', 'Dashboard Ibu')

@section('content')
@php
    $user = $user ?? auth()->user();

    $profil = $user?->ibu;
    $wk = $profil?->wilayahKerja;

    // Alamat untuk subjudul: "Desa X, Kec. Y" (satu awalan saja)
    $bersih = fn ($n) => preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim((string) $n));

    $desa = $wk?->kelurahanDesa;

    $namaDesa = $desa?->nama_kelurahan_desa
        ? (strtolower((string) $desa->jenis) === 'kelurahan' ? 'Kelurahan ' : 'Desa ') . $bersih($desa->nama_kelurahan_desa)
        : (is_string($wk?->getAttribute('kelurahan')) && $wk->getAttribute('kelurahan') !== ''
            ? 'Desa ' . $bersih($wk->getAttribute('kelurahan'))
            : null);

  
$kecRelasi = null;

if ($wk && method_exists($wk, 'kecamatan')) {
    $kecRelasi = $wk->relationLoaded('kecamatan')
        ? $wk->getRelation('kecamatan')
        : $wk->kecamatan()->first();
}

$kolomKec = $wk?->getAttribute('kecamatan');

$namaKec = $kecRelasi?->nama_kecamatan
    ?? (is_string($kolomKec) && $kolomKec !== '' ? $kolomKec : null);


    $alamatLabel = collect([$namaDesa, $namaKec ?  $namaKec : null])
        ->filter()
        ->implode(', ');

    $alamatLabel = $alamatLabel !== '' ? $alamatLabel : ($wk?->nama_wilayah ?: null);

    $hamil = $profil?->sedangHamil() ?? false;

    $anakList   = $anakList ?? $profil?->anak ?? collect();
    $jadwalList = collect($jadwalTerdekat ?? [])->take(3);
   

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
        [
            'label' => 'Usia kehamilan',
            'value' => $usiaKehamilan,
            'icon' => 'M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11Z',
        ],
        [
            'label' => 'Perkiraan lahir (HPL)',
            'value' => $hplTeks,
            'icon' => 'M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z',
        ],
        [
            'label' => 'Tingkat risiko',
            'value' => $tingkatRisiko,
            'icon' => 'M12 9v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z',
        ],
        [
            'label' => 'Anak',
            'value' => $anakList->count(),
            'icon' => 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6',
        ],
    ];

    $thClass = 'whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wide text-slate-500';
    // Warna grafik.
$warnaRisiko = ['#E99AB7', '#C9517E', '#542D3D'];

$warnaStunting = [
    '#E99AB7',
    '#F0B56B',
    '#C9517E',
    '#542D3D',
];

// Membuat bagian lingkaran berdasarkan persentase.
$buatPie = function ($data, $warna) {
    $total = array_sum(array_column($data, 'jumlah'));

    if ($total === 0) {
        return '#D9D9D9';
    }

    $bagian = [];
    $awal = 0;

    foreach ($data as $index => $item) {
        if ($item['persentase'] <= 0) {
            continue;
        }

        $akhir = $awal + $item['persentase'];

        $bagian[] = $warna[$index] . " {$awal}% {$akhir}%";

        $awal = $akhir;
    }

    return 'conic-gradient(' . implode(', ', $bagian) . ')';
};

$pieRisikoIbu = $buatPie($grafikRisikoIbu, $warnaRisiko);
$pieStunting = $buatPie($grafikStunting, $warnaStunting);

    $tdClass = 'px-4 py-3 text-sm text-slate-800';

    // Gaya bersama (hover wajar dan sama di semua dashboard)
    $kartu = 'group flex items-center gap-3 rounded-2xl border border-[#F1D5E0] bg-white p-3.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';
    $ikon  = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FCE7F0] text-[#C9517E] transition-colors duration-200 group-hover:bg-[#C9517E] group-hover:text-white motion-reduce:transition-none';
    $panel = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transition-none';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Dashboard Ibu</h1>
        <p class="mt-1 text-sm font-medium text-slate-500">
            {{ $alamatLabel ?: 'Wilayah belum ditetapkan' }}
        </p>
    </div>

    {{-- Banner sapaan --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C9517E] to-[#E99AB7] p-4 text-white shadow-md shadow-[#C9517E]/20 sm:p-5">
        <div class="pointer-events-none absolute -right-8 -top-12 h-32 w-32 rounded-full border border-white/25"></div>
        <div class="pointer-events-none absolute -bottom-14 right-20 h-28 w-28 rounded-full bg-white/10"></div>

        <div class="relative max-w-2xl">
            <h2 class="text-lg font-bold leading-tight sm:text-xl">
                <span data-greeting>Selamat datang</span>, {{ $user?->name ?? 'Ibu' }}!
            </h2>

            <p class="mt-1.5 text-xs leading-5 text-white/95 sm:text-sm">
                Selamat datang di SI-KIA. Pantau kesehatan ibu dan anak
                serta dapatkan informasi layanan Posyandu di wilayah Anda.
            </p>
        </div>
    </section>

    {{-- Kartu ringkasan (gaya sama dengan dashboard Bidan) --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as $card)
            <div class="{{ $kartu }}">
                <div class="{{ $ikon }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold leading-snug text-[#542D3D]">{{ $card['label'] }}</p>
                    <p class="mt-0.5 text-xl font-bold leading-none text-[#C9517E]">{{ $card['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Jadwal Terdekat dan Notifikasi Terbaru --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Jadwal Terdekat --}}
        <section>
            <h2 class="mb-3 text-lg font-bold text-[#542D3D]">Jadwal Terdekat</h2>

            <div class="{{ $panel }}">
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
                                    <tr class="transition-colors hover:bg-[#FCE7F0]/40">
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
                    <p class="px-4 py-8 text-center text-sm text-slate-500">
                    {{ $hamil ? 'Belum ada jadwal Pemeriksaan Ibu Hamil mendatang.' : 'Belum ada jadwal Posyandu mendatang.' }}
                </p>
                @endif
            </div>
        </section>


{{-- Grafik Status Kesehatan --}}
<section>
    <h2 class="mb-3 text-lg font-bold text-[#542D3D]">
        Grafik Status Kesehatan
    </h2>

    <div class="{{ $panel }} space-y-6 p-4">

        {{-- Grafik Risiko Kehamilan --}}
        <div>
            <h3 class="mb-4 text-sm font-bold text-[#542D3D]">
                Status Risiko Kehamilan
            </h3>

            <div class="flex flex-col items-center gap-4">
                <div
                    class="h-48 w-48 rounded-full"
                    style="background: {{ $pieRisikoIbu }};"
                ></div>

                <div class="w-full space-y-2">
                    @foreach ($grafikRisikoIbu as $index => $item)
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2">
                                <span
                                    class="h-3 w-3 rounded-full"
                                    style="background-color: {{ $warnaRisiko[$index] }};"
                                ></span>

                                <span class="text-slate-600">
                                    {{ $item['label'] }}
                                </span>
                            </div>

                            <span class="font-bold text-[#542D3D]">
                                {{ $item['jumlah'] }}
                                ({{ $item['persentase'] }}%)
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="border-t border-[#F1D5E0]"></div>

        {{-- Grafik Status Stunting Anak --}}
        <div>
            <h3 class="mb-4 text-sm font-bold text-[#542D3D]">
                Status Stunting Anak
            </h3>

            <div class="flex flex-col items-center gap-4">
                <div
                    class="h-48 w-48 rounded-full"
                    style="background: {{ $pieStunting }};"
                ></div>

                <div class="w-full space-y-2">
                    @foreach ($grafikStunting as $index => $item)
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2">
                                <span
                                    class="h-3 w-3 shrink-0 rounded-full"
                                    style="background-color: {{ $warnaStunting[$index] }};"
                                ></span>

                                <span class="text-slate-600">
                                    {{ $item['label'] }}
                                </span>
                            </div>

                            <span class="shrink-0 font-bold text-[#542D3D]">
                                {{ $item['jumlah'] }}
                                ({{ $item['persentase'] }}%)
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</section>


    </div>

</div>
@endsection