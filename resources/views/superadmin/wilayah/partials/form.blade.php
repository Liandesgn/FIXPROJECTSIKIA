@php
    $isTemplate = $isTemplate ?? false;
    $multi = $multi ?? false;
    $index = $index ?? 0;
    $wilayah = $wilayah ?? null;

    $fieldName = function ($name) use ($multi, $index) {
        return $multi
            ? "wilayah[$index][$name]"
            : $name;
    };
@endphp

{{-- Parameter: $kecamatans, $wilayah (opsional), $multi, $index --}}

@php
    $wilayah = $wilayah ?? null;
    $multi = $multi ?? false;
    $isTemplate = $isTemplate ?? false;

    $fieldName = function ($name) use ($multi, $index) {
        return $multi
            ? "wilayah[$index][$name]"
            : $name;
    };

    $oldValue = function ($name) use ($multi, $index, $wilayah, $isTemplate) {
        if ($isTemplate) {
            return '';
        }

        return old(
            $multi ? "wilayah.$index.$name" : $name,
            $wilayah?->{$name} ?? ''
        );
    };

    $relasi = function ($nama) use ($wilayah) {
        if (!$wilayah) return null;

        if ($wilayah->relationLoaded($nama)) {
            return $wilayah->getRelation($nama);
        }

        return method_exists($wilayah, $nama)
            ? $wilayah->{$nama}()->first()
            : null;
    };

    $pilihan = [
        'kecamatan_id' => $oldValue('kecamatan_id')
            ?: ($relasi('kecamatan')?->id ?? $relasi('puskesmas')?->kecamatan_id ?? ''),

        'puskesmas_id' => $oldValue('puskesmas_id'),
        'kelurahan_desa_id' => $oldValue('kelurahan_desa_id'),
        'rw_id' => $oldValue('rw_id'),
    ];

    $pilihan = array_map(
        fn ($v) => $v === null ? '' : (string) $v,
        $pilihan
    );

    $listKecamatan = collect($kecamatans ?? []);

    if (
        $listKecamatan->isEmpty()
        && $wilayah
        && ($kecamatanSaatIni = $relasi('kecamatan'))
    ) {
        $listKecamatan = collect([$kecamatanSaatIni]);
    }

    $ddId = 'wilayah_drill_' . $index;

    $ddLevels = [
        [
            'title' => 'Pilih Kecamatan',
            'items' => $listKecamatan->map(fn ($k) => [
                'value' => (string) $k->id,
                'label' => $k->nama_kecamatan,
                'parent' => '',
            ])->values()->all(),
        ],
        [
            'title' => 'Pilih Puskesmas',
            'url' => route('superadmin.wilayah-kerja.dropdown.puskesmas'),
            'param' => 'kecamatan_id',
            'map' => ['value' => 'id', 'label' => 'nama_puskesmas'],
        ],
        [
            'title' => 'Pilih Kelurahan / Desa',
            'url' => route('superadmin.wilayah-kerja.dropdown.kelurahan-desa'),
            'param' => 'puskesmas_id',
            'map' => ['value' => 'id', 'label' => 'nama_kelurahan_desa'],
        ],
        [
            'title' => 'Pilih RW',
            'url' => route('superadmin.wilayah-kerja.dropdown.rw'),
            'param' => 'kelurahan_desa_id',
            'map' => [
                'value' => 'id',
                'label' => 'nomor_rw',
                'prefix' => 'RW ',
            ],
        ],
    ];

    $ddHidden = [
        ['name' => $fieldName('kecamatan_id'), 'level' => 0, 'value' => $pilihan['kecamatan_id']],
        ['name' => $fieldName('puskesmas_id'), 'level' => 1, 'value' => $pilihan['puskesmas_id']],
        ['name' => $fieldName('kelurahan_desa_id'), 'level' => 2, 'value' => $pilihan['kelurahan_desa_id']],
        ['name' => $fieldName('rw_id'), 'level' => 3, 'value' => $pilihan['rw_id']],
    ];

    $ddSelected = array_values($pilihan);
@endphp

@include('partials.dropdown-bertingkat', [
    'ddId' => $ddId,
    'ddLabel' => 'Wilayah',
    'ddPlaceholder' => 'Pilih Kecamatan',
    'ddLevels' => $ddLevels,
    'ddHidden' => $ddHidden,
    'ddSelected' => $ddSelected,
    'ddRequired' => false,
    'ddHint' => 'Pilih berurutan: Kecamatan, Puskesmas, Kelurahan/Desa, lalu RW.',
])

<div class="mt-3 overflow-hidden rounded-xl border border-[#E99AB7] bg-white shadow-sm"
     data-rt-container>

    <div class="flex items-center justify-between gap-3 border-b border-[#F1D5E0] bg-[#FCE7F0] px-3 py-2">
        <p data-pesan-rt class="text-sm font-bold text-[#542D3D]">
            Pilih RW terlebih dahulu.
        </p>

        <span data-jumlah-rt
              class="hidden shrink-0 rounded-full bg-white px-3 py-0.5 text-xs font-bold text-[#C9517E] ring-1 ring-[#E99AB7]">
        </span>
    </div>

    <ul data-daftar-rt
        class="grid grid-cols-2 gap-1.5 p-1.5 sm:grid-cols-3 lg:grid-cols-5">

        <li class="col-span-full px-3 py-3 text-sm text-slate-500">
            Daftar RT akan muncul setelah RW dipilih.
        </li>

    </ul>
</div>

@once
    @push('scripts')
        <script>
        (function () {
            const urlRt = @json(route('superadmin.wilayah-kerja.dropdown.rt'));

            // Mencegah pemasangan event listener berulang.
            const kartuSudahDiinisialisasi = new WeakSet();

            function initRt(card) {
                if (!card || kartuSudahDiinisialisasi.has(card)) {
                    return;
                }

                const rwInput = card.querySelector('[data-drill-hidden$="[rw_id]"]');
                const pesan = card.querySelector('[data-pesan-rt]');
                const daftar = card.querySelector('[data-daftar-rt]');
                const jumlah = card.querySelector('[data-jumlah-rt]');

                if (!rwInput || !pesan || !daftar || !jumlah) {
                    return;
                }

                kartuSudahDiinisialisasi.add(card);

                let requestAktif = 0;

                function kosong(teks) {
                    daftar.innerHTML = '';

                    const li = document.createElement('li');
                    li.className = 'col-span-full px-3 py-3 text-sm text-slate-500';
                    li.textContent = teks;

                    daftar.appendChild(li);
                }

                async function tampilkanRt() {
                    const rwId = rwInput.value;
                    const requestIni = ++requestAktif;

                    jumlah.classList.add('hidden');
                    jumlah.textContent = '';

                    if (!rwId) {
                        pesan.textContent = 'Pilih RW terlebih dahulu.';
                        kosong('Daftar RT akan muncul setelah RW dipilih.');
                        return;
                    }

                    pesan.textContent = 'Memuat daftar RT...';
                    kosong('Memuat daftar RT...');

                    try {
                        const response = await fetch(
                            `${urlRt}?rw_id=${encodeURIComponent(rwId)}`,
                            {
                                headers: {
                                    Accept: 'application/json'
                                }
                            }
                        );

                        if (!response.ok) {
                            throw new Error('Gagal memuat RT');
                        }

                        const data = await response.json();

                        // Abaikan hasil permintaan lama.
                        if (requestIni !== requestAktif) {
                            return;
                        }

                        if (!Array.isArray(data) || data.length === 0) {
                            pesan.textContent = 'RT dalam RW ini';
                            kosong('Belum ada RT yang terdaftar.');
                            return;
                        }

                        pesan.textContent = 'RT dalam RW ini';
                        jumlah.textContent = `${data.length} RT`;
                        jumlah.classList.remove('hidden');

                        daftar.innerHTML = '';

                        data.forEach(function (rt) {
                            const li = document.createElement('li');

                            li.className = 'flex items-center gap-2 rounded-lg bg-[#FCE7F0]/60 px-3 py-2 text-sm font-semibold text-[#542D3D]';

                            const span = document.createElement('span');
                            span.textContent = '✓ RT ' + rt.nomor_rt;

                            li.appendChild(span);
                            daftar.appendChild(li);
                        });

                    } catch (error) {
                        if (requestIni !== requestAktif) {
                            return;
                        }

                        pesan.textContent = 'RT dalam RW ini';
                        kosong('Daftar RT tidak dapat dimuat.');
                    }
                }

                // Ketika RW berubah, muat ulang daftar RT.
                rwInput.addEventListener('change', tampilkanRt);

                // Muat RT jika nilai RW sudah tersedia.
                if (rwInput.value) {
                    tampilkanRt();
                }
            }

            // Fungsi ini dapat dipanggil untuk kartu baru.
            window.SikiaInitRt = function (scope) {
                const container = scope || document;

                if (container.matches && container.matches('[data-wilayah-card]')) {
                    initRt(container);
                }

                if (container.querySelectorAll) {
                    container.querySelectorAll('[data-wilayah-card]').forEach(initRt);
                }
            };

            // Inisialisasi kartu yang sudah ada.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    window.SikiaInitRt(document);
                });
            } else {
                window.SikiaInitRt(document);
            }
        })();
        </script>
    @endpush
@endonce
