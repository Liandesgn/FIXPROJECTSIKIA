@props(['name' => 'periode', 'value' => null, 'clearable' => false, 'hanyaScript' => false])

@if ($hanyaScript)
    {{-- Kalender untuk <input type="date" data-pink-date>, dipanggil dari layouts/app --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            const asli = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

        document.querySelectorAll('input[type="date"][data-pink-date]').forEach(function (input) {
            const wrap = document.createElement('div');
            wrap.className = 'relative' + (input.classList.contains('mt-1.5') ? ' mt-1.5' : '');
            input.parentNode.insertBefore(wrap, input);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'flex min-h-11 w-full items-center justify-between gap-2 rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 text-left text-sm font-semibold text-[#542D3D] outline-none transition hover:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

            const panel = document.createElement('div');
            panel.className = 'absolute left-0 top-full z-40 mt-2 hidden w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-[#E99AB7] bg-white p-3 shadow-xl shadow-[#C9517E]/15';

            wrap.append(btn, panel, input);
            input.className = 'pointer-events-none absolute left-0 top-0 h-px w-full opacity-0';
            input.tabIndex = -1;

            let lihat = new Date();

            function label() {
                const v = input.value;
                btn.innerHTML = '<span>' + (v ? v.split('-').reverse().join('/') : 'Pilih tanggal') + '</span><span aria-hidden="true">📅</span>';
            }

            function tombol(teks, kelas, aksi) {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = teks;
                b.className = kelas;
                b.addEventListener('click', aksi);
                return b;
            }

            function pilih(v) {
                input.value = v;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                panel.classList.add('hidden');
            }

            function gambar() {
                const th = lihat.getFullYear(), bl = lihat.getMonth();
                panel.innerHTML = '';

                const kepala = document.createElement('div');
                kepala.className = 'flex items-center justify-between rounded-lg bg-[#FCE7F0] p-1';
                const panah = 'h-8 w-8 rounded-md text-lg font-bold text-[#B83265] hover:bg-white';
                const judul = document.createElement('span');
                judul.className = 'text-sm font-bold text-[#542D3D]';
                judul.textContent = BULAN[bl] + ' ' + th;
                kepala.append(
                    tombol('‹', panah, () => { lihat = new Date(th, bl - 1, 1); gambar(); }),
                    judul,
                    tombol('›', panah, () => { lihat = new Date(th, bl + 1, 1); gambar(); })
                );

                const grid = document.createElement('div');
                grid.className = 'mt-2 grid grid-cols-7 gap-1 text-center';

                ['Sen','Sel','Rab','Kam','Jum','Sab','Min'].forEach(h => {
                    const s = document.createElement('span');
                    s.className = 'py-1 text-xs font-bold text-[#B83265]';
                    s.textContent = h;
                    grid.appendChild(s);
                });

                for (let i = 0; i < (new Date(th, bl, 1).getDay() + 6) % 7; i++) grid.appendChild(document.createElement('span'));

                for (let h = 1; h <= new Date(th, bl + 1, 0).getDate(); h++) {
                    const v = iso(new Date(th, bl, h));
                    const mati = (input.min && v < input.min) || (input.max && v > input.max);
                    const b = tombol(h, 'h-8 rounded-lg text-sm font-semibold ' + (input.value === v
                        ? 'bg-[#B83265] text-white'
                        : mati ? 'text-slate-300' : 'text-[#542D3D] hover:bg-[#FCE7F0]'), () => pilih(v));
                    b.disabled = !!mati;
                    grid.appendChild(b);
                }

                panel.append(kepala, grid);

                if (!input.required) {
                    panel.appendChild(tombol('Hapus tanggal', 'mt-2 text-xs font-bold text-[#8E2059] hover:underline', () => pilih('')));
                }
            }

            btn.addEventListener('click', function () {
                if (!panel.classList.contains('hidden')) return panel.classList.add('hidden');
                lihat = input.value ? new Date(input.value + 'T00:00') : new Date();
                gambar();
                panel.classList.remove('hidden');
            });

            input.labels.forEach(l => l.addEventListener('click', e => { e.preventDefault(); btn.click(); }));
            document.addEventListener('click', e => {
                const jalur = e.composedPath();
                if (!jalur.includes(wrap) && !Array.from(input.labels).some(l => jalur.includes(l))) panel.classList.add('hidden');
            });

            // Label ikut berubah kalau script lain mengosongkan tanggal
            Object.defineProperty(input, 'value', {
                get() { return asli.get.call(this); },
                set(v) { asli.set.call(this, v); label(); }
            });

            label();
        });
    });
    </script>
@else

@php
    $nilai  = (string) ($value ?? '');
    $tahun  = $nilai !== '' ? (int) substr($nilai, 0, 4) : now()->year;
    $kosong = $clearable ? 'Semua periode' : 'Pilih periode';
    $teks   = $nilai !== '' ? \Carbon\Carbon::createFromFormat('!Y-m', $nilai)->translatedFormat('F Y') : $kosong;
    $bulan  = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
@endphp

<div data-pp data-tahun="{{ $tahun }}" data-kosong="{{ $kosong }}" class="relative">
    <input type="hidden" name="{{ $name }}" value="{{ $nilai }}" data-pp-input>

    <button type="button" data-pp-btn aria-haspopup="dialog" aria-expanded="false"
            class="flex w-full items-center gap-2.5 rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 py-2.5 text-left text-sm font-semibold text-[#542D3D] outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
        <svg class="h-4 w-4 shrink-0 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path stroke-linecap="round" d="M8 3v4m8-4v4M3 10h18"/></svg>
        <span data-pp-text class="min-w-0 flex-1 truncate">{{ $teks }}</span>
        <svg data-pp-chevron class="h-4 w-4 shrink-0 text-[#C9517E] transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
    </button>

    <div data-pp-panel class="absolute left-0 top-full z-40 mt-2 hidden w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-[#E99AB7] bg-white p-3 shadow-xl shadow-[#C9517E]/15">
        <div class="flex items-center justify-between rounded-lg bg-[#FCE7F0] p-1">
            <button type="button" data-pp-prev aria-label="Tahun sebelumnya" class="flex h-8 w-8 items-center justify-center rounded-md text-[#C9517E] transition hover:bg-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6"/></svg>
            </button>
            <span data-pp-tahun class="text-sm font-bold text-[#542D3D]"></span>
            <button type="button" data-pp-next aria-label="Tahun berikutnya" class="flex h-8 w-8 items-center justify-center rounded-md text-[#C9517E] transition hover:bg-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
            </button>
        </div>

        <div class="mt-3 grid grid-cols-3 gap-1.5">
            @foreach ($bulan as $i => $b)
                <button type="button" data-bulan="{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}" class="rounded-lg px-2 py-2 text-sm font-semibold transition">{{ $b }}</button>
            @endforeach
        </div>

        <div class="mt-3 flex items-center justify-between border-t border-[#F7E6ED] pt-2.5 text-xs font-bold">
            @if ($clearable)
                <button type="button" data-pp-hapus class="text-slate-500 transition hover:text-[#B7436D]">Semua periode</button>
            @else
                <span></span>
            @endif
            <button type="button" data-pp-kini class="text-[#C9517E] transition hover:text-[#B7436D]">Bulan ini</button>
        </div>
    </div>
</div>

@once
    @push('scripts')
    <script>
    (function () {
        const NAMA = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const DASAR = 'rounded-lg px-2 py-2 text-sm font-semibold transition ';
        const AKTIF = 'bg-[#C9517E] text-white shadow-sm';
        const BIASA = 'text-[#542D3D] hover:bg-[#FCE7F0]';

        function init(root) {
            if (root.dataset.ppReady) return;
            root.dataset.ppReady = '1';

            const btn = root.querySelector('[data-pp-btn]');
            const panel = root.querySelector('[data-pp-panel]');
            const input = root.querySelector('[data-pp-input]');
            const teks = root.querySelector('[data-pp-text]');
            const chevron = root.querySelector('[data-pp-chevron]');
            const labelTahun = root.querySelector('[data-pp-tahun]');
            const tombol = Array.from(root.querySelectorAll('[data-bulan]'));
            let tahun = parseInt(root.dataset.tahun, 10);

            const pad = (n) => String(n).padStart(2, '0');

            function gambar() {
                labelTahun.textContent = tahun;
                tombol.forEach(function (b) {
                    const aktif = input.value === tahun + '-' + b.dataset.bulan;
                    b.className = DASAR + (aktif ? AKTIF : BIASA);
                    b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                });
            }

            function buka() {
                panel.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
                chevron.classList.add('rotate-180');
                gambar();
            }

            function tutup() {
                panel.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                chevron.classList.remove('rotate-180');
            }

            function pilih(th, bln) {
                input.value = th + '-' + pad(bln);
                teks.textContent = NAMA[bln - 1] + ' ' + th;
                tutup();
            }

            btn.addEventListener('click', function () { panel.classList.contains('hidden') ? buka() : tutup(); });
            root.querySelector('[data-pp-prev]').addEventListener('click', function () { tahun--; gambar(); });
            root.querySelector('[data-pp-next]').addEventListener('click', function () { tahun++; gambar(); });

            tombol.forEach(function (b) {
                b.addEventListener('click', function () { pilih(tahun, parseInt(b.dataset.bulan, 10)); });
            });

            root.querySelector('[data-pp-kini]').addEventListener('click', function () {
                const d = new Date();
                tahun = d.getFullYear();
                pilih(tahun, d.getMonth() + 1);
            });

            root.querySelector('[data-pp-hapus]')?.addEventListener('click', function () {
                input.value = '';
                teks.textContent = root.dataset.kosong;
                tutup();
            });

            document.addEventListener('click', function (e) { if (!root.contains(e.target)) tutup(); });
            root.addEventListener('keydown', function (e) { if (e.key === 'Escape') { tutup(); btn.focus(); } });
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-pp]').forEach(init);
        });
    })();
    </script>
    @endpush
@endonce
@endif