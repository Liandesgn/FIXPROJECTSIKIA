
@extends('layouts.app')

@section('title', 'Pemeriksaan Ibu Hamil')

@section('content')
@php
    if (method_exists($ibu, 'appends')) {
        $ibu->appends(request()->query());
    }

    // Tanggal yang dipilih pada kalender.
    $tanggalDipilih = isset($tanggalDipilih)
        ? \Illuminate\Support\Carbon::parse($tanggalDipilih)->startOfDay()
        : \Illuminate\Support\Carbon::parse(request('tanggal', today()->toDateString()))->startOfDay();

    $nomorAwal     = $ibu->firstItem() ?? 1;
    $sedangMencari = request()->hasAny(['search', 'risiko', 'tanggal']);

    // Tanggal lampau hanya dapat dilihat sebagai riwayat.
    $tanggalLampau = $tanggalDipilih->lt(today());

    $kontrol = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3 py-2.5 text-sm font-semibold text-gray-900 outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    $btnAksi = 'inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg px-3 text-xs font-bold shadow-sm transition focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40';
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Pemeriksaan Ibu Hamil</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Pemeriksaan</p>
    </div>

    @if (session('warning'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">{{ session('warning') }}</div>
    @endif

    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('success') }}</div>
    @endif

    <div class="grid gap-3 {{ $jadwalAktif ? 'lg:grid-cols-[minmax(0,1fr)_22rem]' : '' }}">
    {{-- Kegiatan yang sedang berlangsung --}}
    <div class="flex flex-col gap-3">
        @forelse ($jadwalHariIni as $j)
            @php
                $dipilih = (int) ($jadwalAktif?->id_jadwal_pemeriksaan)
                    === (int) $j->id_jadwal_pemeriksaan;
            @endphp

            <a href="{{ route('bidan.pemeriksaan-ibu.index', [
                'jadwal_pemeriksaan' => $j->id_jadwal_pemeriksaan,
                'tanggal' => \Illuminate\Support\Carbon::parse($j->jadwal->tanggal)->toDateString(),
                'search' => request('search'),
                'risiko' => request('risiko'),
            ]) }}"
               @if ($dipilih) aria-current="true" @endif
               class="block flex-1 rounded-2xl border bg-white px-5 py-4 shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md {{ $dipilih ? 'border-[#C9517E] ring-2 ring-[#E99AB7]/40' : 'border-[#F1D5E0]' }}">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="break-words text-base font-bold text-[#542D3D]">{{ $j->jadwal->jenis_kegiatan }}</h2>
                        <p class="mt-1 text-sm font-medium text-slate-700">Kegiatan {{ \Illuminate\Support\Carbon::parse($j->jadwal->tanggal)->format('d/m/Y') }} - {{ $j->jadwal->lokasi ?? '-' }}</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-600">Pukul {{ \Illuminate\Support\Carbon::parse($j->jadwal->waktu)->format('H:i') }}</p>
                    </div>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-green-300 bg-green-50 px-3 py-1 text-xs font-bold text-green-700">
                        <span class="h-2 w-2 rounded-full bg-green-500" aria-hidden="true"></span>
                        Berlangsung
                    </span>
                </div>
            </a>
        @empty
            <div class="flex flex-col gap-2 rounded-2xl border border-[#F1D5E0] bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#542D3D]">Informasi Pemeriksaan Ibu Hamil Hari Ini</h2>
                    <p class="mt-1 text-sm font-medium text-slate-700">Tidak ada jadwal pemeriksaan ibu hamil pada tanggal yang dipilih.</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Tidak Ada Kegiatan</span>
            </div>
        @endforelse
    </div>

    @if ($jadwalAktif)
        <div class="grid grid-cols-2 gap-3">
            <div class="flex flex-col justify-center rounded-2xl border border-green-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-2xl font-bold leading-none text-green-700">{{ $jumlahKedatangan }}</p>
                <p class="mt-2 text-sm font-bold text-[#542D3D]">Sudah diperiksa</p>
                <p class="text-xs font-medium text-slate-500">Ibu hadir</p>
            </div>
            <div class="flex flex-col justify-center rounded-2xl border border-amber-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-2xl font-bold leading-none text-amber-600">{{ $jumlahBelumDiperiksa }}</p>
                <p class="mt-2 text-sm font-bold text-[#542D3D]">Belum diperiksa</p>
                <p class="text-xs font-medium text-slate-500">Ibu belum diperiksa</p>
            </div>
        </div>
    @endif
    </div>

    {{-- Daftar --}}
    <div class="rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        {{-- Pencarian + Filter --}}
        <div class="border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4 rounded-t-2xl">
            <form method="GET" action="{{ route('bidan.pemeriksaan-ibu.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
                @if ($jadwalAktif)
                    <input type="hidden" name="jadwal_pemeriksaan" value="{{ $jadwalAktif->id_jadwal_pemeriksaan }}">
                @endif

                <div class="relative flex-1">
                    <label for="searchInput" class="sr-only">Cari ibu hamil</label>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    <input id="searchInput" type="search" name="search" value="{{ request('search') }}" autocomplete="off"
                           placeholder="Cari nama / NIK" class="{{ $kontrol }} pl-11 font-medium placeholder:text-slate-500">
                </div>

                <div class="lg:w-44">
                    <label for="filterRisiko" class="sr-only">Filter risiko</label>
                    <x-filter-pink
                        :name="'risiko'"
                        placeholder="Semua Risiko"
                        :options="collect(['tinggi', 'sedang', 'rendah'])->map(fn ($r) => ['value' => $r, 'label' => 'Risiko ' . ucfirst($r)])->all()"
                        :selected="request('risiko')"
                        submit
                    />
                </div>

                <div class="lg:w-52">
                    <input type="date" name="tanggal" value="{{ $tanggalDipilih->toDateString() }}" data-pink-date data-melayang
                           aria-label="Filter tanggal" onchange="this.form.submit()">
                </div>

                <button type="submit" class="sk-btn sk-btn-primary">
                    Cari
                </button>

                @if ($sedangMencari)
                    <a href="{{ route('bidan.pemeriksaan-ibu.index') }}" class="text-center text-sm font-semibold text-[#C9517E] hover:underline">Reset</a>
                @endif
            </form>
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                    <tr>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">No</th>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">Nama Ibu</th>
                        <th class="whitespace-nowrap px-3 py-3 sm:px-4">Usia Kehamilan</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 md:table-cell">HPL</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Status Risiko</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center sm:px-4">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($ibu as $item)
                        @php
                            // Ambil pemeriksaan yang sesuai dengan tanggal kalender terpilih.
                            $pemeriksaanTanggal = $item->pemeriksaanIbu->filter(
                                fn ($p) => \Illuminate\Support\Carbon::parse($p->tgl_pemeriksaan)
                                    ->isSameDay($tanggalDipilih)
                            );

                            // Pemeriksaan terbaru pada tanggal yang dipilih.
                            $terakhir = $pemeriksaanTanggal->sortByDesc('id')->first();

                            // Jika ada pemeriksaan pada tanggal terpilih, tombol menjadi Edit.
                            $pemeriksaanHariIni = $terakhir;

                            $usia = $item->usia_kehamilan_sekarang;
                            $hpl  = $item->hpl?->format('d/m/Y') ?? '-';

                            $warna = match ($terakhir?->tingkat_risiko) {
                                'tinggi' => 'bg-red-100 text-red-700',
                                'sedang' => 'bg-amber-100 text-amber-700',
                                'rendah' => 'bg-green-100 text-green-700',
                                default  => 'bg-slate-100 text-slate-600',
                            };
                        @endphp

                        <tr class="transition hover:bg-[#FCE7F0]/50">
                            <td class="px-3 py-3.5 text-sm font-semibold text-slate-700 sm:px-4">{{ $nomorAwal + $loop->index }}</td>

                            <td class="px-3 py-3.5 sm:px-4">
                                <p class="break-words text-sm font-bold text-[#542D3D]">{{ $item->user?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-700 md:hidden">HPL {{ $hpl }}</p>
                            </td>

                            <td class="whitespace-nowrap px-3 py-3.5 text-sm text-slate-800 sm:px-4">{{ $usia !== null ? $usia . ' minggu' : '-' }}</td>

                            <td class="hidden whitespace-nowrap px-4 py-3.5 text-sm text-slate-800 md:table-cell">{{ $hpl }}</td>

                            <td class="whitespace-nowrap px-3 py-3.5 text-center sm:px-4">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold {{ $warna }}">
                                    {{ $terakhir?->tingkat_risiko ? ucfirst($terakhir->tingkat_risiko) : '-' }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-3 py-3.5 sm:px-4">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('bidan.pemeriksaan-ibu.show', $item->id) }}"
                                       class="sk-btn sk-btn-sm sk-btn-secondary">
                                        Detail
                                    </a>

                                    @if ($tanggalLampau)
                                        {{-- Tanggal lampau hanya dapat dilihat sebagai riwayat. --}}
                                    @elseif ($pemeriksaanHariIni)
                                        <a href="{{ route('bidan.pemeriksaan-ibu.edit', [$item->id, $pemeriksaanHariIni->id]) }}"
                                           class="sk-btn sk-btn-sm sk-btn-edit">
                                            Edit
                                        </a>
                                    @else
                                        <a href="{{ route('bidan.pemeriksaan-ibu.create', array_filter([
                                            'ibu' => $item->id,
                                            'jadwal_pemeriksaan' => $jadwalAktif?->id_jadwal_pemeriksaan,
                                            'tanggal' => $tanggalDipilih->toDateString(),
                                        ])) }}"
                                           class="sk-btn sk-btn-sm sk-btn-input">
                                            Input
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="font-bold text-[#542D3D]">{{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum ada data ibu hamil.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="rounded-b-2xl border-t border-[#F1D5E0] bg-white px-4 py-3">
            @php
                $pg = $ibu;
            @endphp

            <x-pagination :paginator="$pg" satuan="data" />
        </div>
    </div>
</div>
@endsection
