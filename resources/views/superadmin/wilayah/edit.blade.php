@extends('layouts.app')

@section('title', 'Edit Wilayah Kerja')

@section('content')
@php
    $terkunci = true;
    $listKecamatan = [];
    $kecamatanId = $puskesmas->kecamatan_id;
    $puskesmasId = $puskesmas->id;
    $desaAwal = old('desa', collect($wilayahTerdaftar)->groupBy('kelurahan_desa_id')
        ->map(fn ($baris, $id) => ['kelurahan_desa_id' => $id, 'rw_ids' => $baris->pluck('rw_id')->filter()->values()])
        ->values());
    $teksWilayah = ($puskesmas->kecamatan?->nama_kecamatan ?? '-') . ' - ' . $puskesmas->nama_puskesmas;
    $pemicu = 'flex w-full items-center justify-between gap-3 rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-left text-sm font-medium text-[#542D3D] outline-none transition focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40 disabled:cursor-not-allowed disabled:bg-slate-100';
@endphp
<div class="mx-auto w-full max-w-3xl space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Wilayah</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Kelola Wilayah / Edit</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">Edit Wilayah Kerja</h2>
            <p class="mt-0.5 text-sm text-slate-600">Pilih Puskesmas, lalu Desa/Kelurahan beserta RW-nya.</p>
        </div>

        <form id="formWilayah" action="{{ route('superadmin.wilayah-kerja.update', $puskesmas) }}" method="POST" class="space-y-5 p-4 sm:p-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach (['wilayah' => 'Kecamatan dan Puskesmas', 'desa' => 'Desa/Kelurahan dan RW'] as $id => $label)
                <div data-dd="{{ $id }}">
                    <span class="mb-1.5 block text-sm font-semibold text-[#542D3D]">{{ $label }} <span class="text-[#C9517E]">*</span></span>
                    <button type="button" data-pemicu class="{{ $pemicu }}" aria-expanded="false">
                        <span data-teks class="min-w-0 flex-1 truncate">Pilih</span>
                        <svg class="h-4 w-4 shrink-0 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div data-panel class="mt-2 hidden overflow-hidden rounded-xl border border-[#E99AB7] bg-white shadow-md">
                        <div class="flex items-center gap-2 border-b border-[#F1D5E0] bg-[#FCE7F0] px-3 py-2">
                            <button type="button" data-kembali class="hidden shrink-0 rounded-lg border border-[#E99AB7] bg-white px-2.5 py-1 text-xs font-bold text-[#C9517E] hover:bg-[#FFF7FA]">‹ Kembali</button>
                            <p data-judul class="truncate text-sm font-bold text-[#542D3D]"></p>
                        </div>
                        <ul data-daftar class="max-h-72 space-y-1 overflow-y-auto p-1.5"></ul>
                    </div>
                </div>
            @endforeach

            <div id="ringkasan" class="flex flex-wrap gap-2"></div>
            <div id="inputDinamis"></div>
            <input type="hidden" name="kecamatan_id" id="inputKecamatan" value="{{ $kecamatanId }}">
            <input type="hidden" name="puskesmas_id" id="inputPuskesmas" value="{{ $puskesmasId }}">

            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('superadmin.wilayah-kerja.index') }}" class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] sm:w-auto">Batal</a>
                <button type="submit" class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 sm:w-auto">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const url = {
        puskesmas: @json(route('superadmin.wilayah-kerja.dropdown.puskesmas')),
        desa: @json(route('superadmin.wilayah-kerja.dropdown.kelurahan-desa')),
        rw: @json(route('superadmin.wilayah-kerja.dropdown.rw')),
        rt: @json(route('superadmin.wilayah-kerja.dropdown.rt'))
    };
    const terkunci = @json($terkunci);
    const kecamatans = @json($listKecamatan);
    const inKec = document.getElementById('inputKecamatan');
    const inPus = document.getElementById('inputPuskesmas');
    const pilihan = {}; // { idDesa: { nama, rw: Set } }
    const simpanan = {};

    Object.values(@json($desaAwal)).forEach(d => {
        const p = pilihan[d.kelurahan_desa_id] ??= { nama: '', rw: new Set() };
        (d.rw_ids ?? []).forEach(id => p.rw.add(Number(id)));
    });

    async function ambil(jenis, kunci, id) {
        const alamat = `${url[jenis]}?${new URLSearchParams({ [kunci]: id })}`;
        if (!simpanan[alamat]) {
            const res = await fetch(alamat, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('Gagal memuat data.');
            const hasil = await res.json();
            simpanan[alamat] = Array.isArray(hasil) ? hasil : (hasil.data ?? []);
        }
        return simpanan[alamat];
    }

    function namaDesa(d) {
        const nama = (d.nama_kelurahan_desa || '').replace(/^(?:(?:desa|kelurahan)\s+)+/i, '').trim();
        const jenis = (d.jenis || '').toLowerCase() === 'kelurahan' ? 'Kelurahan' : (d.jenis ? 'Desa' : '');
        return `${jenis} ${nama}`.trim();
    }

    function buatDropdown(id) {
        const akar = document.querySelector(`[data-dd="${id}"]`);
        const q = s => akar.querySelector(`[data-${s}]`);
        const dd = { akar, pemicu: q('pemicu'), teks: q('teks'), panel: q('panel'), kembali: q('kembali'), judul: q('judul'), daftar: q('daftar'), urut: 0 };

        dd.tutup = () => { dd.panel.classList.add('hidden'); dd.pemicu.setAttribute('aria-expanded', 'false'); };
        dd.layar = function (judul, mundur) {
            dd.urut++;
            dd.judul.textContent = judul;
            dd.kembali.classList.toggle('hidden', !mundur);
            dd.kembali.onclick = mundur || null;
            dd.daftar.innerHTML = '';
            return dd.urut;
        };
        dd.pesan = teks => {
            const li = document.createElement('li');
            li.className = 'px-3 py-3 text-sm text-slate-500';
            li.textContent = teks;
            dd.daftar.replaceChildren(li);
        };
        dd.baris = function (teks, info, aksi) {
            const li = document.createElement('li');
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-[#542D3D] hover:bg-[#FCE7F0]';
            const kiri = document.createElement('span');
            kiri.textContent = teks;
            const kanan = document.createElement('span');
            kanan.className = 'shrink-0 text-xs font-bold text-[#C9517E]';
            kanan.textContent = `${info} ›`;
            b.append(kiri, kanan);
            b.onclick = aksi;
            li.appendChild(b);
            dd.daftar.appendChild(li);
        };
        // Muat data; hasil lama diabaikan bila layar sudah berganti
        dd.muat = async function (judul, mundur, janji, isi) {
            const no = dd.layar(judul, mundur);
            dd.pesan('Memuat...');
            try {
                const data = await janji();
                if (no !== dd.urut) return;
                dd.daftar.innerHTML = '';
                data.length ? data.forEach(isi) : dd.pesan('Belum ada data.');
            } catch (e) {
                if (no === dd.urut) dd.pesan('Gagal memuat. Tutup lalu buka lagi.');
            }
        };
        document.addEventListener('click', e => { if (!e.composedPath().includes(akar)) dd.tutup(); });
        return dd;
    }

    const wil = buatDropdown('wilayah');
    const desa = buatDropdown('desa');

    function buka(dd, isi) {
        dd.pemicu.addEventListener('click', () => {
            if (!dd.panel.classList.contains('hidden')) return dd.tutup();
            dd.panel.classList.remove('hidden');
            dd.pemicu.setAttribute('aria-expanded', 'true');
            isi();
        });
    }

    function layarKecamatan() {
        wil.layar('Pilih Kecamatan');
        kecamatans.forEach(k => wil.baris(k.nama, '', () => layarPuskesmas(k)));
    }

    function layarPuskesmas(k) {
        wil.muat(`Puskesmas di ${k.nama}`, layarKecamatan, () => ambil('puskesmas', 'kecamatan_id', k.id), p =>
            wil.baris(p.nama_puskesmas, '', () => {
                if (inPus.value !== String(p.id)) Object.keys(pilihan).forEach(x => delete pilihan[x]);
                inKec.value = k.id;
                inPus.value = p.id;
                wil.teks.textContent = `${k.nama} - ${p.nama_puskesmas}`;
                wil.tutup();
                perbarui();
            }));
    }

    function layarDesa() {
        desa.muat('Pilih Desa/Kelurahan', null, () => ambil('desa', 'puskesmas_id', inPus.value), d => {
            const n = pilihan[d.id]?.rw.size;
            desa.baris(namaDesa(d), n ? `${n} RW` : '', () => layarRw(d));
        });
    }

    function layarRw(d) {
        desa.muat(namaDesa(d), layarDesa, () => ambil('rw', 'kelurahan_desa_id', d.id), rw => {
            const li = document.createElement('li');
            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold text-[#542D3D] hover:bg-[#FCE7F0]';
            const cek = document.createElement('input');
            cek.type = 'checkbox';
            cek.className = 'h-4 w-4 accent-[#C9517E]';
            cek.checked = !!pilihan[d.id]?.rw.has(Number(rw.id));
            label.append(cek, `RW ${rw.nomor_rw}`);
            const rt = document.createElement('p');
            rt.className = 'ml-10 pb-2 text-xs text-slate-600';
            li.append(label, rt);
            desa.daftar.appendChild(li);

            async function tampilRt() {
                if (!cek.checked) return (rt.textContent = '');
                rt.textContent = 'Memuat RT...';
                try {
                    const data = await ambil('rt', 'rw_id', rw.id);
                    if (cek.checked) rt.textContent = data.length ? data.map(x => `RT ${x.nomor_rt}`).join(', ') : 'Belum ada RT.';
                } catch (e) { rt.textContent = 'Gagal memuat RT.'; }
            }

            cek.addEventListener('change', () => {
                const p = pilihan[d.id] ??= { nama: namaDesa(d), rw: new Set() };
                cek.checked ? p.rw.add(Number(rw.id)) : p.rw.delete(Number(rw.id));
                if (!p.rw.size) delete pilihan[d.id];
                tampilRt();
                perbarui();
            });
            tampilRt();
        });
    }

    function perbarui() {
        const dinamis = document.getElementById('inputDinamis');
        const ringkasan = document.getElementById('ringkasan');
        dinamis.innerHTML = '';
        ringkasan.innerHTML = '';
        const tambah = (name, value) => dinamis.appendChild(Object.assign(document.createElement('input'), { type: 'hidden', name, value }));
        const semua = Object.entries(pilihan).filter(([, p]) => p.rw.size);

        semua.forEach(([id, p], i) => {
            tambah(`desa[${i}][kelurahan_desa_id]`, id);
            p.rw.forEach(rw => tambah(`desa[${i}][rw_ids][]`, rw));
            const chip = document.createElement('span');
            chip.className = 'rounded-full bg-[#FCE7F0] px-3 py-1 text-xs font-bold text-[#542D3D]';
            chip.textContent = `${p.nama || 'Desa/Kelurahan'}: ${p.rw.size} RW`;
            ringkasan.appendChild(chip);
        });
        desa.pemicu.disabled = !inPus.value;
        desa.teks.textContent = semua.length ? `${semua.length} Desa/Kelurahan dipilih` : (inPus.value ? 'Pilih Desa/Kelurahan' : 'Pilih Puskesmas terlebih dahulu');
    }

    buka(wil, layarKecamatan);
    buka(desa, layarDesa);
    wil.pemicu.disabled = terkunci;
    wil.teks.textContent = @json($teksWilayah);
    perbarui();

    // Lengkapi nama pada ringkasan dan pilihan sebelumnya
    if (inPus.value) {
        ambil('desa', 'puskesmas_id', inPus.value).then(data => {
            data.forEach(d => { if (pilihan[d.id]) pilihan[d.id].nama = namaDesa(d); });
            perbarui();
        }).catch(() => {});
        if (!terkunci) ambil('puskesmas', 'kecamatan_id', inKec.value).then(data => {
            const p = data.find(x => String(x.id) === inPus.value);
            const k = kecamatans.find(x => String(x.id) === inKec.value);
            if (p && k) wil.teks.textContent = `${k.nama} - ${p.nama_puskesmas}`;
        }).catch(() => {});
    }

    document.getElementById('formWilayah').addEventListener('submit', e => {
        if (!inPus.value || !document.querySelector('#inputDinamis input')) {
            e.preventDefault();
            alert('Silakan pilih Puskesmas dan minimal satu RW.');
        }
    });
});
</script>
@endsection