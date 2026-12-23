<div class="space-y-5">
    <div>
        <h2 class="text-base font-bold text-[#C9517E]">
            Riwayat Pemberian Vitamin
        </h2>
        <p class="mt-1 text-sm text-slate-600">
            Vitamin yang sudah diberikan tercatat sebagai Sudah,
            sedangkan vitamin yang belum diberikan ditampilkan sebagai Belum.
            Pemberian vitamin dilakukan pada periode Februari dan Agustus.
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border-[1.5px] border-[#E99AB7]">
        <div class="grid grid-cols-12 gap-3 max-sm:hidden border-b border-[#F1D5E0] bg-[#FCE7F0]/40 px-4 py-3 text-xs font-bold uppercase text-[#542D3D]">
            <div class="col-span-3">Jenis Vitamin</div>
            <div class="col-span-2">Dosis</div>
            <div class="col-span-2">Status</div>
            <div class="col-span-5">Keterangan</div>
        </div>

        @forelse (($jadwalVitamin ?? []) as $vitamin)
            <div class="grid grid-cols-12 max-sm:flex max-sm:flex-col items-start gap-3 border-b border-[#F1D5E0]/70 px-4 py-3 last:border-b-0">
                <div class="col-span-3 text-sm font-semibold text-[#542D3D]">
                    {{ $vitamin->jenis_vitamin }}
                </div>

                <div class="col-span-2 text-xs text-slate-600">
                    {{ $vitamin->dosis ?: '-' }}
                </div>

                <div class="col-span-2">
                    @if ($vitamin->sudah_diberikan)
                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Sudah
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                            Belum
                        </span>
                    @endif
                </div>

                <div class="col-span-5 text-xs leading-relaxed text-slate-600">
                    @if ($vitamin->sudah_diberikan)
                        Diberikan tanggal
                        {{ $vitamin->tanggal_pemberian_tampil ?? '-' }}
                        di {{ $vitamin->tempat_pemberian_tampil ?? 'Posyandu' }}.
                    @elseif ($vitamin->dapat_diberikan)
                        Belum diberikan. Tersedia untuk diberikan pada kunjungan ini.
                    @elseif ($vitamin->pernah_diberikan ?? false)
                        Pernah diberikan sebelumnya.
                        Terakhir: {{ $vitamin->tanggal_terakhir_tampil ?? '-' }}.
                        Saat ini di luar periode pemberian.
                    @else
                        Belum diberikan. Di luar periode pemberian vitamin (Februari dan Agustus).
                    @endif

                    @if ($vitamin->frekuensi)
                        <br>
                        Frekuensi: {{ $vitamin->frekuensi }}
                    @endif
                </div>
            </div>
        @empty
            <div class="px-4 py-5 text-center text-sm text-slate-500">
                Tidak ada jadwal vitamin yang tersedia untuk umur anak ini.
            </div>
        @endforelse
    </div>

    @php
        $vitaminDipilih = old('id_jadwal_vitamin', $vitaminTerpilih ?? null);
    @endphp

    <div class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-[#C9517E]">
                Input Pemberian Vitamin
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Pilih vitamin yang diberikan oleh Bidan pada kunjungan Posyandu ini.
            </p>
        </div>

      
<div class="space-y-2">
    @if (($jadwalVitamin ?? collect())->contains(fn ($vitamin) => $vitamin->dapat_diberikan))

        <label class="grid cursor-pointer grid-cols-2 items-center gap-3 rounded-xl border-[1.5px] border-[#D4739A] bg-white px-4 py-3 transition hover:border-[#B83265] has-[:checked]:border-[#B83265] has-[:checked]:bg-[#FCE7F0] hover:bg-[#FCE7F0]/40">
            <span class="flex items-center gap-2.5">
                <input
                    type="radio"
                    name="id_jadwal_vitamin"
                    value=""
                    @checked($vitaminDipilih === null || $vitaminDipilih === '')
                    class="h-4 w-4 border-[#E99AB7] accent-[#B83265] text-[#B83265] focus:ring-[#C9517E]"
                >
                <span class="text-sm font-semibold text-[#542D3D]">
                    Tidak diberikan
                </span>
            </span>
            <span class="text-sm text-slate-500">-</span>
        </label>

        @foreach (($jadwalVitamin ?? []) as $vitamin)
            @if ($vitamin->dapat_diberikan)
                <label class="grid cursor-pointer grid-cols-2 items-center gap-3 rounded-xl border-[1.5px] border-[#D4739A] bg-white px-4 py-3 transition hover:border-[#B83265] has-[:checked]:border-[#B83265] has-[:checked]:bg-[#FCE7F0] hover:bg-[#FCE7F0]/40">
                    <span class="flex items-center gap-2.5">
                        <input
                            type="radio"
                            name="id_jadwal_vitamin"
                            value="{{ $vitamin->id_jadwal_vitamin }}"
                            @checked((string) $vitaminDipilih === (string) $vitamin->id_jadwal_vitamin)
                            class="h-4 w-4 border-[#E99AB7] accent-[#B83265] text-[#B83265] focus:ring-[#C9517E]"
                        >
                        <span class="text-sm font-semibold text-[#542D3D]">
                            {{ $vitamin->jenis_vitamin }}
                        </span>
                    </span>

                    <span class="text-sm text-slate-700">
                        {{ $vitamin->dosis ?? '-' }}
                    </span>
                </label>
            @endif
        @endforeach

    @else
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800">
            <p class="font-semibold">Input vitamin belum tersedia.</p>
            <p class="mt-1">
                Pemberian Vitamin A dijadwalkan pada bulan Februari dan Agustus.
                Saat ini di luar periode pemberian vitamin.
            </p>
        </div>
    @endif
</div>


        @error('id_jadwal_vitamin')
            <p class="text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>