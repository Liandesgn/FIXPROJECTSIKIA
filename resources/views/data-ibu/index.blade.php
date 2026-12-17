
@extends('layouts.app')

@section('title', 'Data Ibu')

@section('content')
@php
    use Illuminate\Support\Facades\Route;

    $isAdmin = $base === 'admin';

    $pg = $ibus instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $ibus : null;
    $nomorAwal = $pg ? ($pg->firstItem() ?? 1) : 1;

    if ($pg) {
        $pg->appends(request()->query());
    }

    $daftarWilayah = collect($wilayahs ?? []);
    $statuses = $statuses ?? \App\Enums\StatusKehamilanEnum::cases();
    $sedangMencari = request()->hasAny(['search', 'status_kehamilan', 'wilayah_kerja_id']);

    $relasi = function ($w, string $nama) {
        if ($w->relationLoaded($nama)) return $w->getRelation($nama);
        return method_exists($w, $nama) ? $w->{$nama}()->first() : null;
    };

    $namaDesa = function ($w) use ($relasi) {
        $d = $w ? $relasi($w, 'kelurahanDesa') : null;

        if (! $d) return null;

        $jenis = ucfirst(strtolower($d->jenis ?? 'Desa'));
        $nama = preg_replace('/^(?:(?:Desa|Kelurahan)\s+)+/i', '', trim($d->nama_kelurahan_desa ?? ''));

        return trim($jenis . ' ' . $nama);
    };

    $labelRw = function ($w) use ($relasi) {
        $rw = $relasi($w, 'rw');

        return $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : 'RW -';
    };

    $labelFilter = function ($w) use ($isAdmin, $namaDesa, $labelRw) {
        return $isAdmin
            ? trim(($namaDesa($w) ?? 'Wilayah') . ' — ' . $labelRw($w))
            : $labelRw($w);
    };

    $placeholderFilter = $isAdmin ? 'Desa/Kelurahan' : 'Semua RW';

    $alamatDari = function ($w) use ($relasi) {
        if (! $w) return '-';

        $kec = $relasi($w, 'kecamatan');
        $desa = $relasi($w, 'kelurahanDesa');
        $rw = $relasi($w, 'rw');
        $rt = $relasi($w, 'rt');

        $kolomKec = $w->getAttribute('kecamatan');
        $kolomDesa = $w->getAttribute('kelurahan');

        $namaKec = $kec?->nama_kecamatan ?? (is_string($kolomKec) && $kolomKec !== '' ? $kolomKec : null);

        $bagian = [];

        if ($namaKec) {
            $bagian[] = $namaKec;
        }

        if ($desa?->nama_kelurahan_desa) {
            $bagian[] = $desa->nama_kelurahan_desa;
        } elseif (is_string($kolomDesa) && $kolomDesa !== '') {
            $bagian[] = $kolomDesa;
        }

        $nomor = array_filter([
            $rt?->nomor_rt ? 'RT ' . $rt->nomor_rt : null,
            $rw?->nomor_rw ? 'RW ' . $rw->nomor_rw : null,
        ]);

        if ($nomor) {
            $bagian[] = implode('/', $nomor);
        }

        return $bagian ? implode(', ', $bagian) : ($w->getAttribute('nama_wilayah') ?: '-');
    };

    $inputClass = 'w-full rounded-xl border-2 border-[#C9517E]/60 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-500 hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';

    $linkDetail = function ($ibu) use ($base) {
        if ($base === 'bidan') {
            return route('bidan.pemeriksaan-ibu.show', $ibu->id) . '?dari=data-ibu';
        }

        return Route::has($base . '.data-ibu.show')
            ? route($base . '.data-ibu.show', $ibu->id)
            : null;
    };

    /*
     * Mengubah kode faktor risiko menjadi keterangan.
     */
    $keteranganFaktor = [
        'T1' => 'Tekanan darah sangat tinggi (minimal 160/110 mmHg).',
        'T2' => 'Terdapat gejala berat yang mengarah pada kemungkinan komplikasi kehamilan.',
        'T3' => 'Tekanan darah tinggi disertai proteinuria minimal +1.',
        'T4' => 'Tekanan darah tinggi sebelum usia kehamilan 20 minggu.',
        'T5' => 'Usia kehamilan 42 minggu atau lebih dan belum melahirkan.',
        'S1' => 'Tekanan darah meningkat tanpa proteinuria pada usia kehamilan 20 minggu atau lebih.',
        'S2' => 'Terdapat proteinuria meskipun tekanan darah normal pada usia kehamilan 20 minggu atau lebih.',
        'S3' => 'Terdapat gejala berat sebelum usia kehamilan 20 minggu dengan tekanan darah normal.',
        'N1' => 'Tidak ditemukan faktor risiko berdasarkan pemeriksaan.',
        'N2' => 'Terdapat proteinuria sebelum usia kehamilan 20 minggu tanpa gejala berat.',
        'L1' => 'Lingkar lengan atas (LILA) kurang dari 23,5 cm.',
        'H1' => 'Kadar hemoglobin (Hb) kurang dari 11 g/dL.',
    ];

    /*
     * Membaca kode dan menampilkan keterangan.
     */
    $formatAlasanPerhatian = function ($alasan) use ($keteranganFaktor) {
        if (! $alasan) {
            return '-';
        }

        $kode = collect(explode(';', $alasan))
            ->map(fn ($item) => trim($item))
            ->filter();

        $hasil = $kode
            ->map(fn ($item) => $keteranganFaktor[$item] ?? null)
            ->filter()
            ->unique()
            ->values();

        return $hasil->isNotEmpty()
            ? $hasil->implode(' ')
            : $alasan;
    };
@endphp

<div class="mx-auto w-full max-w-7xl space-y-5">

    {{-- Judul --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">
                Data Ibu
            </h1>

            @if ($isAdmin)
                <p class="mt-1 text-sm font-medium text-slate-700">
                    Data Master / Data Ibu
                </p>
            @endif
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">

        {{-- Pencarian dan filter --}}
        <div class="border-b border-[#E99AB7] bg-[#FCE7F0] p-3 sm:p-4">
            <form method="GET" action="{{ route($base.'.data-ibu.index') }}" class="flex flex-col gap-3 md:flex-row">

                <div class="relative flex-1">
                    <label for="searchInput" class="sr-only">Cari ibu</label>

                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>

                    <input
                        id="searchInput"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        autocomplete="off"
                        placeholder="Cari nama / NIK"
                        class="{{ $inputClass }} pl-11">
                </div>

                @if ($daftarWilayah->isNotEmpty())
                    <div class="md:w-64">
                        <label for="filterWilayah" class="sr-only">{{ $placeholderFilter }}</label>

                        <select id="filterWilayah" name="wilayah_kerja_id" onchange="this.form.submit()" class="{{ $inputClass }}">
                            <option value="">{{ $placeholderFilter }}</option>

                            @foreach ($daftarWilayah as $w)
                                <option value="{{ $w->id }}" @selected((string) request('wilayah_kerja_id') === (string) $w->id)>
                                    {{ $labelFilter($w) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="md:w-60">
                    <label for="filterStatus" class="sr-only">Filter status kehamilan</label>

                    <select id="filterStatus" name="status_kehamilan" onchange="this.form.submit()" class="{{ $inputClass }}">
                        <option value="">Semua status kehamilan</option>

                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected(request('status_kehamilan') === $s->value)>
                                {{ $s->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="rounded-xl bg-[#C9517E] px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40">
                    Cari
                </button>
            </form>
        </div>

        {{-- Tabel Desktop --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full text-left">
                <thead class="bg-[#FCE7F0] text-xs font-bold uppercase tracking-wide text-[#542D3D]">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3">No</th>
                        <th class="whitespace-nowrap px-4 py-3">Nama Ibu</th>
                        <th class="whitespace-nowrap px-4 py-3">Alamat</th>
                        <th class="whitespace-nowrap px-4 py-3">Status Kehamilan</th>
                        <th class="whitespace-nowrap px-4 py-3">Nama Anak</th>
                        <th class="whitespace-nowrap px-4 py-3">Usia Kehamilan</th>
                        <th class="whitespace-nowrap px-4 py-3">HPL</th>
                        <th class="whitespace-nowrap px-4 py-3">Status Perhatian</th>
                        <th class="whitespace-nowrap px-4 py-3">Alasan Perhatian</th>
                        <th class="whitespace-nowrap px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#F7E6ED]">
                    @forelse ($ibus as $ibu)
                        @php
                            $alamat = $alamatDari($ibu->wilayahKerja);
                            $detail = $linkDetail($ibu);
                        @endphp

                        <tr class="transition-colors hover:bg-[#FCE7F0]/50">
                            <td class="px-4 py-3.5 text-sm font-semibold text-slate-700">
                                {{ $nomorAwal + $loop->index }}
                            </td>

                            <td class="px-4 py-3.5 text-sm font-bold text-[#542D3D]">
                                {{ $ibu->user?->name ?? '-' }}
                                <span class="mt-0.5 block whitespace-nowrap text-xs font-normal text-slate-500">
                                    NIK {{ $ibu->nik ?? '-' }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 text-sm text-slate-800">
                                {{ $alamat }}
                            </td>

                            <td class="px-4 py-3.5">
                                @include('data-ibu.partials.badge', ['status' => $ibu->status_kehamilan])
                            </td>

                            <td class="px-4 py-3.5">
                                @if ($ibu->anak->isNotEmpty())
                                    <div class="space-y-2">
                                        <span class="inline-flex rounded-full bg-[#FCE7F0] px-2.5 py-1 text-xs font-bold text-[#542D3D]">
                                            {{ $ibu->anak->count() }} Anak
                                        </span>

                                        @foreach ($ibu->anak as $anak)
                                            <p class="text-sm text-[#542D3D]">
                                                {{ $loop->iteration }}. {{ $anak->nama_anak }}
                                            </p>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-sm text-slate-500">Belum ada anak</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 text-sm text-slate-800">
                                {{ $ibu->usia_kehamilan_sekarang !== null ? $ibu->usia_kehamilan_sekarang . ' minggu' : '-' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 text-sm text-slate-800">
                                {{ $ibu->hpl?->format('d/m/Y') ?? '-' }}
                            </td>

                            <td class="px-4 py-3.5">
                                @if ($ibu->status_perhatian === 'Perlu Perhatian')
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Perlu Perhatian
                                    </span>
                                @elseif ($ibu->status_perhatian === 'Tidak Perlu Perhatian')
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Tidak Perlu Perhatian
                                    </span>
                                @else
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        Belum Ada Pemeriksaan
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-sm text-slate-800">
                                {{ $formatAlasanPerhatian($ibu->alasan_perhatian) }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="flex items-center justify-center gap-2">
                                    @if ($detail)
                                        <a href="{{ $detail }}" class="inline-flex h-8 items-center justify-center rounded-lg bg-[#C9517E] px-3 text-xs font-bold text-white shadow-sm hover:bg-[#B7436D]">
                                            Detail
                                        </a>
                                    @endif

                                    @if ($isAdmin)
                                        @can('ibu.update')
                                            <a href="{{ route('admin.data-ibu.edit', $ibu) }}" class="inline-flex h-8 items-center justify-center rounded-lg bg-[#E99AB7] px-3 text-xs font-bold text-[#542D3D] shadow-sm hover:bg-[#DD87A8]">
                                                Edit
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-12 text-center">
                                <p class="font-bold text-[#542D3D]">
                                    {{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum ada data ibu.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="divide-y divide-[#F7E6ED] md:hidden">
            @forelse ($ibus as $ibu)
                @php
                    $alamat = $alamatDari($ibu->wilayahKerja);
                    $detail = $linkDetail($ibu);
                @endphp

                <div class="space-y-3 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FCE7F0] text-sm font-bold text-[#542D3D]">
                            {{ $nomorAwal + $loop->index }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="break-words font-bold text-[#542D3D]">
                                {{ $ibu->user?->name ?? '-' }}
                            </p>
                            <p class="mt-1 break-all text-xs text-slate-600">
                                NIK: {{ $ibu->nik ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2 rounded-xl bg-[#FFF8FA] p-3 text-sm">
                        <div>
                            <p class="text-xs text-slate-500">Alamat</p>
                            <p class="font-medium text-slate-800">{{ $alamat }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Status Kehamilan</p>
                            <div class="mt-1">
                                @include('data-ibu.partials.badge', ['status' => $ibu->status_kehamilan])
                            </div>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Nama Anak</p>

                            @if ($ibu->anak->isNotEmpty())
                                <p class="font-medium text-slate-800">
                                    {{ $ibu->anak->count() }} Anak
                                </p>

                                @foreach ($ibu->anak as $anak)
                                    <p class="text-slate-700">
                                        {{ $loop->iteration }}. {{ $anak->nama_anak }}
                                    </p>
                                @endforeach
                            @else
                                <p class="text-slate-500">Belum ada anak</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-slate-500">Usia Kehamilan</p>
                                <p class="font-medium text-slate-800">
                                    {{ $ibu->usia_kehamilan_sekarang !== null ? $ibu->usia_kehamilan_sekarang . ' minggu' : '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500">HPL</p>
                                <p class="font-medium text-slate-800">
                                    {{ $ibu->hpl?->format('d/m/Y') ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Status Perhatian</p>

                            @if ($ibu->status_perhatian === 'Perlu Perhatian')
                                <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                    Perlu Perhatian
                                </span>
                            @elseif ($ibu->status_perhatian === 'Tidak Perlu Perhatian')
                                <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Tidak Perlu Perhatian
                                </span>
                            @else
                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                    Belum Ada Pemeriksaan
                                </span>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Alasan Perhatian</p>
                            <p class="font-medium text-slate-800">
                                {{ $formatAlasanPerhatian($ibu->alasan_perhatian) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2">
                        @if ($detail)
                            <a href="{{ $detail }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-[#C9517E] px-4 text-xs font-bold text-white shadow-sm hover:bg-[#B7436D]">
                                Detail
                            </a>
                        @endif

                        @if ($isAdmin)
                            @can('ibu.update')
                                <a href="{{ route('admin.data-ibu.edit', $ibu) }}" class="inline-flex h-9 items-center justify-center rounded-lg bg-[#E99AB7] px-4 text-xs font-bold text-[#542D3D] shadow-sm hover:bg-[#DD87A8]">
                                    Edit
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center">
                    <p class="font-bold text-[#542D3D]">
                        {{ $sedangMencari ? 'Data tidak ditemukan.' : 'Belum ada data ibu.' }}
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="border-t border-[#F1D5E0] bg-white px-4 py-3">
            @if ($pg)
                @php
                    $awal = max($pg->currentPage() - 1, 1);
                    $akhir = min($pg->currentPage() + 1, $pg->lastPage());
                    $btn = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
                    $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
                @endphp

                <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Navigasi halaman">
                    <p class="text-xs font-medium text-slate-600">
                        Menampilkan {{ $pg->firstItem() ?? 0 }}–{{ $pg->lastItem() ?? 0 }} dari {{ $pg->total() }} data
                    </p>

                    @if ($pg->hasPages())
                        <div class="inline-flex items-center gap-1">
                            @if ($pg->onFirstPage())
                                <span class="{{ $btnOff }}" aria-disabled="true">‹</span>
                            @else
                                <a href="{{ $pg->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="{{ $btn }} text-lg text-[#C9517E]">‹</a>
                            @endif

                            @if ($awal > 1)
                                <a href="{{ $pg->url(1) }}" class="{{ $btn }}">1</a>
                                @if ($awal > 2)
                                    <span class="px-1 text-slate-400">…</span>
                                @endif
                            @endif

                            @for ($i = $awal; $i <= $akhir; $i++)
                                @if ($i === $pg->currentPage())
                                    <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm">
                                        {{ $i }}
                                    </span>
                                @else
                                    <a href="{{ $pg->url($i) }}" class="{{ $btn }}">{{ $i }}</a>
                                @endif
                            @endfor

                            @if ($akhir < $pg->lastPage())
                                @if ($akhir < $pg->lastPage() - 1)
                                    <span class="px-1 text-slate-400">…</span>
                                @endif

                                <a href="{{ $pg->url($pg->lastPage()) }}" class="{{ $btn }}">
                                    {{ $pg->lastPage() }}
                                </a>
                            @endif

                            @if ($pg->hasMorePages())
                                <a href="{{ $pg->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $btn }} text-lg text-[#C9517E]">›</a>
                            @else
                                <span class="{{ $btnOff }}" aria-disabled="true">›</span>
                            @endif
                        </div>
                    @endif
                </nav>
            @endif
        </div>
    </div>
</div>
@endsection
