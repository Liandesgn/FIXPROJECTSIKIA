<div class="space-y-5">
    <div>
        <h2 class="text-base font-bold text-[#C9517E]">
            Riwayat Imunisasi
        </h2>
        <p class="mt-1 text-sm text-slate-600">
            Status awal dicatat oleh Admin saat pendaftaran anak;
            vaksin yang diberikan di Posyandu ditambahkan oleh Bidan.
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border-[1.5px] border-[#E99AB7]">
        <div class="grid grid-cols-12 gap-3 max-sm:hidden border-b border-[#F1D5E0] bg-[#FCE7F0]/40 px-4 py-3 text-xs font-bold uppercase text-[#542D3D]">
            <div class="col-span-2">Usia</div>
            <div class="col-span-3">Jenis imunisasi</div>
            <div class="col-span-2">Dosis &amp; cara pemberian</div>
            <div class="col-span-2">Status</div>
            <div class="col-span-3">Keterangan</div>
        </div>

        @forelse (($jadwalImunisasi ?? []) as $jadwal)
            <div class="grid grid-cols-12 max-sm:flex max-sm:flex-col items-start gap-3 border-b border-[#F1D5E0]/70 px-4 py-3 last:border-b-0">
                <div class="col-span-2 text-xs font-semibold text-[#542D3D]">
                    {{ $jadwal->usia_tampil ?? '-' }}
                </div>

                <div class="col-span-3 text-sm font-semibold text-[#542D3D]">
                    {{ $jadwal->jenis_vaksin }}
                </div>

                <div class="col-span-2 text-xs leading-relaxed text-slate-600">
                    {{ $jadwal->dosis ?: '-' }}
                </div>

                <div class="col-span-2">
                    @if (($jadwal->status_tampil ?? 'Belum') === 'Sudah')
                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Sudah
                        </span>
                    @elseif ($umurBulan > 36)
                        <span class="inline-flex rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-500">
                            Belum
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                            Belum
                        </span>
                    @endif
                </div>

                <div class="col-span-3 text-xs leading-relaxed text-slate-600">
                    @if (($jadwal->status_tampil ?? 'Belum') === 'Sudah')
                        Sudah diberikan tanggal
                        {{ $jadwal->riwayat_sudah['tanggal'] ?? '-' }}
                        di {{ $jadwal->riwayat_sudah['tempat'] ?? 'Posyandu' }}.

                        @if ($jadwal->pilihan)
                            <br>
                            Dosis berikutnya: {{ $jadwal->pilihan->dosis ?: '-' }}
                            ({{ $jadwal->pilihan->usia_label }}).
                        @endif
                    @elseif ($umurBulan > 36 && ! $jadwal->is_hepatitis_b)
                        Belum diberikan. Input vaksin sudah tidak tersedia karena usia anak lebih dari 3 tahun.
                    @else
                        {{ $jadwal->keterangan ?: 'Belum diberikan.' }}

                        @if ($jadwal->is_hepatitis_b)
                            <br>
                            Hanya dapat diberikan sampai 7 hari setelah lahir.
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="px-4 py-5 text-center text-sm text-slate-500">
                Belum ada riwayat imunisasi yang tersedia.
            </div>
        @endforelse
    </div>

    @php
        $vaksinTerpilihLama = collect(old('id_jadwal_imunisasi', []))
            ->flatten()
            ->map(fn ($id) => (string) $id)
            ->all();
    @endphp

    @if (($pilihanVaksin ?? collect())->isNotEmpty())
        <div class="space-y-4">
            <div>
                <h2 class="text-base font-bold text-[#C9517E]">
                    Input Vaksin
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Centang vaksin yang diberikan pada kunjungan ini. Satu jenis vaksin hanya satu dosis.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($pilihanVaksin as $jadwal)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border-[1.5px] border-[#D4739A] bg-white px-4 py-3 transition hover:border-[#B83265] has-[:checked]:border-[#B83265] has-[:checked]:bg-[#FCE7F0] hover:bg-[#FCE7F0]/30">
                        <input
                            type="checkbox"
                            name="id_jadwal_imunisasi[]"
                            value="{{ $jadwal->id_jadwal_imunisasi }}"
                            data-jenis="{{ $jadwal->jenis_vaksin }}"
                            @checked(in_array((string) $jadwal->id_jadwal_imunisasi, $vaksinTerpilihLama, true))
                            class="mt-0.5 h-4 w-4 rounded border-[#E99AB7] accent-[#B83265] text-[#B83265] focus:ring-[#E99AB7]/40"
                        >

                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-[#542D3D]">
                                {{ $jadwal->jenis_vaksin }}
                            </span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                Usia {{ $jadwal->usia_label }} &middot; {{ $jadwal->dosis ?: '-' }}
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>

            @error('id_jadwal_imunisasi')
                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            @error('id_jadwal_imunisasi.0')
                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold text-[#542D3D]">
                        Tanggal Pemberian
                    </label>
                    <input
                        type="text"
                        value="{{ \Carbon\Carbon::parse($pemeriksaan->tgl_pemeriksaan)->format('d/m/Y') }}"
                        readonly
                        class="mt-1.5 w-full rounded-xl border-[1.5px] border-[#D4739A] bg-[#FFF7FA] px-3.5 py-2.5 text-sm text-slate-600"
                    >
                </div>

                <div>
                    <label class="text-sm font-semibold text-[#542D3D]">
                        Tempat Pemberian
                    </label>
                    <input
                        type="text"
                        value="Posyandu (otomatis)"
                        readonly
                        class="mt-1.5 w-full rounded-xl border-[1.5px] border-[#D4739A] bg-[#FFF7FA] px-3.5 py-2.5 text-sm text-slate-600"
                    >
                </div>
            </div>
        </div>
    @elseif ($umurBulan > 36)
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-500">
            Input vaksin tidak tersedia karena usia anak sudah lebih dari 3 tahun.
        </div>
    @else
        <div class="rounded-xl border border-[#F1D5E0] bg-[#FCE7F0]/30 px-4 py-4 text-sm text-slate-500">
            Semua vaksin yang tersedia sudah tercatat.
        </div>
    @endif
</div>

<script>
    document.querySelectorAll('input[name="id_jadwal_imunisasi[]"][data-jenis]')
        .forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                if (!this.checked) {
                    return;
                }

                document.querySelectorAll('input[name="id_jadwal_imunisasi[]"][data-jenis]')
                    .forEach(function (lain) {
                        if (
                            lain !== checkbox &&
                            lain.dataset.jenis === checkbox.dataset.jenis
                        ) {
                            lain.checked = false;
                        }
                    });
            });
        });
</script>