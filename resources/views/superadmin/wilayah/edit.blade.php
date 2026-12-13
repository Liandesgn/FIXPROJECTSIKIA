
@extends('layouts.app')

@section('title', 'Edit Wilayah Kerja')

@section('content')
<div class="mx-auto w-full max-w-3xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Kelola Wilayah
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Kelola Wilayah / Edit
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">
                Edit Wilayah Kerja
            </h2>
            <p class="mt-0.5 text-sm text-slate-600">
                Ubah daftar Desa/Kelurahan dan RW pada Puskesmas ini.
            </p>
        </div>

        <form action="{{ route('superadmin.wilayah-kerja.update', $wilayah) }}"
              method="POST"
              id="form-wilayah"
              class="space-y-5 p-4 sm:p-6">

            @csrf
            @method('PUT')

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

            <div>
                <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                    Kecamatan
                </label>

                <select name="kecamatan_id"
                        id="kecamatan_id"
                        required
                        class="w-full rounded-xl border border-[#E9C5D4] px-4 py-3 text-sm focus:border-[#C9517E] focus:outline-none">

                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}"
                            @selected(
                                old('kecamatan_id', $wilayah->kecamatan_id) == $kecamatan->id
                            )>
                            {{ $kecamatan->nama_kecamatan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                    Puskesmas
                </label>

                <select name="puskesmas_id"
                        id="puskesmas_id"
                        required
                        disabled
                        class="w-full rounded-xl border border-[#E9C5D4] bg-slate-100 px-4 py-3 text-sm">

                    <option value="{{ $wilayah->puskesmas_id }}">
                        {{ $wilayah->puskesmas?->nama_puskesmas ?? 'Puskesmas' }}
                    </option>
                </select>

                <input type="hidden"
                       name="puskesmas_id"
                       value="{{ $wilayah->puskesmas_id }}">
            </div>

            <div class="border-t border-[#F1D5E0] pt-5">

                <div class="mb-4">
                    <h3 class="font-bold text-[#542D3D]">
                        Desa/Kelurahan dan RW
                    </h3>
                    <p class="text-xs text-slate-500">
                        Data awal dari Puskesmas ini sudah dimuat. Kamu bisa menambah atau menghapus pilihan.
                    </p>
                </div>

                <div id="daftar-desa" class="space-y-4"></div>

                <button type="button"
                        id="tambah-desa"
                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-[#E99AB7] bg-[#FFF7FA] px-4 py-3 text-sm font-bold text-[#C9517E] transition hover:bg-[#FCE7F0]">
                    <span class="text-lg">+</span>
                    Tambah Desa/Kelurahan
                </button>

            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('superadmin.wilayah-kerja.index') }}"
                   class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] sm:w-auto">
                    Kembali
                </a>

                <button type="submit"
                        class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] sm:w-auto">
                    Simpan Perubahan
                </button>

            </div>

        </form>
    </div>
</div>

<template id="template-desa">
    <div class="desa-card rounded-xl border border-[#F1D5E0] bg-[#FFF9FB] p-4">

        <div class="mb-3 flex items-center justify-between gap-3">
            <h4 class="font-bold text-[#542D3D]" data-judul-desa>
                Desa/Kelurahan
            </h4>

            <button type="button"
                    data-hapus-desa
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">
                Hapus
            </button>
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                Pilih Desa/Kelurahan
            </label>

            <select data-desa
                    required
                    class="w-full rounded-xl border border-[#E9C5D4] bg-white px-4 py-3 text-sm focus:border-[#C9517E] focus:outline-none">
                <option value="">Pilih Desa/Kelurahan</option>
            </select>
        </div>

        <div class="mt-4">
            <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                Pilih RW
            </label>

            <select data-rw
                    multiple
                    required
                    disabled
                    class="min-h-28 w-full rounded-xl border border-[#E9C5D4] bg-white px-4 py-3 text-sm focus:border-[#C9517E] focus:outline-none">
            </select>

            <p class="mt-1 text-xs text-slate-500">
                Pilih beberapa RW dengan menekan Ctrl (Windows) atau Command (Mac).
            </p>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const kecamatan = document.getElementById('kecamatan_id');
    const puskesmas = document.getElementById('puskesmas_id');
    const daftarDesa = document.getElementById('daftar-desa');
    const tombolTambah = document.getElementById('tambah-desa');
    const template = document.getElementById('template-desa');
    const form = document.getElementById('form-wilayah');

    const urlDesa = @json(route('superadmin.wilayah-kerja.dropdown.kelurahan-desa'));
    const urlRw = @json(route('superadmin.wilayah-kerja.dropdown.rw'));

    const dataAwal = @json($desaTerpilih);

    let nomor = 0;

    async function ambilData(url) {
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error('Gagal mengambil data wilayah.');
        }

        return await response.json();
    }

    function buatUrl(url, parameter, nilai) {
        const hasil = new URL(url, window.location.origin);
        hasil.searchParams.set(parameter, nilai);
        return hasil.toString();
    }

    async function muatDesa(card, pilihan = '') {
        const desa = card.querySelector('[data-desa]');

        desa.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';

        const data = await ambilData(
            buatUrl(urlDesa, 'puskesmas_id', puskesmas.value)
        );

        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.nama_kelurahan_desa;
            option.selected = String(item.id) === String(pilihan);
            desa.appendChild(option);
        });

        desa.disabled = false;
    }

    async function muatRw(card, pilihan = []) {
        const desa = card.querySelector('[data-desa]');
        const rw = card.querySelector('[data-rw]');

        rw.innerHTML = '';
        rw.disabled = true;

        if (!desa.value) return;

        const data = await ambilData(
            buatUrl(urlRw, 'kelurahan_desa_id', desa.value)
        );

        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = 'RW ' + item.nomor_rw;
            option.selected = pilihan.map(String).includes(String(item.id));
            rw.appendChild(option);
        });

        rw.disabled = false;
    }

    function perbaruiNomor() {
        daftarDesa.querySelectorAll('.desa-card').forEach((card, index) => {
            card.querySelector('[data-judul-desa]').textContent =
                'Desa/Kelurahan ' + (index + 1);
        });
    }

    async function tambahDesa(pilihan = null) {
        const card = template.content.firstElementChild.cloneNode(true);
        const index = nomor++;

        card.querySelector('[data-desa]').name =
            `desa[${index}][kelurahan_desa_id]`;

        card.querySelector('[data-rw]').name =
            `desa[${index}][rw_ids][]`;

        daftarDesa.appendChild(card);

        try {
            await muatDesa(
                card,
                pilihan?.kelurahan_desa_id ?? ''
            );

            if (pilihan) {
                await muatRw(card, pilihan.rw_ids ?? []);
            }
        } catch (error) {
            alert(error.message);
        }

        perbaruiNomor();
    }

    tombolTambah.addEventListener('click', function () {
        tambahDesa();
    });

    daftarDesa.addEventListener('change', async function (event) {
        if (event.target.matches('[data-desa]')) {
            const card = event.target.closest('.desa-card');

            try {
                await muatRw(card);
            } catch (error) {
                alert(error.message);
            }
        }
    });

    daftarDesa.addEventListener('click', function (event) {
        const tombol = event.target.closest('[data-hapus-desa]');

        if (!tombol) return;

        tombol.closest('.desa-card').remove();
        perbaruiNomor();
    });

    form.addEventListener('submit', function (event) {
        const cards = daftarDesa.querySelectorAll('.desa-card');

        if (cards.length === 0) {
            event.preventDefault();
            alert('Pilih minimal satu Desa/Kelurahan.');
            return;
        }

        let tidakLengkap = false;

        cards.forEach(card => {
            const desa = card.querySelector('[data-desa]');
            const rw = card.querySelector('[data-rw]');

            if (!desa.value || rw.selectedOptions.length === 0) {
                tidakLengkap = true;
            }
        });

        if (tidakLengkap) {
            event.preventDefault();
            alert('Setiap Desa/Kelurahan harus memiliki minimal satu RW.');
        }
    });

    // Muat seluruh data lama dari Puskesmas.
    (async function () {
        for (const item of dataAwal) {
            await tambahDesa(item);
        }
    })();

});
</script>
@endsection
