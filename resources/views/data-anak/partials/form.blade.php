@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#F1D5E0] bg-white px-4 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $cellClass = 'w-full rounded-xl border border-[#F1D5E0] bg-white px-3.5 py-2 text-sm text-gray-900 outline-none placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40 disabled:border-slate-100 disabled:bg-slate-50 disabled:text-slate-300 disabled:placeholder:text-slate-300';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $errorClass = 'mt-1 text-xs font-medium text-red-600';
    $jk = old('jenis_kelamin', $anak->jenis_kelamin ?? '');

    $jadwalImunisasi = $jadwalImunisasi
        ?? \App\Models\JadwalImunisasi::orderBy('usia_min_bulan')->get();
    $jadwalVitamin = $jadwalVitamin
        ?? \App\Models\JadwalVitamin::orderBy('usia_min_bulan')->get();

    // Data yang sudah diisi: dari old() bila validasi gagal, selain itu dari database.
    $susun = function ($nama, $tersimpan, $kolomJadwal, $kolomId) {
        $baris = session()->hasOldInput()
            ? collect(old($nama, []))
            : collect($tersimpan)->map(fn ($item) => [
                $kolomId => $item->getKey(),
                $kolomJadwal => $item->{$kolomJadwal},
                'tanggal_pemberian' => $item->tanggal_pemberian
                    ? \Carbon\Carbon::parse($item->tanggal_pemberian)->format('Y-m-d')
                    : null,
                'tempat_pemberian' => $item->tempat_pemberian,
            ]);

        return $baris->keyBy($kolomJadwal);
    };

    $kelompok = [
        [
            'nama' => 'riwayat_vaksin',
            'judul' => 'Riwayat Imunisasi',
            'kolom' => 'Vaksin',
            'jadwal' => $jadwalImunisasi,
            'kolomJadwal' => 'id_jadwal_imunisasi',
            'kolomId' => 'id_imunisasi',
            'kolomNama' => 'jenis_vaksin',
            'isi' => $susun('riwayat_vaksin', $riwayatVaksin ?? [], 'id_jadwal_imunisasi', 'id_imunisasi'),
        ],
        [
            'nama' => 'riwayat_vitamin',
            'judul' => 'Pemberian Vitamin',
            'kolom' => 'Vitamin',
            'jadwal' => $jadwalVitamin,
            'kolomJadwal' => 'id_jadwal_vitamin',
            'kolomId' => 'id',
            'kolomNama' => 'jenis_vitamin',
            'isi' => $susun('riwayat_vitamin', $riwayatVitamin ?? [], 'id_jadwal_vitamin', 'id'),
        ],
    ];

    $grid = 'sm:grid-cols-[1.4fr_1fr_1.1fr_1.35fr]';

    // Hepatitis B (HB-0) hanya diberikan sampai 7 hari setelah lahir.
    $batasHariHepB = 7;
    $maksHariDari = function ($jadwal, string $namaKelompok) use ($batasHariHepB) {
        if ($namaKelompok !== 'riwayat_vaksin') {
            return null;
        }

        return preg_match('/^\s*(hepatitis|hb[\s\-]*0)/i', (string) $jadwal->jenis_vaksin)
            ? $batasHariHepB
            : null;
    };
@endphp

<input type="hidden" name="kembali_ke_ibu_id" value="{{ $selectedIbuId ?? '' }}">

<div class="grid grid-cols-1 gap-x-7 gap-y-5 sm:grid-cols-2">

    <div class="sm:col-span-2">
        <label for="ibu_id" class="{{ $labelClass }}">Ibu <span class="text-[#C9517E]">*</span></label>
        <select id="ibu_id" name="ibu_id" class="{{ $fieldClass }}">
            <option value="">Pilih Ibu</option>
            @foreach ($ibus as $i)
                <option value="{{ $i->id }}"
                    @selected((string) old('ibu_id', $selectedIbuId ?? ($anak->ibu_id ?? '')) === (string) $i->id)>
                    {{ $i->user?->name }} ({{ $i->nik ?? 'tanpa NIK' }})
                </option>
            @endforeach
        </select>
        @error('ibu_id') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nik_anak" class="{{ $labelClass }}">NIK Anak <span class="text-[#C9517E]">*</span></label>
        <input id="nik_anak" type="text" name="nik_anak" value="{{ old('nik_anak', $anak->nik_anak ?? '') }}"
               maxlength="16" inputmode="numeric" pattern="[0-9]{16}" title="NIK harus 16 digit angka"
               oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="16 digit NIK" class="{{ $fieldClass }}">
        @error('nik_anak') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nama_anak" class="{{ $labelClass }}">Nama Anak <span class="text-[#C9517E]">*</span></label>
        <input id="nama_anak" type="text" name="nama_anak" maxlength="100"
               value="{{ old('nama_anak', $anak->nama_anak ?? '') }}" placeholder="Nama lengkap"
               oninput="this.value = this.value.replace(/[^\p{L}\s]/gu, '')" class="{{ $fieldClass }}">
        @error('nama_anak') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="tempat_lahir" class="{{ $labelClass }}">Tempat Lahir <span class="text-[#C9517E]">*</span></label>
        <input id="tempat_lahir" type="text" name="tempat_lahir" maxlength="100"
               value="{{ old('tempat_lahir', $anak->tempat_lahir ?? '') }}" placeholder="Kota / Kabupaten" class="{{ $fieldClass }}">
        @error('tempat_lahir') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="tgl_lahir" class="{{ $labelClass }}">Tanggal Lahir <span class="text-[#C9517E]">*</span></label>
        <input id="tgl_lahir" type="date" name="tgl_lahir" max="{{ now()->format('Y-m-d') }}"
               value="{{ old('tgl_lahir', isset($anak) ? $anak->tgl_lahir?->format('Y-m-d') : '') }}"
               @if(isset($anak)) readonly @endif
               class="{{ isset($anak) ? str_replace('bg-white', 'cursor-not-allowed bg-slate-100 text-slate-700', $fieldClass) : $fieldClass }}">
        @if(isset($anak))
            <p class="mt-1 text-xs text-slate-500">Tanggal lahir tidak dapat diubah.</p>
        @endif
        @error('tgl_lahir') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="jenis_kelamin" class="{{ $labelClass }}">Jenis Kelamin <span class="text-[#C9517E]">*</span></label>
        <select id="jenis_kelamin" data-pink name="jenis_kelamin" class="{{ $fieldClass }}">
            <option value="">Pilih</option>
            <option value="L" @selected($jk === 'L')>Laki-laki</option>
            <option value="P" @selected($jk === 'P')>Perempuan</option>
        </select>
        @error('jenis_kelamin') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nama_ayah" class="{{ $labelClass }}">Nama Ayah</label>
        <input id="nama_ayah" type="text" name="nama_ayah" maxlength="100"
               value="{{ old('nama_ayah', $anak->nama_ayah ?? '') }}" placeholder="Nama ayah"
               oninput="this.value = this.value.replace(/[^\p{L}\s]/gu, '')" class="{{ $fieldClass }}">
        @error('nama_ayah') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>
</div>

<div class="my-8 border-t border-[#F1D5E0]"></div>

@foreach ($kelompok as $g)
    <section class="mb-8" data-kelompok="{{ $g['nama'] }}">
        <h3 class="text-base font-bold text-[#C9517E]">{{ $g['judul'] }}</h3>

        <p class="mt-1 text-sm text-slate-500">
            @if ($g['nama'] === 'riwayat_vaksin')
                Vaksin yang sudah diberikan sebelum anak terdaftar (mis. di RS atau bidan tempat bersalin).
                Daftar menyesuaikan umur anak dari Tanggal Lahir<span data-teks-umur></span>.
                Hepatitis B hanya tampil bila anak berusia maksimal {{ $batasHariHepB }} hari.
            @else
                Vitamin A mulai diberikan pada usia 6 bulan, jadi pilihan vitamin baru muncul
                bila anak berusia 6 bulan atau lebih.
            @endif
        </p>

        <p data-kosong class="mt-3 rounded-2xl border border-[#F1D5E0] bg-[#FFF7FA] px-6 py-6 text-sm text-slate-500"></p>

        <div data-tabel class="mt-3 hidden overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white">
            <div class="hidden gap-6 border-b border-[#F1D5E0] px-6 py-3.5 text-xs font-bold uppercase text-[#542D3D] sm:grid {{ $grid }}">
                <span>{{ $g['kolom'] }}</span>
                <span>Status</span>
                <span>Tanggal Pemberian</span>
                <span>Tempat Pemberian</span>
            </div>

            <div class="divide-y divide-[#F7E6ED] px-4">
                @foreach ($g['jadwal'] as $jadwal)
                    @php
                        $idJadwal = $jadwal->{$g['kolomJadwal']};
                        $data = $g['isi']->get($idJadwal);
                        $sudah = $data !== null;
                        $awalan = $g['nama'] . '[' . $loop->index . ']';
                        $kunciError = $g['nama'] . '.' . $loop->index;
                        $maksHari = $maksHariDari($jadwal, $g['nama']);
                    @endphp

                    <div data-baris
                         data-min="{{ $jadwal->usia_min_bulan }}"
                         @if ($maksHari !== null) data-maks-hari="{{ $maksHari }}" @endif
                         data-tersimpan="{{ $sudah ? '1' : '0' }}"
                         class="grid grid-cols-1 items-center gap-3 px-2 py-3 sm:gap-6 {{ $grid }}">

                        <input type="hidden" data-kirim name="{{ $awalan }}[{{ $g['kolomId'] }}]"
                               value="{{ $data[$g['kolomId']] ?? '' }}">
                        <input type="hidden" data-kirim name="{{ $awalan }}[{{ $g['kolomJadwal'] }}]"
                               value="{{ $idJadwal }}">

                        <div class="text-sm font-medium text-[#542D3D]">
                            {{ $jadwal->{$g['kolomNama']} }}
                            <span class="block text-xs font-normal text-slate-400">{{ $jadwal->dosis }}</span>
                        </div>

                        <div class="inline-flex w-fit rounded-full bg-[#FFF5F8] p-1">
                            @foreach (['sudah' => 'Sudah', 'belum' => 'Belum'] as $nilai => $teks)
                                <label class="cursor-pointer">
                                    <input type="radio" class="peer sr-only"
                                           name="status_{{ $g['nama'] }}[{{ $idJadwal }}]"
                                           value="{{ $nilai }}"
                                           @checked($sudah === ($nilai === 'sudah'))>
                                    <span class="block rounded-full px-5 py-1.5 text-xs font-semibold text-[#542D3D] peer-checked:bg-[#C9517E] peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-[#E99AB7]/50">
                                        {{ $teks }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div>
                            <input type="date" data-kirim data-tanggal
                                   name="{{ $awalan }}[tanggal_pemberian]"
                                   aria-label="Tanggal pemberian"
                                   max="{{ now()->format('Y-m-d') }}"
                                   value="{{ $data['tanggal_pemberian'] ?? '' }}"
                                   class="{{ $cellClass }}">
                            @error("$kunciError.tanggal_pemberian") <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <input type="text" data-kirim data-tempat
                                   name="{{ $awalan }}[tempat_pemberian]"
                                   aria-label="Tempat pemberian" maxlength="150"
                                   value="{{ $data['tempat_pemberian'] ?? '' }}"
                                   class="{{ $cellClass }}">
                            @error("$kunciError.tempat_pemberian") <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @error($g['nama']) <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </section>
@endforeach

<div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
    <a href="{{ !empty($selectedIbuId)
            ? route('admin.data-ibu.show', $selectedIbuId)
            : route('admin.data-anak.index') }}"
       class="inline-flex w-full justify-center rounded-xl border border-[#E99AB7] bg-white px-10 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] sm:w-auto">
        Batal
    </a>

    <button type="submit"
            class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-10 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 sm:w-auto">
        Simpan
    </button>
</div>

<script>
(function () {
    function mulai() {
        const lahir = document.getElementById('tgl_lahir');
        if (!lahir) return;

        function hitungUmur() {
            if (!lahir.value) return null;

            const [y, m, d] = lahir.value.split('-').map(Number);
            const kini = new Date();
            let bulan = (kini.getFullYear() - y) * 12 + (kini.getMonth() + 1 - m);
            if (kini.getDate() < d) bulan--;

            return bulan < 0 ? null : bulan;
        }

        function hitungHari() {
            if (!lahir.value) return null;

            const [y, m, d] = lahir.value.split('-').map(Number);
            const kini = new Date();
            const hariIni = new Date(kini.getFullYear(), kini.getMonth(), kini.getDate());
            const selisih = Math.round((hariIni - new Date(y, m - 1, d)) / 86400000);

            return selisih < 0 ? null : selisih;
        }

        function perbarui() {
            const umur = hitungUmur();
            const hari = hitungHari();

            document.querySelectorAll('[data-teks-umur]').forEach(function (el) {
                el.textContent = umur === null ? '' : ' (saat ini ' + umur + ' bulan)';
            });

            document.querySelectorAll('[data-kelompok]').forEach(function (kelompok) {
                let jumlah = 0;

                kelompok.querySelectorAll('[data-baris]').forEach(function (baris) {
                    const adaBatasHari = baris.dataset.maksHari !== undefined && baris.dataset.maksHari !== '';

                    // Data yang sudah tersimpan selalu tampil. Hepatitis B dibatasi 7 hari sejak lahir,
                    // sedangkan jadwal lain mengikuti usia minimal dalam bulan.
                    let tampil;
                    if (baris.dataset.tersimpan === '1') {
                        tampil = true;
                    } else if (adaBatasHari) {
                        tampil = hari !== null && hari <= Number(baris.dataset.maksHari);
                    } else {
                        tampil = umur !== null && umur >= Number(baris.dataset.min);
                    }
                    const sudah = baris.querySelector('input[value="sudah"]').checked;
                    const aktif = tampil && sudah;

                    baris.classList.toggle('hidden', !tampil);
                    if (tampil) jumlah++;

                    // Input nonaktif tidak ikut terkirim, jadi hanya status "Sudah" yang disimpan.
                    baris.querySelectorAll('[data-kirim]').forEach(function (input) {
                        input.disabled = !aktif;
                    });

                    const tanggal = baris.querySelector('[data-tanggal]');
                    tanggal.required = aktif;
                    tanggal.min = lahir.value;

                    baris.querySelector('[data-tempat]').placeholder = aktif
                        ? 'RS / bidan tempat bersalin'
                        : 'Diisi bila status Sudah';
                });

                const kosong = kelompok.querySelector('[data-kosong]');
                kosong.classList.toggle('hidden', jumlah > 0);
                kelompok.querySelector('[data-tabel]').classList.toggle('hidden', jumlah === 0);

                if (umur === null) {
                    kosong.textContent = 'Isi Tanggal Lahir terlebih dahulu.';
                } else if (kelompok.dataset.kelompok === 'riwayat_vitamin' && umur < 6) {
                    kosong.textContent = 'Belum tersedia untuk usia < 6 bulan.';
                } else {
                    kosong.textContent = 'Belum ada jadwal untuk usia ini.';
                }
            });
        }

        lahir.addEventListener('input', perbarui);
        lahir.addEventListener('change', perbarui);

        document.querySelectorAll('[data-kelompok] input[type="radio"]').forEach(function (radio) {
            radio.addEventListener('change', perbarui);
        });

        perbarui();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
})();
</script>