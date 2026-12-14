
@extends('layouts.app')

@section('title', 'Tambah Wilayah Kerja')

@section('content')
<div class="mx-auto w-full max-w-3xl space-y-5">

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
            Kelola Wilayah
        </h1>
        <p class="mt-1 text-sm font-medium text-slate-700">
            Kelola Wilayah / Tambah
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        <div class="border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">
                Tambah Wilayah Kerja
            </h2>
            <p class="mt-0.5 text-sm text-slate-600">
                Pilih satu Puskesmas, kemudian tambahkan beberapa Desa/Kelurahan dan RW.
            </p>
        </div>

        <form action="{{ route('superadmin.wilayah-kerja.store') }}"
              method="POST"
              id="form-wilayah"
              class="space-y-5 p-4 sm:p-6">

            @csrf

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

            {{-- Kecamatan --}}
            <div>
                <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                    Kecamatan
                </label>

                <select name="kecamatan_id"
                        id="kecamatan_id"
                        required
                        class="w-full rounded-xl border border-[#E9C5D4] px-4 py-3 text-sm focus:border-[#C9517E] focus:outline-none">
                    <option value="">Pilih Kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}"
                            @selected(old('kecamatan_id') == $kecamatan->id)>
                            {{ $kecamatan->nama_kecamatan }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Puskesmas --}}
            <div>
                <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                    Puskesmas
                </label>

                <select name="puskesmas_id"
                        id="puskesmas_id"
                        required
                        disabled
                        class="w-full rounded-xl border border-[#E9C5D4] px-4 py-3 text-sm focus:border-[#C9517E] focus:outline-none">
                    <option value="">Pilih Puskesmas</option>
                </select>
            </div>

            <div class="border-t border-[#F1D5E0] pt-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-[#542D3D]">
                            Desa/Kelurahan dan RW
                        </h3>
                        <p class="text-xs text-slate-500">
                            Setiap desa dapat memiliki beberapa RW.
                        </p>
                    </div>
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

        {{-- Dropdown centang RW --}}
        <div class="mt-4">
            <label class="mb-2 block text-sm font-semibold text-[#542D3D]">
                Pilih RW
            </label>

            <div class="relative" data-rw-picker>

                <button type="button"
                        data-rw-toggle
                        disabled
                        class="flex w-full items-center justify-between rounded-xl border border-[#E9C5D4] bg-white px-4 py-3 text-left text-sm text-slate-500 focus:border-[#C9517E] focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100">
                    <span data-rw-label> Pilih Desa terlebih dahulu </span>
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/>
                    </svg>
                </button>

                <div data-rw-menu
                     class="absolute left-0 right-0 z-30 mt-1 hidden max-h-56 overflow-y-auto rounded-xl border border-[#E9C5D4] bg-white p-2 shadow-lg">

                    <div data-rw-options class="space-y-1"></div>

                </div>
            </div>

            <p class="mt-1 text-xs text-slate-500">
                Klik dropdown, kemudian centang satu atau beberapa RW.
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

    const urlPuskesmas = @json(route('superadmin.wilayah-kerja.dropdown.puskesmas'));
    const urlDesa = @json(route('superadmin.wilayah-kerja.dropdown.kelurahan-desa'));
    const urlRw = @json(route('superadmin.wilayah-kerja.dropdown.rw'));
    const urlRt = @json(route('superadmin.wilayah-kerja.dropdown.rt'));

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

    async function muatPuskesmas(kecamatanId, pilihan = '') {
        puskesmas.innerHTML = '<option value="">Pilih Puskesmas</option>';
        puskesmas.disabled = true;

        if (!kecamatanId) return;

        try {
            const data = await ambilData(
                buatUrl(urlPuskesmas, 'kecamatan_id', kecamatanId)
            );

            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.nama_puskesmas;
                option.selected = String(item.id) === String(pilihan);
                puskesmas.appendChild(option);
            });

            puskesmas.disabled = false;
        } catch (error) {
            alert(error.message);
        }
    }

    async function muatDesa(card) {
        const desa = card.querySelector('[data-desa]');
        const tombolRw = card.querySelector('[data-rw-toggle]');
        const labelRw = card.querySelector('[data-rw-label]');
        const menuRw = card.querySelector('[data-rw-options]');

        desa.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';
        menuRw.innerHTML = '';
        tombolRw.disabled = true;
        labelRw.textContent = 'Pilih Desa terlebih dahulu';

        if (!puskesmas.value) return;

        try {
            const data = await ambilData(
                buatUrl(urlDesa, 'puskesmas_id', puskesmas.value)
            );

            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.nama_kelurahan_desa;
                desa.appendChild(option);
            });

            desa.disabled = false;
        } catch (error) {
            alert(error.message);
        }
    }

    async function muatRw(card) {
        const desa = card.querySelector('[data-desa]');
        const tombolRw = card.querySelector('[data-rw-toggle]');
        const labelRw = card.querySelector('[data-rw-label]');
        const menuRw = card.querySelector('[data-rw-options]');
        const index = card.dataset.index;

        menuRw.innerHTML = '';
        tombolRw.disabled = true;
        labelRw.textContent = 'Memuat RW...';

        if (!desa.value) {
            labelRw.textContent = 'Pilih Desa terlebih dahulu';
            return;
        }

        try {
            const data = await ambilData(
                buatUrl(urlRw, 'kelurahan_desa_id', desa.value)
            );

            if (data.length === 0) {
                labelRw.textContent = 'Tidak ada RW tersedia';
                return;
            }

                data.forEach(item => {
            const wrapper = document.createElement('div');
            wrapper.className = 'rounded-lg px-3 py-2 hover:bg-[#FFF1F6]';

            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-center gap-3 text-sm text-slate-700';

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.value = item.id;
            checkbox.name = `desa[${index}][rw_ids][]`;
            checkbox.className = 'h-4 w-4 rounded border-[#E9C5D4] text-[#C9517E] focus:ring-[#C9517E]';

            const teks = document.createElement('span');
            teks.textContent = 'RW ' + item.nomor_rw;

           const daftarRt = document.createElement('div');
            daftarRt.className = 'ml-7 mt-1 hidden text-xs text-slate-500';
            daftarRt.setAttribute('data-rt-list', '');

            label.appendChild(checkbox);
            label.appendChild(teks);

            wrapper.appendChild(label);
            wrapper.appendChild(daftarRt);

            menuRw.appendChild(wrapper);
        });

            tombolRw.disabled = false;
            labelRw.textContent = 'Pilih RW';

        } catch (error) {
            labelRw.textContent = 'Gagal memuat RW';
            alert(error.message);
        }
    }

    async function muatRt(checkbox) {
    const wrapper = checkbox.closest('div.rounded-lg');
    const daftarRt = wrapper.querySelector('[data-rt-list]');

    if (!checkbox.checked) {
        daftarRt.innerHTML = '';
        daftarRt.classList.add('hidden');
        return;
    }

    daftarRt.textContent = 'Memuat RT...';
    daftarRt.classList.remove('hidden');

    try {
        const data = await ambilData(
            buatUrl(urlRt, 'rw_id', checkbox.value)
        );

        if (!checkbox.checked) {
            daftarRt.innerHTML = '';
            daftarRt.classList.add('hidden');
            return;
        }

        if (data.length === 0) {
            daftarRt.textContent = 'Belum ada RT terdaftar.';
            return;
        }

        daftarRt.textContent = 'RT: ' + data
            .map(item => item.nomor_rt)
            .join(', ');

    } catch (error) {
        daftarRt.textContent = 'Gagal memuat daftar RT.';
    }
}


    function perbaruiPilihanRw(card) {
        const pilihan = card.querySelectorAll('[data-rw-options] input:checked');
        const label = card.querySelector('[data-rw-label]');

        if (pilihan.length === 0) {
            label.textContent = 'Pilih RW';
        } else {
            label.textContent = pilihan.length + ' RW dipilih';
        }
    }

    function perbaruiNomor() {
        daftarDesa.querySelectorAll('.desa-card').forEach((card, index) => {
            card.querySelector('[data-judul-desa]').textContent =
                'Desa/Kelurahan ' + (index + 1);
        });
    }

    async function tambahDesa() {
        if (!puskesmas.value) {
            alert('Pilih Kecamatan dan Puskesmas terlebih dahulu.');
            return;
        }

        const card = template.content.firstElementChild.cloneNode(true);
        const index = nomor++;

        card.dataset.index = index;

        card.querySelector('[data-desa]').name =
            `desa[${index}][kelurahan_desa_id]`;

        daftarDesa.appendChild(card);

        await muatDesa(card);
        perbaruiNomor();
    }

    kecamatan.addEventListener('change', async function () {
        puskesmas.value = '';
        daftarDesa.innerHTML = '';
        nomor = 0;

        await muatPuskesmas(this.value);
    });

    puskesmas.addEventListener('change', async function () {
        daftarDesa.innerHTML = '';
        nomor = 0;

        if (this.value) {
            await tambahDesa();
        }
    });

    tombolTambah.addEventListener('click', tambahDesa);

   daftarDesa.addEventListener('change', async function (event) {

    // Ketika Desa/Kelurahan dipilih, muat daftar RW.
    if (event.target.matches('[data-desa]')) {
        const card = event.target.closest('.desa-card');

        await muatRw(card);
        return;
    }

    // Ketika RW dicentang, tampilkan daftar RT.
    if (event.target.matches('[data-rw-options] input[type="checkbox"]')) {
        const card = event.target.closest('.desa-card');

        perbaruiPilihanRw(card);
        await muatRt(event.target);
    }
});

    daftarDesa.addEventListener('click', function (event) {
        const tombolHapus = event.target.closest('[data-hapus-desa]');
        const tombolRw = event.target.closest('[data-rw-toggle]');

        if (tombolHapus) {
            tombolHapus.closest('.desa-card').remove();
            perbaruiNomor();
            return;
        }

        if (tombolRw && !tombolRw.disabled) {
            const menu = tombolRw
                .closest('[data-rw-picker]')
                .querySelector('[data-rw-menu]');

            menu.classList.toggle('hidden');
        }
    });

    // Tutup dropdown ketika klik di luar dropdown.
    document.addEventListener('click', function (event) {
        document.querySelectorAll('[data-rw-picker]').forEach(picker => {
            if (!picker.contains(event.target)) {
                picker.querySelector('[data-rw-menu]').classList.add('hidden');
            }
        });
    });

    form.addEventListener('submit', function (event) {
        const cards = daftarDesa.querySelectorAll('.desa-card');

        if (!kecamatan.value || !puskesmas.value || cards.length === 0) {
            event.preventDefault();
            alert('Pilih Kecamatan, Puskesmas, dan minimal satu Desa/Kelurahan.');
            return;
        }

        let tidakLengkap = false;

        cards.forEach(card => {
            const desa = card.querySelector('[data-desa]');
            const rwDipilih = card.querySelectorAll('[data-rw-options] input:checked');

            if (!desa.value || rwDipilih.length === 0) {
                tidakLengkap = true;
            }
        });

        if (tidakLengkap) {
            event.preventDefault();
            alert('Setiap Desa/Kelurahan harus memiliki minimal satu RW.');
        }
    });

    @if (old('kecamatan_id'))
        muatPuskesmas(
            @json(old('kecamatan_id')),
            @json(old('puskesmas_id'))
        );
    @endif

});
</script>
@endsection
