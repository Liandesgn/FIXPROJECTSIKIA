@extends('layouts.app')

@section('title', 'Tambah Jadwal')

@section('content')
@php
    $tipe = old('tipe_jadwal', request('tipe', 'posyandu'));
    $isPemeriksaan = $tipe === 'pemeriksaan';
    $tabKembali = $isPemeriksaan ? 'pemeriksaan' : 'posyandu';

    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $star = '<span class="text-[#C9517E]">*</span>';

    $kelurahans = $rws->pluck('kelurahanDesa')->filter()->unique('id')->values();
    $kaderLama = array_map('strval', old('id_kader', []));

    $dataRws = $rws->map(fn ($rw) => [
        'id' => $rw->id,
        'kelurahan_id' => $rw->kelurahan_desa_id,
        'nomor_rw' => $rw->nomor_rw,
        'jumlah_rt' => $jumlahRtPerRw[$rw->id] ?? 0,
    ])->values();

    $dataKelurahan = collect($kelurahans)
        ->sortBy('nama_kelurahan_desa', SORT_NATURAL)
        ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelurahan_desa])
        ->values();
@endphp

<div class="mx-auto w-full max-w-3xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Jadwal</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Data Master / Kelola Jadwal / Tambah</p>
    </div>

    <div class="rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        <div class="rounded-t-2xl border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">
                {{ $isPemeriksaan ? 'Tambah Jadwal Pemeriksaan Ibu Hamil' : 'Tambah Jadwal Posyandu' }}
            </h2>
            <p class="mt-0.5 text-sm text-slate-600">
                {{ $isPemeriksaan
                    ? 'Tentukan wilayah, waktu, dan bidan pemeriksa.'
                    : 'Tentukan Kelurahan/Desa, Posyandu (RW), waktu, kader, dan bidan pemeriksa.' }}
            </p>
        </div>

        <form action="{{ route('admin.jadwal.store') }}" method="POST" class="space-y-5 p-4 sm:p-6">
            @csrf
            <input type="hidden" name="tipe_jadwal" value="{{ $tipe }}">

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p class="font-semibold">Terdapat kesalahan pengisian:</p>
                    <ul class="mt-2 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 items-start gap-5 sm:grid-cols-2">

                @if ($isPemeriksaan)
                    <div>
                        <label for="id_wilayah_kerja" class="{{ $labelClass }}">Kelurahan/Desa {!! $star !!}</label>
                        <select name="id_wilayah_kerja" id="id_wilayah_kerja" data-pink required class="{{ $fieldClass }}">
                            <option value="">Pilih kelurahan/desa</option>
                            @foreach ($wilayahPemeriksaan as $wilayah)
                                <option value="{{ $wilayah->id }}" data-kelurahan="{{ $wilayah->kelurahan_desa_id }}"
                                    @selected((string) old('id_wilayah_kerja') === (string) $wilayah->id)>
                                    {{ $wilayah->kelurahanDesa?->nama_kelurahan_desa ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div class="sm:col-span-2">
                        <label for="rw_id" class="{{ $labelClass }}">Kelurahan/Desa – Posyandu (RW) {!! $star !!}</label>
                        <select name="rw_id" id="rw_id" data-pink required class="{{ $fieldClass }}">
                            <option value="">Pilih Kelurahan/Desa</option>
                        </select>
                        <p id="petunjuk_rw" class="mt-2 text-xs text-slate-500"></p>
                    </div>
                @endif

                <div>
                    <label for="jenis_kegiatan" class="{{ $labelClass }}">Jenis kegiatan {!! $star !!}</label>
                    <input type="text" name="jenis_kegiatan" id="jenis_kegiatan" value="{{ old('jenis_kegiatan') }}"
                           placeholder="Jenis kegiatan" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="tanggal" class="{{ $labelClass }}">Tanggal {!! $star !!}</label>
                    <input type="date" name="tanggal" id="tanggal" data-pink-date value="{{ old('tanggal') }}"
                           min="{{ date('Y-m-d') }}" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="waktu" class="{{ $labelClass }}">Waktu {!! $star !!}</label>
                    <input type="time" name="waktu" id="waktu" data-pink-time
                           value="{{ old('waktu', $isPemeriksaan ? '09:00' : '') }}" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="lokasi" class="{{ $labelClass }}">Lokasi {!! $star !!}</label>
                    <input type="text" name="lokasi" id="lokasi" value="{{ old('lokasi') }}"
                           placeholder="Lokasi kegiatan" required class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="id_bidan" class="{{ $labelClass }}">Bidan Pemeriksa {!! $star !!}</label>
                    <select name="id_bidan" id="id_bidan" data-pink data-pink-orang required class="{{ $fieldClass }}">
                        <option value="">Pilih bidan pemeriksa</option>
                        @foreach ($bidans as $bidan)
                            <option value="{{ $bidan->id }}"
                                data-kelurahan="{{ $bidan->kelurahan_desa_id ?? $bidan->wilayahKerja?->kelurahan_desa_id }}"
                                @selected((string) old('id_bidan') === (string) $bidan->id)>
                                {{ $bidan->user?->name ?? 'Bidan #' . $bidan->id }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($isPemeriksaan)
                    <div class="sm:col-span-2">
                        <label for="catatan" class="{{ $labelClass }}">Catatan</label>
                        <input type="text" name="catatan" id="catatan" value="{{ old('catatan') }}"
                               placeholder="Opsional" class="{{ $fieldClass }}">
                    </div>
                @else
                    <div>
                        <label for="id_kader" class="{{ $labelClass }}">Kader {!! $star !!}</label>
                        <select name="id_kader[]" id="id_kader" data-pink data-pink-orang data-maks="5"
                                multiple required class="{{ $fieldClass }}">
                            @foreach ($kaders as $kader)
                                <option value="{{ $kader->id }}"
                                    data-kelurahan="{{ $kader->kelurahan_desa_id ?? $kader->wilayahKerja?->kelurahan_desa_id }}"
                                    @selected(in_array((string) $kader->id, $kaderLama))>
                                    {{ $kader->user?->name ?? 'Kader #' . $kader->id }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Pilih maksimal 5 Kader.</p>
                    </div>
                @endif
            </div>

            <x-form-actions :cancel="route('admin.jadwal.index', ['tab' => $tabKembali])" />
        </form>
    </div>
</div>

@unless ($isPemeriksaan)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectRW = document.getElementById('rw_id');
    const petunjuk = document.getElementById('petunjuk_rw');
    const daftarRW = @json($dataRws);
    const daftarKelurahan = @json($dataKelurahan);
    const rwLama = @json(old('rw_id'));

    function isi(value, teks, dipilih) {
        selectRW.add(new Option(teks, value, false, dipilih));
    }

    function tampilkanKelurahan() {
        selectRW.innerHTML = '';
        selectRW.dataset.kelurahan = '';
        isi('', 'Pilih Kelurahan/Desa');
        daftarKelurahan.forEach(k => isi('kelurahan:' + k.id, k.nama));
        petunjuk.textContent = 'Pilih Kelurahan/Desa terlebih dahulu untuk melihat Posyandu.';
    }

    function tampilkanRW(idKelurahan, rwDipilih) {
        const desa = daftarKelurahan.find(k => String(k.id) === String(idKelurahan));
        if (!desa) return;

        const pilihan = daftarRW.filter(rw => String(rw.kelurahan_id) === String(idKelurahan));

        selectRW.innerHTML = '';
        selectRW.dataset.kelurahan = desa.id;
        isi('', 'Pilih Posyandu (RW)');
        pilihan.forEach(rw => isi(rw.id, 'Posyandu RW ' + rw.nomor_rw + ' — ' + rw.jumlah_rt + ' RT', String(rw.id) === String(rwDipilih)));
        isi('ganti_kelurahan', '← Ganti Kelurahan/Desa');

        petunjuk.textContent = pilihan.length
            ? 'Pilih Posyandu (RW) di ' + desa.nama + '.'
            : 'Belum ada Posyandu/RW di kelurahan ini.';
    }

    selectRW.addEventListener('change', function () {
        if (this.value.startsWith('kelurahan:')) tampilkanRW(this.value.split(':')[1]);
        else if (this.value === 'ganti_kelurahan') tampilkanKelurahan();
    });

    const lama = daftarRW.find(rw => String(rw.id) === String(rwLama));

    if (lama) tampilkanRW(lama.kelurahan_id, rwLama);
    else tampilkanKelurahan();
});
</script>
@endunless
@endsection