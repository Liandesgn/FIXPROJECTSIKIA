@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $errorClass = 'mt-1 text-xs font-medium text-red-600';
    $jk = old('jenis_kelamin', $anak->jenis_kelamin ?? '');
@endphp

<input type="hidden" name="kembali_ke_ibu_id" value="{{ $selectedIbuId ?? '' }}">

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

    <div class="sm:col-span-2">
        <label for="ibu_id" class="{{ $labelClass }}">
            Ibu <span class="text-[#C9517E]">*</span>
        </label>

        <select id="ibu_id" name="ibu_id" class="{{ $fieldClass }}">
            <option value="">Pilih Ibu</option>

            @foreach ($ibus as $i)
                <option
                    value="{{ $i->id }}"
                    @selected(
                        (string) old('ibu_id', $selectedIbuId ?? ($anak->ibu_id ?? ''))
                        === (string) $i->id
                    )
                >
                    {{ $i->user?->name }} ({{ $i->nik ?? 'tanpa NIK' }})
                </option>
            @endforeach
        </select>

        @error('ibu_id')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="nik_anak" class="{{ $labelClass }}">NIK Anak <span class="text-[#C9517E]">*</span></label>
        <input id="nik_anak" type="text" name="nik_anak" value="{{ old('nik_anak', $anak->nik_anak ?? '') }}"
               maxlength="16" inputmode="numeric" pattern="[0-9]{16}" title="NIK harus 16 digit angka"
               oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="16 digit NIK" class="{{ $fieldClass }}">
        @error('nik_anak') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nama_anak" class="{{ $labelClass }}">
            Nama Anak <span class="text-[#C9517E]">*</span>
        </label>

        <input
            id="nama_anak"
            type="text"
            name="nama_anak"
            maxlength="100"
            value="{{ old('nama_anak', $anak->nama_anak ?? '') }}"
            placeholder="Nama lengkap"
            class="{{ $fieldClass }}"
            oninput="this.value = this.value.replace(/[^\p{L}\s]/gu, '')"
        >

        @error('nama_anak')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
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
               value="{{ old('tgl_lahir', isset($anak) ? $anak->tgl_lahir?->format('Y-m-d') : '') }}" class="{{ $fieldClass }}">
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
        <label for="nama_ayah" class="{{ $labelClass }}">
            Nama Ayah <span class="text-[#C9517E]">*</span>
        </label>

        <input
            id="nama_ayah"
            type="text"
            name="nama_ayah"
            maxlength="100"
            value="{{ old('nama_ayah', $anak->nama_ayah ?? '') }}"
            placeholder="Nama ayah"
            class="{{ $fieldClass }}"
            oninput="this.value = this.value.replace(/[^\p{L}\s]/gu, '')"
        >

        @error('nama_ayah')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Vaksin --}}
    <div>
        <label for="vaksin" class="{{ $labelClass }}">Vaksin</label>
        <input
            id="vaksin"
            type="text"
            name="vaksin"
            maxlength="255"
            value="{{ old('vaksin', $anak->vaksin ?? '') }}"
            placeholder=""
            class="{{ $fieldClass }}"
        >
        @error('vaksin')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Vitamin --}}
    <div>
        <label for="vitamin" class="{{ $labelClass }}">Vitamin</label>
        <input
            id="vitamin"
            type="text"
            name="vitamin"
            maxlength="255"
            value="{{ old('vitamin', $anak->vitamin ?? '') }}"
            placeholder=""
            class="{{ $fieldClass }}"
        >
        @error('vitamin')
            <p class="{{ $errorClass }}">{{ $message }}</p>
        @enderror
    </div>

</div>

<div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">
    <a href="{{ !empty($selectedIbuId)
            ? route('admin.data-ibu.show', $selectedIbuId)
            : route('admin.data-anak.index') }}"
       class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] active:scale-[0.98] sm:w-auto">
        Batal
    </a>

    <button type="submit"
            class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 active:scale-[0.98] sm:w-auto">
        Simpan
    </button>
</div>