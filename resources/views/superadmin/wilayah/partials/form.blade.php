{{-- Isi form Wilayah Kerja (dipakai Tambah dan Edit).
     Variabel dari halaman pemanggil: $terkunci, $listKecamatan, $kecamatanId, $puskesmasId, $desaAwal, $teksWilayah, $pemicu --}}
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
        <span class="mb-1.5 block text-sm font-semibold text-[#542D3D]">
            {{ $label }} <span class="text-[#C9517E]">*</span>
            @if ($id === 'wilayah' && $terkunci)
                <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">
                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    Terkunci
                </span>
            @endif
        </span>

        <button type="button" data-pemicu class="{{ $pemicu }} {{ $id === 'wilayah' && $terkunci ? '!bg-slate-100 !text-slate-500' : '' }}" aria-expanded="false">
            <span data-teks class="min-w-0 flex-1 truncate">Pilih</span>
            <svg data-panah class="h-4 w-4 shrink-0 text-[#C9517E] transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
        </button>

        <div data-panel class="mt-2 hidden overflow-hidden rounded-xl border border-[#E99AB7] bg-white shadow-md">
            <div class="flex items-center gap-2 border-b border-[#F1D5E0] bg-[#FCE7F0] px-3 py-2">
                <button type="button" data-kembali class="hidden shrink-0 items-center gap-1 rounded-lg border border-[#E99AB7] bg-white px-2.5 py-1 text-xs font-bold text-[#C9517E] transition hover:bg-[#FFF7FA]">
                    <span aria-hidden="true">‹</span> Kembali
                </button>
                <p data-judul class="truncate text-sm font-bold text-[#542D3D]"></p>
            </div>
            <ul data-daftar class="max-h-80 space-y-1 overflow-y-auto p-1.5"></ul>
        </div>
    </div>
@endforeach

{{-- Hasil pilihan (muncul setelah dropdown ditutup) --}}
<div id="ringkasanWrap" class="hidden rounded-xl border border-[#F1D5E0] bg-[#FFF7FA] p-3">
    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-[#B7436D]">Wilayah terpilih</p>
    <div id="ringkasan" class="flex flex-col gap-2"></div>
</div>

<div id="inputDinamis"></div>
<input type="hidden" name="kecamatan_id" id="inputKecamatan" value="{{ $kecamatanId }}">
<input type="hidden" name="puskesmas_id" id="inputPuskesmas" value="{{ $puskesmasId }}">

<x-form-actions :cancel="route('superadmin.wilayah-kerja.index')" />

@push('scripts')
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
    const pilihan = {}; // { idDesa: { nama, rw: Set, rwNama: {id: nomor} } }
    const simpanan = {};

    Object.values(@json($desaAwal)).forEach(d => {
        const p = pilihan[d.kelurahan_desa_id] ??= { nama: '', rw: new Set(), rwNama: {} };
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

    const el = (tag, kelas, teks) => {
        const e = document.createElement(tag);
        if (kelas) e.className = kelas;
        if (teks !== undefined) e.textContent = teks;
        return e;
    };

    function buatDropdown(id) {
        const akar = document.querySelector(`[data-dd="${id}"]`);
        const q = s => akar.querySelector(`[data-${s}]`);
        const dd = { akar, pemicu: q('pemicu'), teks: q('teks'), panah: q('panah'), panel: q('panel'), kembali: q('kembali'), judul: q('judul'), daftar: q('daftar'), urut: 0 };

        dd.tutup = () => {
            dd.panel.classList.add('hidden');
            dd.pemicu.setAttribute('aria-expanded', 'false');
            dd.panah.classList.remove('rotate-180');
        };
        dd.layar = function (judul, mundur) {
            dd.urut++;
            dd.judul.textContent = judul;
            dd.kembali.classList.toggle('hidden', !mundur);
            dd.kembali.classList.toggle('inline-flex', !!mundur);
            dd.kembali.onclick = mundur || null;
            dd.daftar.innerHTML = '';
            return dd.urut;
        };
        dd.pesan = teks => dd.daftar.replaceChildren(el('li', 'px-3 py-3 text-sm text-slate-500', teks));
        dd.baris = function (teks, info, aksi, aktif) {
            const li = el('li');
            const b = el('button', 'flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left text-sm text-[#542D3D] transition hover:bg-[#FCE7F0] ' + (aktif ? 'bg-[#FCE7F0] font-bold' : 'font-medium'));
            b.type = 'button';
            b.append(el('span', '', teks), el('span', 'shrink-0 text-xs font-bold text-[#C9517E]', aktif ? '✓' : `${info} ›`.trim()));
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
            dd.panah.classList.add('rotate-180');
            isi();
        });
    }

    /* ---------- Kecamatan -> Puskesmas ---------- */
    function layarKecamatan() {
        wil.layar('Pilih Kecamatan');
        kecamatans.forEach(k => wil.baris(k.nama, '', () => layarPuskesmas(k), String(k.id) === inKec.value));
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
            }, String(p.id) === inPus.value));
    }

    // Jika sudah memilih, langsung tampil daftar Puskesmas dengan tombol Kembali
    function layarAwalWilayah() {
        const k = kecamatans.find(x => String(x.id) === inKec.value);
        k && inPus.value ? layarPuskesmas(k) : layarKecamatan();
    }

    /* ---------- Desa/Kelurahan -> RW (bisa dilipat) ---------- */
    function layarDesa() {
        desa.muat('Pilih Desa/Kelurahan', desa.tutup, () => ambil('desa', 'puskesmas_id', inPus.value), d => {
            const li = el('li', 'overflow-hidden rounded-lg border border-transparent transition');
            const kepala = el('div', 'flex items-center gap-1 pr-1');

            const label = el('label', 'flex min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-lg px-2 py-2.5 text-sm font-semibold text-[#542D3D] hover:bg-[#FCE7F0]');
            const cekDesa = el('input'); cekDesa.type = 'checkbox'; cekDesa.className = 'h-4 w-4 shrink-0 accent-[#C9517E]'; cekDesa.checked = !!pilihan[d.id];
            label.append(cekDesa, el('span', 'min-w-0 truncate', namaDesa(d)));

            const lencana = el('span', 'hidden shrink-0 rounded-full bg-[#FCE7F0] px-2 py-0.5 text-[11px] font-bold text-[#B7436D]');
            const lipat = el('button', 'hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9517E]');
            lipat.type = 'button';
            lipat.setAttribute('aria-label', 'Tampilkan atau sembunyikan RW');
            lipat.innerHTML = '<svg class="h-4 w-4 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';

            kepala.append(label, lencana, lipat);

            const kotakRw = el('div', 'hidden border-t border-[#F7E6ED] bg-[#FFF7FA] px-2 py-2');
            li.append(kepala, kotakRw);
            desa.daftar.appendChild(li);

            let sudahDimuat = false;
            let daftarCek = [];

            function segarkanKepala() {
                const p = pilihan[d.id];
                li.classList.toggle('border-[#E99AB7]', !!p);
                li.classList.toggle('bg-white', !!p);
                lipat.classList.toggle('hidden', !p);
                lipat.classList.toggle('inline-flex', !!p);
                lencana.classList.toggle('hidden', !p);
                lencana.textContent = p ? `${p.rw.size} RW` : '';
                lipat.firstElementChild.classList.toggle('rotate-180', !kotakRw.classList.contains('hidden'));
            }

            function atur(terbuka) {
                kotakRw.classList.toggle('hidden', !terbuka);
                segarkanKepala();
                if (terbuka && !sudahDimuat) muatRw();
            }

            async function muatRw() {
                sudahDimuat = true;
                kotakRw.replaceChildren(el('p', 'px-2 py-1 text-xs text-slate-500', 'Memuat RW...'));
                try {
                    const dataRw = await ambil('rw', 'kelurahan_desa_id', d.id);
                    const p = pilihan[d.id];
                    if (!p) return;
                    kotakRw.innerHTML = '';

                    if (!dataRw.length) {
                        kotakRw.appendChild(el('p', 'px-2 py-1 text-xs text-slate-500', 'Belum ada RW.'));
                        return;
                    }

                    const bar = el('div', 'mb-1 flex items-center justify-between px-2');
                    bar.appendChild(el('p', 'text-xs font-semibold text-[#C9517E]', 'Pilih RW'));
                    const semua = el('button', 'text-xs font-bold text-[#B7436D] underline-offset-2 hover:underline', '');
                    semua.type = 'button';
                    bar.appendChild(semua);
                    kotakRw.appendChild(bar);

                    const grid = el('div', 'grid gap-1 sm:grid-cols-2');
                    kotakRw.appendChild(grid);

                    daftarCek = [];

                    function labelSemua() {
                        semua.textContent = dataRw.every(r => p.rw.has(Number(r.id))) ? 'Batalkan semua' : 'Pilih semua';
                    }

                    async function tampilRt(rw, cek, rt) {
                        if (!cek.checked) { rt.textContent = ''; return; }
                        rt.textContent = 'Memuat RT...';
                        try {
                            const dataRt = await ambil('rt', 'rw_id', rw.id);
                            if (cek.checked) rt.textContent = dataRt.length ? dataRt.map(x => `RT ${x.nomor_rt}`).join(', ') : 'Belum ada RT.';
                        } catch (e) { rt.textContent = 'Gagal memuat RT.'; }
                    }

                    dataRw.forEach(rw => {
                        p.rwNama[rw.id] = rw.nomor_rw;

                        const kotak = el('div', 'rounded-lg px-1');
                        const labelRw = el('label', 'flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm font-medium text-[#542D3D] hover:bg-[#FCE7F0]');
                        const cek = el('input'); cek.type = 'checkbox'; cek.className = 'h-4 w-4 accent-[#C9517E]'; cek.checked = p.rw.has(Number(rw.id));
                        labelRw.append(cek, el('span', '', `RW ${rw.nomor_rw}`));
                        const rt = el('p', 'ml-8 pb-1 text-xs text-slate-500');
                        kotak.append(labelRw, rt);
                        grid.appendChild(kotak);
                        daftarCek.push({ cek, rw, rt });

                        cek.addEventListener('change', () => {
                            cek.checked ? p.rw.add(Number(rw.id)) : p.rw.delete(Number(rw.id));
                            tampilRt(rw, cek, rt);
                            labelSemua();
                            segarkanKepala();
                            perbarui();
                        });
                        tampilRt(rw, cek, rt);
                    });

                    semua.addEventListener('click', () => {
                        const pilihSemua = !dataRw.every(r => p.rw.has(Number(r.id)));
                        daftarCek.forEach(({ cek, rw, rt }) => {
                            cek.checked = pilihSemua;
                            pilihSemua ? p.rw.add(Number(rw.id)) : p.rw.delete(Number(rw.id));
                            tampilRt(rw, cek, rt);
                        });
                        labelSemua();
                        segarkanKepala();
                        perbarui();
                    });

                    labelSemua();
                    segarkanKepala();
                    perbarui();
                } catch (e) {
                    sudahDimuat = false;
                    kotakRw.replaceChildren(el('p', 'px-2 py-1 text-xs text-red-500', 'Gagal memuat daftar RW.'));
                }
            }

            cekDesa.addEventListener('change', () => {
                if (cekDesa.checked) {
                    pilihan[d.id] ??= { nama: namaDesa(d), rw: new Set(), rwNama: {} };
                    pilihan[d.id].nama = namaDesa(d);
                    atur(true);
                } else {
                    delete pilihan[d.id];
                    sudahDimuat = false;
                    kotakRw.replaceChildren();
                    atur(false);
                }
                perbarui();
            });

            lipat.addEventListener('click', () => atur(kotakRw.classList.contains('hidden')));

            segarkanKepala(); // desa yang sudah terpilih tampil terlipat, lengkap dengan jumlah RW
        });
    }

    /* ---------- Ringkasan hasil pilihan ---------- */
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

            const nomor = [...p.rw].map(r => p.rwNama[r]).filter(v => v !== undefined)
                .sort((a, b) => Number(a) - Number(b)).map(n => `RW ${n}`);

            const baris = el('div', 'flex flex-wrap items-center gap-1.5 rounded-lg border border-[#F1D5E0] bg-white px-3 py-2');
            baris.append(
                el('span', 'text-sm font-bold text-[#542D3D]', p.nama || 'Desa/Kelurahan'),
                el('span', 'rounded-full bg-[#C9517E] px-2 py-0.5 text-[11px] font-bold text-white', `${p.rw.size} RW`)
            );
            (nomor.length === p.rw.size ? nomor : []).forEach(n => baris.appendChild(el('span', 'rounded-full bg-[#FCE7F0] px-2 py-0.5 text-[11px] font-bold text-[#B7436D]', n)));
            ringkasan.appendChild(baris);
        });

        document.getElementById('ringkasanWrap').classList.toggle('hidden', semua.length === 0);
        desa.pemicu.disabled = !inPus.value;
        desa.teks.textContent = semua.length ? `${semua.length} Desa/Kelurahan dipilih` : (inPus.value ? 'Pilih Desa/Kelurahan' : 'Pilih Puskesmas terlebih dahulu');
    }

    buka(wil, layarAwalWilayah);
    buka(desa, layarDesa);
    wil.pemicu.disabled = terkunci;
    wil.teks.textContent = @json($teksWilayah);
    perbarui();

    // Lengkapi nama desa dan nomor RW untuk pilihan yang sudah ada (mode edit / setelah validasi gagal)
    if (inPus.value) {
        ambil('desa', 'puskesmas_id', inPus.value).then(data => {
            data.forEach(d => { if (pilihan[d.id]) pilihan[d.id].nama = namaDesa(d); });
            perbarui();
            Object.keys(pilihan).forEach(id => {
                ambil('rw', 'kelurahan_desa_id', id).then(rws => {
                    if (!pilihan[id]) return;
                    rws.forEach(r => { pilihan[id].rwNama[r.id] = r.nomor_rw; });
                    perbarui();
                }).catch(() => {});
            });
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
            const pesan = 'Silakan pilih Puskesmas dan minimal satu RW.';
            if (window.SikiaSwal) {
                SikiaSwal.fire({ icon: 'error', iconColor: '#DC2626', title: 'Data belum lengkap', text: pesan, confirmButtonText: 'Kembali' });
            } else {
                alert(pesan);
            }
        }
    });
});
</script>
@endpush