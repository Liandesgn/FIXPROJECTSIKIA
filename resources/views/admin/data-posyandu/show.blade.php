@extends('layouts.app')

@section('title', 'Detail Posyandu')

@section('content')
@php
    $base = $base ?? 'admin';

    $ambil = function ($baris, array $kolom) {
        $atribut = method_exists($baris, 'getAttributes')
            ? $baris->getAttributes()
            : (array) $baris;

        foreach ($kolom as $k) {
            if (
                array_key_exists($k, $atribut) &&
                $atribut[$k] !== null &&
                $atribut[$k] !== ''
            ) {
                return $atribut[$k];
            }
        }

        return null;
    };

    $angka = fn ($v) => ($v === null || $v === '')
        ? '-'
        : number_format((float) $v, 1, ',', '.');

    $umurBulan = function ($baris) use ($ambil, $kegiatan) {
        $lahir = $ambil($baris, ['tgl_lahir', 'tanggal_lahir']);

        if (! $lahir || ! $kegiatan->tanggal) {
            return '-';
        }

        return (int) floor(
            abs(\Carbon\Carbon::parse($lahir)->diffInMonths($kegiatan->tanggal))
        ) . ' bln';
    };

    $info = [
        'Tanggal' => $kegiatan->tanggal?->format('d/m/Y'),
        'Waktu' => $kegiatan->waktu
            ? substr($kegiatan->waktu, 0, 5) . ' WIB'
            : null,
        'Lokasi' => $kegiatan->lokasi,
        'Wilayah' => $kegiatan->wilayah?->nama_wilayah,
    ];

    $perHalaman = 10;

    // Gaya kartu sama dengan halaman detail lain
    $kartu = 'overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#E99AB7] hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none';

    $btnAksi = 'inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg bg-[#E99AB7] px-3 text-xs font-bold text-[#542D3D] shadow-sm transition hover:bg-[#DD87A8] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40';
@endphp

<div class="mx-auto w-full max-w-5xl space-y-5">

    {{-- Judul --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Detail Posyandu
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-700">
                Data Master / Detail Posyandu
            </p>
        </div>

        <a href="{{ route($base . '.data-posyandu.index') }}"
           class="inline-flex justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-5 py-2.5 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 active:scale-[0.98]">
            Kembali
        </a>
    </div>

    {{-- Informasi kegiatan --}}
    <section class="{{ $kartu }} p-5">
        <h2 class="text-lg font-bold text-[#542D3D]">
            {{ $kegiatan->jenis_kegiatan ?? 'Kegiatan Posyandu' }}
        </h2>

        <dl class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($info as $label => $nilai)
                <div class="min-w-0">
                    <dt class="text-xs font-semibold text-slate-600">
                        {{ $label }}
                    </dt>
                    <dd class="mt-1 break-words text-sm font-bold text-[#542D3D]">
                        {{ $nilai ?: '-' }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Anak yang diperiksa (paginasi 10 baris) --}}
    <section data-pager data-per-page="{{ $perHalaman }}" class="{{ $kartu }}">
        <div class="flex flex-col gap-3 border-b border-[#F1D5E0] bg-gradient-to-r from-[#FCE7F0] to-[#FFF7FA] px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-base font-bold text-[#542D3D]">
                Anak yang Diperiksa
            </h2>

            @if ($tersedia)
                <div class="relative sm:w-72">
                    <label for="cariAnak" class="sr-only">
                        Cari nama anak
                    </label>

                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#C9517E]"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>

                    <input id="cariAnak"
                           data-cari-anak
                           type="search"
                           autocomplete="off"
                           placeholder="Cari nama anak"
                           class="w-full rounded-xl border-2 border-[#C9517E]/60 bg-white py-2 pl-10 pr-3 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
                </div>
            @endif
        </div>

        @if (! $tersedia)
            <p class="py-10 text-center text-sm font-medium text-slate-500">
                Data pemeriksaan belum tersedia.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left">
                    <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3">No</th>
                            <th class="whitespace-nowrap px-4 py-3">Nama Anak</th>
                            <th class="whitespace-nowrap px-4 py-3">Umur</th>
                            <th class="whitespace-nowrap px-4 py-3">BB (kg)</th>
                            <th class="whitespace-nowrap px-4 py-3">TB (cm)</th>
                            <th class="whitespace-nowrap px-4 py-3">LK (cm)</th>
                            <th class="whitespace-nowrap px-4 py-3">Status</th>
                            <th class="whitespace-nowrap px-4 py-3">Imunisasi / Vitamin</th>
                            <th class="whitespace-nowrap px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#F7E6ED]">
                        @forelse ($pemeriksaan as $p)
                            @php
                                $st = (string) ($p->status_kesehatan ?? '');

                                $label = $st === ''
                                    ? '-'
                                    : ($st === 'normal' ? 'Normal' : 'Perlu Perhatian');

                                $warna = $st === ''
                                    ? 'bg-slate-100 text-slate-600'
                                    : ($st === 'normal'
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-amber-100 text-amber-700');
                            @endphp

                            <tr data-row
                                data-nama="{{ mb_strtolower((string) $p->nama_anak) }}"
                                class="transition-colors hover:bg-[#FCE7F0]/50">

                                <td class="px-4 py-3.5 text-sm font-semibold text-slate-700">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="text-sm font-bold text-[#542D3D]">
                                        {{ $p->nama_anak }}
                                    </p>

                                    @if (! empty($p->nik_anak))
                                        <p class="text-xs text-slate-600">
                                            NIK {{ $p->nik_anak }}
                                        </p>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-sm text-slate-800">
                                    {{ $umurBulan($p) }}
                                </td>

                                <td class="px-4 py-3.5 text-sm text-slate-800">
                                    {{ $angka($p->berat_badan ?? null) }}
                                </td>

                                <td class="px-4 py-3.5 text-sm text-slate-800">
                                    {{ $angka($p->tinggi_badan ?? null) }}
                                </td>

                                <td class="px-4 py-3.5 text-sm text-slate-800">
                                    {{ $angka($ambil($p, ['lingkar_kepala', 'lk'])) }}
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $warna }}">
                                        {{ $label }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 text-sm text-slate-800">
                                    {{ $ambil($p, ['imunisasi', 'vitamin', 'imunisasi_vitamin']) ?? '-' }}
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    @if (! empty($p->pemeriksaan_id))
                                        <a href="{{route($base . '.data-posyandu.pemeriksaan.edit', [
                                                'kegiatan' => $kegiatan->id,
                                                'anak' => $p->anak_id,
                                                'pemeriksaan' => $p->pemeriksaan_id,
                                            ])
                                           class="{{ $btnAksi }}">
                                            Edit
                                        </a>
                                    @else
                                        <a href="{{ route($base . '.data-posyandu.pemeriksaan.create', [
                                                'kegiatan' => $kegiatan->id,
                                                'anak' => $p->anak_id,
                                            ])
                                           class="{{ $btnAksi }}">
                                            Input
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-12 text-center">
                                    <p class="font-bold text-[#542D3D]">
                                        Belum ada anak yang diperiksa pada kegiatan ini.
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                        {{-- Hasil pencarian kosong --}}
                        <tr data-pager-empty class="hidden">
                            <td colspan="9" class="px-5 py-12 text-center">
                                <p class="font-bold text-[#542D3D]">
                                    Data tidak ditemukan.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col items-center justify-between gap-3 border-t border-[#F1D5E0] bg-white px-4 py-3 sm:flex-row">
                <p data-pager-info class="text-xs font-medium text-slate-600"></p>
                <div data-pager-nav class="inline-flex items-center gap-1"></div>
            </div>
        @endif
    </section>

</div>
@endsection

@push('scripts')
<script>
    // Pencarian nama + paginasi 10 baris (sisi tampilan saja).
    (function () {
        var BTN = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30';
        var BTN_ON = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm';
        var BTN_OFF = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';

        function tombol(teks, kelas, aksi, label) {
            var el = document.createElement(aksi ? 'button' : 'span');
            el.className = kelas;
            el.textContent = teks;
            if (label) el.setAttribute('aria-label', label);
            if (aksi) { el.type = 'button'; el.addEventListener('click', aksi); }
            else if (kelas === BTN_OFF) { el.setAttribute('aria-disabled', 'true'); }
            return el;
        }

        function mulai(box) {
            var per    = parseInt(box.dataset.perPage || '10', 10);
            var rows   = [].slice.call(box.querySelectorAll('[data-row]'));
            var info   = box.querySelector('[data-pager-info]');
            var nav    = box.querySelector('[data-pager-nav]');
            var kosong = box.querySelector('[data-pager-empty]');
            var cari   = box.querySelector('[data-cari-anak]');
            var state  = { page: 1, kata: '' };

            function gambar() {
                var daftar = rows.filter(function (r) {
                    return state.kata === '' || (r.dataset.nama || '').indexOf(state.kata) === 0;
                });

                var total = daftar.length;
                var halaman = Math.max(1, Math.ceil(total / per));
                if (state.page > halaman) state.page = halaman;

                var awal = (state.page - 1) * per;
                var akhir = Math.min(awal + per, total);

                rows.forEach(function (r) { r.classList.add('hidden'); });
                daftar.slice(awal, akhir).forEach(function (r) { r.classList.remove('hidden'); });

                if (kosong) kosong.classList.toggle('hidden', total > 0 || rows.length === 0);
                if (info) info.textContent = total ? 'Menampilkan ' + (awal + 1) + '–' + akhir + ' dari ' + total + ' data' : 'Tidak ada data';
                if (!nav) return;

                nav.innerHTML = '';
                if (halaman <= 1) return;

                var ke = function (p) { return function () { state.page = p; gambar(); }; };

                nav.appendChild(state.page === 1
                    ? tombol('‹', BTN_OFF)
                    : tombol('‹', BTN + ' text-lg text-[#C9517E]', ke(state.page - 1), 'Halaman sebelumnya'));

                var dari = Math.max(state.page - 1, 1);
                var sampai = Math.min(state.page + 1, halaman);

                if (dari > 1) {
                    nav.appendChild(tombol('1', BTN, ke(1)));
                    if (dari > 2) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                }
                for (var i = dari; i <= sampai; i++) {
                    nav.appendChild(i === state.page ? tombol(String(i), BTN_ON) : tombol(String(i), BTN, ke(i)));
                }
                if (sampai < halaman) {
                    if (sampai < halaman - 1) nav.appendChild(tombol('…', 'px-1 text-slate-400'));
                    nav.appendChild(tombol(String(halaman), BTN, ke(halaman)));
                }

                nav.appendChild(state.page === halaman
                    ? tombol('›', BTN_OFF)
                    : tombol('›', BTN + ' text-lg text-[#C9517E]', ke(state.page + 1), 'Halaman berikutnya'));
            }

            if (cari) {
                cari.addEventListener('input', function () {
                    state.kata = cari.value.trim().toLowerCase();
                    state.page = 1;
                    gambar();
                });
            }

            gambar();
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-pager]').forEach(mulai);
        });
    })();
</script>
@endpush