@extends('layouts.app')

@section('title', 'Edit Jadwal')

@section('content')
@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $star = '<span class="text-[#C9517E]">*</span>';

    $isPosyandu = $detail['tipe_jadwal'] === 'posyandu';
@endphp

<div class="mx-auto w-full max-w-3xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Jadwal</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Data Master / Kelola Jadwal / Edit</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">
                {{ $isPosyandu ? 'Edit Jadwal Posyandu' : 'Edit Jadwal Pemeriksaan Ibu Hamil' }}
            </h2>
            <p class="mt-0.5 text-sm text-slate-600">
                {{ $isPosyandu
                    ? 'Perbarui waktu, kader, dan bidan pemeriksa. Jadwal ditujukan untuk seluruh RT dalam RW yang dipilih.'
                    : 'Perbarui wilayah, waktu, dan bidan pemeriksa.' }}
            </p>
        </div>

        <form action="{{ route('admin.jadwal.update', $jadwal->id_jadwal) }}"
              method="POST"
              class="space-y-5 p-4 sm:p-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p class="font-semibold">Terdapat kesalahan pada pengisian form:</p>
                    <ul class="mt-2 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($isPosyandu)

                {{-- FORM JADWAL POSYANDU --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div class="sm:col-span-2">
                        <label for="rw_id" class="{{ $labelClass }}">Posyandu (RW) {!! $star !!}</label>

                        <select name="rw_id" id="rw_id" data-pink data-pink-grid required class="{{ $fieldClass }}">
                            <option value="">Pilih Posyandu (RW)</option>

                            @foreach (collect($rws)->sortBy(fn ($r) => ($r->kelurahanDesa?->nama_kelurahan_desa ?? '') . ' ' . str_pad($r->nomor_rw, 3, '0', STR_PAD_LEFT)) as $rw)
                                <option value="{{ $rw->id }}"
                                    data-kelurahan="{{ $rw->kelurahan_desa_id }}"
                                    @selected((string) old('rw_id', $detail['rw_id']) === (string) $rw->id)>
                                    Posyandu RW {{ $rw->nomor_rw }}
                                    - {{ $rw->kelurahanDesa?->nama_kelurahan_desa ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="jenis_kegiatan" class="{{ $labelClass }}">Jenis kegiatan {!! $star !!}</label>

                        <input type="text" name="jenis_kegiatan" id="jenis_kegiatan"
                               value="{{ old('jenis_kegiatan', $jadwal->jenis_kegiatan) }}"
                               placeholder="Jenis kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="tanggal" class="{{ $labelClass }}">Tanggal {!! $star !!}</label>

                        <input type="date" name="tanggal" id="tanggal"
                               value="{{ old('tanggal', \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d')) }}"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="waktu" class="{{ $labelClass }}">Waktu {!! $star !!}</label>

                        <input type="time" name="waktu" id="waktu"
                               value="{{ old('waktu', substr($jadwal->waktu, 0, 5)) }}"
                               required class="{{ $fieldClass }}">
                    </div>

                  <div>
    <label for="id_kader" class="{{ $labelClass }}">
        Kader {!! $star !!}
    </label>

    @php
        $kaderTerpilih = old('id_kader', $detail['id_kaders'] ?? []);
        $kaderTerpilih = array_map('strval', $kaderTerpilih);
    @endphp

    <select name="id_kader[]" id="id_kader" data-pink
            multiple required class="{{ $fieldClass }}">

        @foreach ($kaders as $kader)
            <option value="{{ $kader->id }}"
                data-kelurahan="{{ $kader->wilayahKerja?->kelurahan_desa_id }}"
                @selected(in_array((string) $kader->id, $kaderTerpilih))>
                {{ $kader->user?->name ?? 'Kader #' . $kader->id }}
            </option>
        @endforeach

    </select>

    <p class="mt-1 text-xs text-slate-500">
        Pilih maksimal 5 Kader.
    </p>
</div>

                    <div>
                        <label for="lokasi" class="{{ $labelClass }}">Lokasi {!! $star !!}</label>

                        <input type="text" name="lokasi" id="lokasi"
                               value="{{ old('lokasi', $jadwal->lokasi) }}"
                               placeholder="Lokasi kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="id_bidan" class="{{ $labelClass }}">Bidan Pemeriksa {!! $star !!}</label>

                        <select name="id_bidan" id="id_bidan" data-pink required class="{{ $fieldClass }}">
                            <option value="">Pilih bidan pemeriksa</option>

                            @foreach ($bidans as $bidan)
                                <option value="{{ $bidan->id }}"
                                    data-kelurahan="{{ $bidan->wilayahKerja?->kelurahan_desa_id }}"
                                    @selected((string) old('id_bidan', $detail['id_bidan']) === (string) $bidan->id)>
                                    {{ $bidan->user?->name ?? 'Bidan #' . $bidan->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    

                </div>

            @else

                {{-- FORM JADWAL PEMERIKSAAN IBU HAMIL --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <label for="id_wilayah_kerja" class="{{ $labelClass }}">Kelurahan/desa {!! $star !!}</label>

                        <select name="id_wilayah_kerja" id="id_wilayah_kerja" data-pink data-pink-grid required class="{{ $fieldClass }}">
                            <option value="">Pilih kelurahan/desa</option>

@foreach (collect($wilayahs)->sortBy('kelurahanDesa.nama_kelurahan_desa', SORT_NATURAL) as $wilayah)
    <option value="{{ $wilayah->id }}"
        @selected((string) old('id_wilayah_kerja', $detail['id_wilayah_kerja']) === (string) $wilayah->id)>
        {{ $wilayah->kelurahanDesa?->nama_kelurahan_desa ?? '-' }}
    </option>
@endforeach
                        </select>
                    </div>

                    <div>
                        <label for="jenis_kegiatan" class="{{ $labelClass }}">Jenis kegiatan {!! $star !!}</label>

                        <input type="text" name="jenis_kegiatan" id="jenis_kegiatan"
                               value="{{ old('jenis_kegiatan', $jadwal->jenis_kegiatan) }}"
                               placeholder="Jenis kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="tanggal" class="{{ $labelClass }}">Tanggal {!! $star !!}</label>

                        <input type="date" name="tanggal" id="tanggal"
                               value="{{ old('tanggal', \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d')) }}"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="waktu" class="{{ $labelClass }}">Waktu {!! $star !!}</label>

                        <input type="time" name="waktu" id="waktu"
                               value="{{ old('waktu', substr($jadwal->waktu, 0, 5)) }}"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="lokasi" class="{{ $labelClass }}">Lokasi {!! $star !!}</label>

                        <input type="text" name="lokasi" id="lokasi"
                               value="{{ old('lokasi', $jadwal->lokasi) }}"
                               placeholder="Lokasi kegiatan"
                               required class="{{ $fieldClass }}">
                    </div>

                    <div>
                        <label for="id_bidan" class="{{ $labelClass }}">Bidan Pemeriksa {!! $star !!}</label>

                        <select name="id_bidan" id="id_bidan" data-pink required class="{{ $fieldClass }}">
                            <option value="">Pilih bidan pemeriksa</option>

                            @foreach ($bidans as $bidan)
                                <option value="{{ $bidan->id }}"
                                    data-kelurahan="{{ $bidan->wilayahKerja?->kelurahan_desa_id }}"
                                    @selected((string) old('id_bidan', $detail['id_bidan']) === (string) $bidan->id)>
                                    {{ $bidan->user?->name ?? 'Bidan #' . $bidan->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="catatan" class="{{ $labelClass }}">Catatan</label>

                        <textarea name="catatan" id="catatan" rows="3"
                                  placeholder="Opsional"
                                  class="{{ $fieldClass }}">{{ old('catatan', $detail['catatan']) }}</textarea>
                    </div>

                </div>

            @endif

            {{-- Tombol --}}
            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.jadwal.index', ['tab' => $detail['tipe_jadwal']]) }}"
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
@if ($isPosyandu)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectRW = document.getElementById('rw_id');
    const selectKader = document.getElementById('id_kader');
    const selectBidan = document.getElementById('id_bidan');

    function filterOpsi(select, kelurahanId) {
        if (!select) return;
        Array.from(select.options).forEach(function (opt) {
            if (!opt.dataset.kelurahan) return;
            const sesuai = String(opt.dataset.kelurahan) === String(kelurahanId);
            opt.hidden = !sesuai;
            opt.disabled = !sesuai;
            if (!sesuai && opt.selected) opt.selected = false;
        });
    }

    function terapkanFilter() {
        if (!selectRW) return;
        const opt = selectRW.options[selectRW.selectedIndex];
        const kelurahanId = opt ? opt.dataset.kelurahan : '';
        if (!kelurahanId) {
            filterOpsi(selectKader, '__none__');
            filterOpsi(selectBidan, '__none__');
            return;
        }
        filterOpsi(selectKader, kelurahanId);
        filterOpsi(selectBidan, kelurahanId);
    }

    if (selectRW) {
        selectRW.addEventListener('change', terapkanFilter);
        terapkanFilter();
    }

    if (!selectKader) return;

    let pilihanSebelumnya = Array.from(selectKader.selectedOptions)
        .map(option => option.value);

    selectKader.addEventListener('change', function () {
        const pilihanSekarang = Array.from(this.selectedOptions)
            .map(option => option.value);

        if (pilihanSekarang.length > 5) {
            const pilihanBaru = pilihanSekarang.find(
                id => !pilihanSebelumnya.includes(id)
            );

            const optionBaru = Array.from(this.options).find(
                option => option.value === pilihanBaru
            );

            if (optionBaru) {
                optionBaru.selected = false;
            }

            alert('Maksimal hanya boleh memilih 5 Kader.');

            pilihanSebelumnya = Array.from(this.selectedOptions)
                .map(option => option.value);

            return;
        }

        pilihanSebelumnya = pilihanSekarang;
    });
});
</script>
@endif
@endsection