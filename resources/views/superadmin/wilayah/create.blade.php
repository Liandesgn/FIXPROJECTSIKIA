@extends('layouts.app')

@section('title', 'Tambah Wilayah Kerja')

@section('content')
<div class="mx-auto w-full max-w-3xl space-y-5">

    {{-- Judul halaman --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Kelola Wilayah
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Kelola Wilayah / Tambah
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        {{-- Header --}}
        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">
                Tambah Wilayah Kerja
            </h2>
            <p class="mt-0.5 text-sm text-slate-600">
                Tambahkan satu atau beberapa wilayah kerja sekaligus.
            </p>
        </div>

        <form action="{{ route('superadmin.wilayah-kerja.store') }}"
              method="POST"
              id="form-wilayah"
              class="space-y-5 p-4 sm:p-6">

            @csrf

            {{-- Pesan validasi --}}
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-bold">Periksa kembali data wilayah:</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Daftar formulir wilayah --}}
            <div id="daftar-wilayah" class="space-y-5">

                @php
                    $jumlahForm = max(1, count(old('wilayah', [])));
                @endphp

                @for ($i = 0; $i < $jumlahForm; $i++)
                    <div class="wilayah-card" data-wilayah-card>

                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="font-bold text-[#542D3D]" data-judul-wilayah>
                                Wilayah {{ $i + 1 }}
                            </h3>

                            @if ($i > 0)
                                <button type="button"
                                        data-hapus-wilayah
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">
                                    Hapus
                                </button>
                            @endif
                        </div>

                        @include('superadmin.wilayah.partials.form', [
                            'kecamatans' => $kecamatans ?? collect(),
                            'multi' => true,
                            'index' => $i,
                            'isTemplate' => false,
                        ])

                    </div>
                @endfor

            </div>

            {{-- Tombol tambah wilayah --}}
            <button type="button"
                    id="tambah-wilayah"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-[#E99AB7] bg-[#FFF7FA] px-4 py-3 text-sm font-bold text-[#C9517E] transition hover:bg-[#FCE7F0]">
                <span class="text-lg">+</span>
                Tambah Wilayah
            </button>

            {{-- Tombol aksi --}}
            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('superadmin.wilayah-kerja.index') }}"
                   class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] sm:w-auto">
                    Batal
                </a>

                <button type="submit"
                        class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] sm:w-auto">
                    Simpan Semua Wilayah
                </button>

            </div>

        </form>
    </div>
</div>

{{-- Template formulir tambahan --}}
<template id="template-wilayah">

    <div class="wilayah-card" data-wilayah-card>

        <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="font-bold text-[#542D3D]" data-judul-wilayah>
                Wilayah
            </h3>

            <button type="button"
                    data-hapus-wilayah
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">
                Hapus
            </button>
        </div>

        @include('superadmin.wilayah.partials.form', [
            'kecamatans' => $kecamatans ?? collect(),
            'multi' => true,
            'index' => '__INDEX__',
            'isTemplate' => true,
        ])

    </div>

</template>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const daftar = document.getElementById('daftar-wilayah');
    const tombolTambah = document.getElementById('tambah-wilayah');
    const template = document.getElementById('template-wilayah');
    const form = document.getElementById('form-wilayah');

    if (!daftar || !tombolTambah || !template || !form) {
        return;
    }

    let nomor = daftar.querySelectorAll('[data-wilayah-card]').length;

    // Memperbarui nomor wilayah.
    function perbaruiNomor() {

        daftar.querySelectorAll('[data-wilayah-card]').forEach(function (card, index) {

            const judul = card.querySelector('[data-judul-wilayah]');

            if (judul) {
                judul.textContent = 'Wilayah ' + (index + 1);
            }

        });

    }

    // Menambahkan formulir wilayah.
    tombolTambah.addEventListener('click', function () {

        const html = template.innerHTML.replaceAll('__INDEX__', nomor);

        const pembungkus = document.createElement('div');
        pembungkus.innerHTML = html.trim();

        const card = pembungkus.firstElementChild;

        if (!card) {
            return;
        }

       daftar.appendChild(card);

        // Aktifkan dropdown wilayah.
        if (window.SikiaInitDrill) {
            window.SikiaInitDrill(card);
        }

        // Aktifkan daftar RT.
        if (window.SikiaInitRt) {
            window.SikiaInitRt(card);
        }

        nomor++;

        perbaruiNomor();

    });

    // Menghapus formulir wilayah.
    daftar.addEventListener('click', function (event) {

        const tombol = event.target.closest('[data-hapus-wilayah]');

        if (!tombol) {
            return;
        }

        const card = tombol.closest('[data-wilayah-card]');

        if (card) {
            card.remove();
            perbaruiNomor();
        }

    });

    // Memeriksa formulir sebelum disimpan.
    form.addEventListener('submit', function (event) {

        let adaWilayahTerisi = false;
        let adaWilayahTidakLengkap = false;

        daftar.querySelectorAll('[data-wilayah-card]').forEach(function (card) {

            const fields = [
                'kecamatan_id',
                'puskesmas_id',
                'kelurahan_desa_id',
                'rw_id'
            ];

            const values = fields.map(function (field) {

                return card.querySelector(
                    '[data-drill-hidden$="[' + field + ']"]'
                );

            });

            const terisi = values.some(function (input) {
                return input && input.value !== '';
            });

            const lengkap = values.every(function (input) {
                return input && input.value !== '';
            });

            // Formulir kosong boleh dilewati.
            if (!terisi) {
                return;
            }

            adaWilayahTerisi = true;

            // Formulir yang diisi sebagian harus dilengkapi.
            if (!lengkap) {
                adaWilayahTidakLengkap = true;
            }

        });

        if (!adaWilayahTerisi) {

            event.preventDefault();

            alert('Silakan isi minimal satu wilayah terlebih dahulu.');

            return;
        }

        if (adaWilayahTidakLengkap) {

            event.preventDefault();

            alert('Ada formulir wilayah yang belum lengkap. Silakan lengkapi atau hapus formulir tersebut.');

        }

    });

    perbaruiNomor();


    });
</script>
@endsection
