@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border-[1.5px] border-[#D4739A] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $cellClass = 'w-full rounded-xl border-[1.5px] border-[#D4739A] bg-white px-3.5 py-2 text-sm text-gray-900 outline-none placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40 disabled:cursor-not-allowed disabled:bg-[#FFF7FA] disabled:text-[#8A6B78] disabled:placeholder:text-[#8A6B78]';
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

<style>
    /* Kartu imunisasi dan vitamin. Pink = utama, hijau tosca = komplementer untuk "Sudah". */
    .kia-kartu{margin-bottom:1.5rem;border:2px solid #C9517E;border-radius:1rem;background:#FFF7FA;box-shadow:0 6px 16px rgb(184 50 101 / .12)}
    .kia-kepala{padding:.875rem 1rem;border-bottom:2px solid #C9517E;border-radius:.875rem .875rem 0 0;background:#FCE7F0}
    .kia-kepala h3{margin:0;font-size:1.0625rem;font-weight:700;color:#542D3D}
    .kia-kepala p{margin:.25rem 0 0;max-width:65ch;font-size:.875rem;line-height:1.55;color:#542D3D}
    .kia-isi{display:grid;gap:.75rem;padding:.75rem}
    .kia-baris,.kia-judul-kolom{display:grid;grid-template-columns:minmax(0,1fr);gap:.75rem;align-items:center}
    .kia-baris{padding:.875rem;border:1.5px solid #D4739A;border-radius:.75rem;background:#fff}
    .kia-baris.hidden{display:none}
    .kia-baris:has(input[value="sudah"]:checked){border-color:#187A68;background:#F1FAF7}
    .kia-judul-kolom{display:none;padding:0 .875rem;font-size:.8125rem;font-weight:700;color:#8E2059}
    .kia-label{display:block;margin-bottom:.25rem;font-size:.75rem;font-weight:600;color:#8E2059}
    .kia-pilihan{display:inline-flex;width:fit-content;padding:2px;border:1.5px solid #D4739A;border-radius:999px;background:#fff}
    .kia-pilihan span{display:block;padding:.5rem 1.1rem;border-radius:999px;font-size:.8125rem;font-weight:700;color:#542D3D}
    .kia-pilihan input[value="sudah"]:checked + span{background:#187A68;color:#fff}
    .kia-pilihan input[value="belum"]:checked + span{background:#B83265;color:#fff}
    .kia-pilihan input:focus-visible + span{outline:3px solid #E99AB7;outline-offset:2px}
    @media (min-width:640px){
        .kia-kepala{padding:1rem 1.25rem}
        .kia-baris{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media (min-width:900px){
        .kia-baris,.kia-judul-kolom{grid-template-columns:minmax(0,1.2fr) auto minmax(0,1.1fr) minmax(0,1.3fr)}
        .kia-judul-kolom{display:grid}
        .kia-judul-kolom span:nth-child(2){width:9.5rem}
        .kia-pilihan{width:9.5rem;justify-content:center}
        .kia-label{display:none}
    }
</style>

<input type="hidden" name="kembali_ke_ibu_id" value="{{ $selectedIbuId ?? '' }}">

<h3 class="border-b border-[#F1D5E0] pb-2 text-sm font-bold uppercase tracking-wide text-[#C9517E]">Data Anak</h3>

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

    <div class="sm:col-span-2">
        <label for="ibu_id" class="{{ $labelClass }}">Ibu <span class="text-[#C9517E]">*</span></label>
        <select id="ibu_id" data-pink data-pink-orang name="ibu_id" class="{{ $fieldClass }}">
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
        <input id="tgl_lahir" type="date" data-pink-date name="tgl_lahir" max="{{ now()->format('Y-m-d') }}"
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
    <section class="kia-kartu" data-kelompok="{{ $g['nama'] }}">
        <div class="kia-kepala">
            <h3>{{ $g['judul'] }}</h3>

            <p>
                @if ($g['nama'] === 'riwayat_vaksin')
                    Pilih <b>Sudah</b> untuk vaksin yang pernah diterima anak, misalnya di rumah sakit atau tempat bersalin.
                    Daftarnya disesuaikan dengan umur anak<span data-teks-umur></span>.
                    Hepatitis B hanya tampil untuk bayi berumur 0&ndash;{{ $batasHariHepB }} hari.
                @else
                    Vitamin A diberikan mulai usia 6 bulan. Pilih <b>Sudah</b> jika anak pernah menerimanya.
                @endif
            </p>
        </div>

        <p data-kosong class="px-4 py-6 text-sm text-slate-700 sm:px-6"></p>

        <div data-tabel class="hidden">
            <div class="kia-isi">
                <div class="kia-judul-kolom" aria-hidden="true">
                    <span>{{ $g['kolom'] }}</span>
                    <span>Status</span>
                    <span>Tanggal pemberian</span>
                    <span>Tempat pemberian</span>
                </div>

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
                         class="kia-baris">

                        <input type="hidden" data-kirim name="{{ $awalan }}[{{ $g['kolomId'] }}]"
                               value="{{ $data[$g['kolomId']] ?? '' }}">
                        <input type="hidden" data-kirim name="{{ $awalan }}[{{ $g['kolomJadwal'] }}]"
                               value="{{ $idJadwal }}">

                        <div class="text-sm font-bold text-[#542D3D]">
                            {{ $jadwal->{$g['kolomNama']} }}
                            <span class="block text-xs font-normal text-slate-500">{{ $jadwal->dosis }}</span>
                        </div>

                        <div class="kia-pilihan">
                            @foreach (['sudah' => 'Sudah', 'belum' => 'Belum'] as $nilai => $teks)
                                <label class="cursor-pointer">
                                    <input type="radio" class="peer sr-only"
                                           name="status_{{ $g['nama'] }}[{{ $idJadwal }}]"
                                           value="{{ $nilai }}"
                                           @checked($sudah === ($nilai === 'sudah'))>
                                    <span>{{ $teks }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div>
                            <span class="kia-label">Tanggal pemberian</span>
                            <input type="date" data-pink-date data-kirim data-tanggal
                                   name="{{ $awalan }}[tanggal_pemberian]"
                                   aria-label="Tanggal pemberian"
                                   max="{{ now()->format('Y-m-d') }}"
                                   value="{{ $data['tanggal_pemberian'] ?? '' }}"
                                   class="{{ $cellClass }}">
                            @error("$kunciError.tanggal_pemberian") <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <span class="kia-label">Tempat pemberian</span>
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

        @error($g['nama']) <p class="px-4 pb-3 {{ $errorClass }}">{{ $message }}</p> @enderror
    </section>
@endforeach

<x-form-actions :cancel="!empty($selectedIbuId) ? route('admin.data-ibu.show', $selectedIbuId) : route('admin.data-anak.index')" />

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
                el.textContent = umur === null ? '' : (umur === 0 ? ' (belum 1 bulan)' : ' (' + umur + ' bulan)');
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
                    kosong.textContent = 'Isi tanggal lahir terlebih dahulu, lalu daftarnya akan muncul.';
                } else if (kelompok.dataset.kelompok === 'riwayat_vitamin' && umur < 6) {
                    kosong.textContent = 'Anak belum berumur 6 bulan, jadi vitamin belum perlu diisi.';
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