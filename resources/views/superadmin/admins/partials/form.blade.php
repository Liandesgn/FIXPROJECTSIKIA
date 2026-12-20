
@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $errorClass = 'mt-1 text-xs font-medium text-red-600';

    $akun = $user?->bidan ?? $user?->kader;
    $wilayahTerpilih = old('wilayah_kerja_id', $akun?->wilayah_kerja_id ?? '');

    $listWilayah = collect($wilayahs ?? []);

    // Membuat nama Desa/Kelurahan.
    $labelKelurahan = function ($kd) {
        $nama = trim((string) $kd->nama_kelurahan_desa);
        $jenis = ucfirst(trim((string) $kd->jenis));

        if (
            $jenis === '' ||
            \Illuminate\Support\Str::startsWith(
                \Illuminate\Support\Str::lower($nama),
                \Illuminate\Support\Str::lower($jenis)
            )
        ) {
            return $nama;
        }

        return $jenis . ' ' . $nama;
    };

    // Daftar Desa/Kelurahan tanpa nama yang berulang.
    $itemsDesa = $listWilayah
        ->filter(fn ($w) => $w->kelurahanDesa)
        ->unique('kelurahan_desa_id')
        ->map(function ($w) use ($labelKelurahan) {
            return [
                'value' => (string) $w->kelurahan_desa_id,
                'label' => $labelKelurahan($w->kelurahanDesa),
            ];
        })
        ->sortBy('label')
        ->values()
        ->all();

    // Daftar RW dan RT yang dinaungi Puskesmas Admin.
    $itemsRw = $listWilayah
        ->filter(fn ($w) => $w->rw)
        ->map(function ($w) {
            $nomorRw = str_pad(
                (string) $w->rw->nomor_rw,
                3,
                '0',
                STR_PAD_LEFT
            );

            $daftarRt = $w->rw->rt
                ->sortBy('nomor_rt')
                ->map(function ($rt) {
                    return 'RT ' . str_pad(
                        (string) $rt->nomor_rt,
                        3,
                        '0',
                        STR_PAD_LEFT
                    );
                })
                ->implode(', ');

            return [
                // Nilai yang disimpan tetap ID WilayahKerja.
                'value' => (string) $w->id,
                'label' => 'RW ' . $nomorRw . ' — ' . ($daftarRt ?: 'Belum ada RT'),
                'parent' => (string) $w->kelurahan_desa_id,
            ];
        })
        ->sortBy('label')
        ->values()
        ->all();

    // Mengambil Desa/Kelurahan dari RW yang sudah dipilih.
    $wilayahSaatIni = $listWilayah->firstWhere('id', $wilayahTerpilih);

    $desaTerpilih = old(
        'kelurahan_desa_id',
        $wilayahSaatIni?->kelurahan_desa_id ?? ''
    );
@endphp


<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

    {{-- Nama --}}
    <div>
        <label for="name" class="{{ $labelClass }}">
            Nama <span class="text-[#C9517E]">*</span>
        </label>

        <input
            id="name"
            name="name"
            type="text"
            required
            maxlength="255"
            placeholder="Nama akun"
            value="{{ old('name', $admin?->user?->name ?? '') }}"
            class="{{ $fieldClass }}"
        >

        @error('name')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror

        <p class="{{ $hintClass }}">
            Nama hanya boleh menggunakan huruf dan spasi.
        </p>
    </div>

    {{-- Email --}}
    <div>
        <label for="email" class="{{ $labelClass }}">
            Email <span class="text-[#C9517E]">*</span>
        </label>

        <input
            id="email"
            name="email"
            type="email"
            required
            maxlength="255"
            placeholder="nama@gmail.com"
            value="{{ old('email', $admin?->user?->email ?? '') }}"
            class="{{ $fieldClass }}"
        >

        @error('email')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Password --}}
    <div>
        <label for="password" class="{{ $labelClass }}">
            Password
            @unless ($isEdit)
                <span class="text-[#C9517E]">*</span>
            @else
                <span class="font-normal text-slate-500">
                    (kosongkan jika tidak diubah)
                </span>
            @endunless
        </label>

        <div class="relative mt-1.5">
            <input
                id="password"
                name="password"
                type="password"
                {{ $isEdit ? '' : 'required' }}
                minlength="8"
                maxlength="8"
                autocomplete="new-password"
                placeholder="Masukkan tepat 8 karakter"
                class="{{ $pwdClass }} pr-12"
            >

            <button
                type="button"
                data-toggle-password
                aria-label="Tampilkan password"
                aria-pressed="false"
                class="absolute inset-y-0 right-0 flex items-center px-3.5 text-gray-500 transition hover:text-[#C9517E] focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#C9517E]"
            >
                <svg
                    class="h-5 w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
        </div>

        @error('password')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror

        <p class="{{ $hintClass }}">
            Password harus tepat 8 karakter.
        </p>
    </div>

    {{-- Nomor HP --}}
    <div>
        <label for="phone" class="{{ $labelClass }}">
            Nomor HP <span class="text-[#C9517E]">*</span>
        </label>

        <input
            id="phone"
            name="phone"
            type="tel"
            required
            minlength="10"
            maxlength="13"
            inputmode="numeric"
            pattern="[0-9]{10,13}"
            placeholder="08xxxxxxxxxx"
            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 13)"
            value="{{ old('phone', $admin?->user?->phone ?? '') }}"
            class="{{ $fieldClass }}"
        >

        @error('phone')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror

        <p class="{{ $hintClass }}">
            Wajib diisi, hanya angka, 10–13 digit.
        </p>
    </div>

    {{-- Wilayah Kerja: Kecamatan lalu Puskesmas (satu kolom) --}}
    <div class="sm:col-span-2">
        @include('partials.dropdown-bertingkat', [
            'ddId'          => 'wilayah_kerja',
            'ddLabel'       => 'Wilayah Kerja',
            'ddPlaceholder' => 'Pilih Kecamatan lalu Puskesmas',
            'ddHint'        => 'Satu Puskesmas hanya boleh memiliki satu Admin.',
            'ddLevels'      => [
                ['title' => 'Pilih Kecamatan', 'items' => $itemsKecamatan],
                ['title' => 'Pilih Puskesmas', 'items' => $itemsPuskesmas],
            ],
            'ddHidden'      => [
                ['name' => 'kecamatan_id', 'level' => 0, 'value' => $selectedKecamatan],
                ['name' => 'puskesmas_id', 'level' => 1, 'value' => $selectedPuskesmas],
            ],
            'ddSelected'    => [$selectedKecamatan, $selectedPuskesmas],
        ])
    </div>
</div>

{{-- Tombol --}}
<div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">
    <a
        href="{{ route('superadmin.admins.index') }}"
        class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] active:scale-[0.98] sm:w-auto"
    >
        Batal
    </a>

    <button
        type="submit"
        class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:w-auto"
    >
        Simpan
    </button>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tampilkan/sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon = btn.querySelector('svg');
            const eye = '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>';
            const hidden = input.type === 'password';

            input.type = hidden ? 'text' : 'password';
            icon.innerHTML = hidden
                ? eye + '<path d="m3 3 18 18"/>'
                : eye;

            btn.setAttribute('aria-pressed', String(hidden));
            btn.setAttribute(
                'aria-label',
                hidden ? 'Sembunyikan password' : 'Tampilkan password'
            );
        });
    });

    // Nama hanya boleh mengandung huruf dan spasi.
    const nameInput = document.getElementById('name');

    nameInput?.addEventListener('input', function () {
        this.value = this.value.replace(/[^\p{L}\s]/gu, '');
    });
});
</script>
@endpush