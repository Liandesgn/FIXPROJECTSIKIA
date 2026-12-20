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

    // Daftar kelurahan/desa yang memiliki RW.
    $kelurahans = $rws
        ->pluck('kelurahanDesa')
        ->filter()
        ->unique('id')
        ->values();

    // RW yang sebelumnya dipilih, jika validasi gagal.
    $rwTerpilih = $rws->first(function ($rw) {
        return (string) $rw->id === (string) old('rw_id');
    });

    // Data RW untuk JavaScript.
$dataRws = $rws->map(fn($rw) => [
    'id' => $rw->id,
    'kelurahan_id' => $rw->kelurahan_desa_id,
    'kelurahan_nama' => $rw->kelurahanDesa?->nama_kelurahan_desa,
    'nomor_rw' => $rw->nomor_rw,
    'jumlah_rt' => $jumlahRtPerRw[$rw->id] ?? 0,
])->values();
@endphp

<div class="mx-auto w-full max-w-3xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Kelola Jadwal
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Data Master / Kelola Jadwal / Tambah
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">
                {{ $isPemeriksaan ? 'Tambah Jadwal Pemeriksaan Ibu Hamil' : 'Tambah Jadwal Posyandu' }}
            </h2>

            <p class="mt-0.5 text-sm text-slate-600">
                {{ $isPemeriksaan
                    ? 'Tentukan wilayah, waktu, dan bidan pemeriksa.'
                    : 'Tentukan Kelurahan/Desa, Posyandu (RW), waktu, kader, dan bidan pemeriksa.' }}
            </p>
        </div>

        <form action="{{ route('admin.jadwal.store') }}" method="POST"
              class="space-y-5 p-4 sm:p-6">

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

            {{-- FORM PEMERIKSAAN IBU HAMIL --}}
            @if ($isPemeriksaan)

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <label for="id_wilayah_kerja" class="{{ $labelClass }}">
                            Kelurahan/Desa {!! $star !!}
                        </label>

                        <select name="id_wilayah_kerja"
                                id="id_wilayah_kerja" data-pink data-pink-grid
                                required
                                class="{{ $fieldClass }}">

                            <option value="">Pilih kelurahan/desa</option>

                            @foreach (collect($wilayahs)->sortBy('kelurahanDesa.nama_kelurahan_desa', SORT_NATURAL) as $wilayah)
                                <option value="{{ $wilayah->id }}"
                                    @selected((string) old('id_wilayah_kerja') === (string) $wilayah->id)>
                                    {{ $wilayah->kelurahanDesa?->nama_kelurahan_desa ?? '-' }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    <div>
                        <label for="jenis_kegiatan" class="{{ $labelClass }}">
                            Jenis kegiatan {!! $star !!}
                        </label>

                        <input type="text" name="jenis_kegiatan" id="jenis_kegiatan"
                               value="{{ old('jenis_kegiatan') }}"
                               placeholder="Jenis kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="tanggal" class="{{ $labelClass }}">
                            Tanggal {!! $star !!}
                        </label>

                        <input type="date" name="tanggal" id="tanggal"
                               value="{{ old('tanggal') }}"
                               min="{{ date('Y-m-d') }}"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="waktu" class="{{ $labelClass }}">
                            Waktu {!! $star !!}
                        </label>

                        <input type="time" name="waktu" id="waktu"
                               value="{{ old('waktu', '09:00') }}"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="lokasi" class="{{ $labelClass }}">
                            Lokasi {!! $star !!}
                        </label>

                        <input type="text" name="lokasi" id="lokasi"
                               value="{{ old('lokasi') }}"
                               placeholder="Lokasi kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="id_bidan" class="{{ $labelClass }}">
                            Bidan Pemeriksa <span class="text-red-500">*</span>
                        </label>

                        <select name="id_bidan" id="id_bidan" data-pink
                                class="{{ $fieldClass }}"
                                required>

                            <option value="">Pilih bidan pemeriksa</option>

                            @foreach ($bidans as $bidan)
                                <option value="{{ $bidan->id }}"
                                    data-kelurahan="{{ $bidan->wilayahKerja?->kelurahan_desa_id }}"
                                    @selected((string) old('id_bidan') === (string) $bidan->id)>
                                    {{ $bidan->user?->name ?? 'Bidan #' . $bidan->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="catatan" class="{{ $labelClass }}">
                            Catatan
                        </label>

                        <input type="text" name="catatan" id="catatan"
                               value="{{ old('catatan') }}"
                               placeholder="Opsional"
                               class="{{ $fieldClass }}">
                    </div>

                </div>

            {{-- FORM POSYANDU --}}
            @else

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    {{-- SATU DROPDOWN BERTAHAP --}}
                    <div class="sm:col-span-2">
                        <label for="rw_id" class="{{ $labelClass }}">
                            Kelurahan/Desa – Posyandu (RW) {!! $star !!}
                        </label>

                        <select name="rw_id" id="rw_id" data-pink data-pink-grid
                                required class="{{ $fieldClass }}">

                            <option value="">
                                Pilih Kelurahan/Desa
                            </option>

                            @foreach (collect($kelurahans)->sortBy('nama_kelurahan_desa', SORT_NATURAL) as $kelurahan)
                                <option
                                    value="kelurahan:{{ $kelurahan->id }}"
                                    @selected(
                                        $rwTerpilih &&
                                        (string) $rwTerpilih->kelurahan_desa_id === (string) $kelurahan->id
                                    )
                                >
                                    {{ $kelurahan->nama_kelurahan_desa }}
                                </option>
                            @endforeach

                        </select>

                        <p id="petunjuk_rw" class="mt-2 text-xs text-slate-500">
                            Pilih Kelurahan/Desa terlebih dahulu untuk melihat Posyandu yang tersedia.
                        </p>
                    </div>

                    <div>
                        <label for="jenis_kegiatan" class="{{ $labelClass }}">
                            Jenis kegiatan {!! $star !!}
                        </label>

                        <input type="text" name="jenis_kegiatan" id="jenis_kegiatan"
                               value="{{ old('jenis_kegiatan') }}"
                               placeholder="Jenis kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="tanggal" class="{{ $labelClass }}">
                            Tanggal {!! $star !!}
                        </label>

                        <input type="date" name="tanggal" id="tanggal"
                               value="{{ old('tanggal') }}"
                               min="{{ date('Y-m-d') }}"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="waktu" class="{{ $labelClass }}">
                            Waktu {!! $star !!}
                        </label>

                        <input type="time" name="waktu" id="waktu"
                               value="{{ old('waktu') }}"
                               required class="{{ $fieldClass }}">
                    </div>

                   <div>
    <label class="{{ $labelClass }}">
        Kader {!! $star !!}
    </label>

    <div class="relative mt-1.5" id="dropdownKader">
        <button
            type="button"
            id="tombolKader"
            class="flex w-full items-center justify-between rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-left text-sm text-gray-900 outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40"
        >
            <span id="teksKader">Pilih Kader</span>
            <svg class="h-4 w-4 shrink-0 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
        </button>

        <div
            id="daftarKader"
            class="mt-2 hidden max-h-64 w-full overflow-y-auto rounded-xl border border-[#E99AB7] bg-white p-1.5 shadow-md"
        >
            @foreach ($kaders as $kader)
                <label
                    class="kader-option flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-[#FCE7F0]"
                >
                    <input
                        type="checkbox"
                        name="id_kader[]"
                        value="{{ $kader->id }}"
                        data-kelurahan="{{ $kader->wilayahKerja?->kelurahan_desa_id }}"
                        class="checkbox-kader rounded border-[#E99AB7] text-[#C9517E] focus:ring-[#C9517E]"
                        @checked(in_array(
                            (string) $kader->id,
                            array_map('strval', old('id_kader', []))
                        ))
                    >

                    <span>
                        {{ $kader->user?->name ?? 'Kader #' . $kader->id }}
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    <p class="mt-1 text-xs text-slate-500">
        Pilih maksimal 5 Kader.
    </p>
</div>

                    <div>
                        <label for="lokasi" class="{{ $labelClass }}">
                            Lokasi {!! $star !!}
                        </label>

                        <input type="text" name="lokasi" id="lokasi"
                               value="{{ old('lokasi') }}"
                               placeholder="Lokasi kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="id_bidan" class="{{ $labelClass }}">
                            Bidan Pemeriksa {!! $star !!}
                        </label>

                        <select name="id_bidan" id="id_bidan" data-pink
                                required class="{{ $fieldClass }}">

                            <option value="">Pilih bidan pemeriksa</option>

                            @foreach ($bidans as $bidan)
                                <option value="{{ $bidan->id }}"
                                    data-kelurahan="{{ $bidan->wilayahKerja?->kelurahan_desa_id }}"
                                    @selected((string) old('id_bidan') === (string) $bidan->id)>
                                    {{ $bidan->user?->name ?? 'Bidan #' . $bidan->id }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    

                </div>

            @endif

            {{-- TOMBOL --}}
            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('admin.jadwal.index', ['tab' => $tabKembali]) }}"
                   class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] active:scale-[0.98] sm:w-auto">
                    Batal
                </a>

                <button type="submit"
                        class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:w-auto">
                    Simpan
                </button>

            </div>

        </form>
    </div>
</div>

{{-- SCRIPT DROPDOWN POSYANDU --}}
@if (!$isPemeriksaan)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectRW = document.getElementById('rw_id');
    const petunjuk = document.getElementById('petunjuk_rw');

// Dropdown pilihan Kader
const dropdownKader = document.getElementById('dropdownKader');
const tombolKader = document.getElementById('tombolKader');
const daftarKader = document.getElementById('daftarKader');
const teksKader = document.getElementById('teksKader');
const pilihanKader = document.querySelectorAll('.checkbox-kader');

function perbaruiTeksKader() {
    const terpilih = Array.from(pilihanKader)
        .filter(kader => kader.checked);

    if (terpilih.length === 0) {
        teksKader.textContent = 'Pilih Kader';
    } else {
        teksKader.textContent = terpilih.length + ' Kader dipilih';
    }
}

// Buka dan tutup dropdown
tombolKader.addEventListener('click', function () {
    daftarKader.classList.toggle('hidden');
});

// Tutup dropdown jika klik di luar
document.addEventListener('click', function (event) {
    if (!dropdownKader.contains(event.target)) {
        daftarKader.classList.add('hidden');
    }
});

// Batasi pilihan maksimal 5 Kader
pilihanKader.forEach(function (kader) {
    kader.addEventListener('change', function () {
        const jumlahTerpilih = Array.from(pilihanKader)
            .filter(item => item.checked).length;

        if (jumlahTerpilih > 5) {
            this.checked = false;
            alert('Maksimal hanya boleh memilih 5 Kader.');
        }

        perbaruiTeksKader();
    });
});

perbaruiTeksKader();

// Filter Kader berdasarkan Kelurahan
function filterKader(kelurahanId) {
    pilihanKader.forEach(function (kader) {
        const label = kader.closest('.kader-option');

        const sesuaiKelurahan =
            String(kader.dataset.kelurahan) === String(kelurahanId);

        label.classList.toggle('hidden', !sesuaiKelurahan);

        if (!sesuaiKelurahan && kader.checked) {
            kader.checked = false;
        }
    });

    perbaruiTeksKader();
}

// Filter Bidan berdasarkan Kelurahan
const selectBidan = document.getElementById('id_bidan');
const opsiBidan = selectBidan ? Array.from(selectBidan.querySelectorAll('option[data-kelurahan]')) : [];

function filterBidan(kelurahanId) {
    if (!selectBidan) return;

    opsiBidan.forEach(function (opt) {
        const sesuai = String(opt.dataset.kelurahan) === String(kelurahanId);
        opt.hidden = !sesuai;
        opt.disabled = !sesuai;
        if (!sesuai && opt.selected) {
            selectBidan.value = '';
        }
    });
}


    const daftarRW = @json($dataRws);

    const daftarKelurahan = [
        @foreach (collect($kelurahans)->sortBy('nama_kelurahan_desa', SORT_NATURAL) as $kelurahan)
            {
                id: '{{ $kelurahan->id }}',
                nama: @json($kelurahan->nama_kelurahan_desa)
            },
        @endforeach
    ];

    const rwLama = @json(old('rw_id'));

    function tampilkanKelurahan() {
        selectRW.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Pilih Kelurahan/Desa';
        selectRW.appendChild(placeholder);

        daftarKelurahan.forEach(function (kelurahan) {
            const option = document.createElement('option');
            option.value = 'kelurahan:' + kelurahan.id;
            option.textContent = kelurahan.nama;
            selectRW.appendChild(option);
        });

        filterKader('__none__');
        filterBidan('__none__');

        petunjuk.textContent =
            'Pilih Kelurahan/Desa terlebih dahulu untuk melihat Posyandu yang tersedia.';
    }

   
function tampilkanRW(idKelurahan, rwDipilih = null) {
    const dataKelurahan = daftarKelurahan.find(
        item => String(item.id) === String(idKelurahan)
    );

    if (!dataKelurahan) return;

    const pilihanRW = daftarRW.filter(
        rw => String(rw.kelurahan_id) === String(idKelurahan)
    );

    // Filter Kader dan Bidan sesuai Kelurahan/Desa.
    filterKader(idKelurahan);
    filterBidan(idKelurahan);

    // Kosongkan dropdown Kelurahan/Desa terlebih dahulu.
    selectRW.innerHTML = '';

    // Tampilkan pilihan Posyandu (RW).
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Pilih Posyandu (RW)';
    selectRW.appendChild(placeholder);

    pilihanRW.forEach(function (rw) {
        const option = document.createElement('option');
        option.value = rw.id;
        option.textContent = 'Posyandu RW ' + rw.nomor_rw
    + ' — ' + rw.jumlah_rt + ' RT';

        if (String(rw.id) === String(rwDipilih)) {
            option.selected = true;
        }

        selectRW.appendChild(option);
    });

    const kembali = document.createElement('option');
    kembali.value = 'ganti_kelurahan';
    kembali.textContent = '← Ganti Kelurahan/Desa';
    selectRW.appendChild(kembali);

    petunjuk.textContent = pilihanRW.length
        ? 'Pilih Posyandu (RW) di ' + dataKelurahan.nama + '.'
        : 'Belum ada Posyandu/RW yang tersedia di kelurahan ini.';
}


    selectRW.addEventListener('change', function () {
        const nilai = this.value;

        if (nilai.startsWith('kelurahan:')) {
            const idKelurahan = nilai.split(':')[1];
            tampilkanRW(idKelurahan);
            return;
        }

        if (nilai === 'ganti_kelurahan') {
            tampilkanKelurahan();
        }
    });

    // Tampilkan Kelurahan/Desa terlebih dahulu.
tampilkanKelurahan();

// Memulihkan pilihan sebelumnya jika validasi form gagal.
if (rwLama) {
    const rwSebelumnya = daftarRW.find(
        rw => String(rw.id) === String(rwLama)
    );

    if (rwSebelumnya) {
        tampilkanRW(rwSebelumnya.kelurahan_id, rwLama);
    }
} else {
    // Belum ada kelurahan dipilih: sembunyikan semua opsi bidan/kader sampai dipilih.
    filterKader('__none__');
    filterBidan('__none__');
}
});
</script>
@endif

@endsection