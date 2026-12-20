{{--
    Komponen pagination SI-KIA.
    Letakkan di: resources/views/components/pagination.blade.php
    Pemakaian  : <x-pagination :paginator="$pg" satuan="data" />
    satuan     : kata di akhir kalimat "Menampilkan 1–10 dari 25 {satuan}" (data, materi, notifikasi, Puskesmas, dst.)
--}}
@props(['paginator', 'satuan' => 'data'])

@php
    $pg     = $paginator;
    $awal   = max($pg->currentPage() - 1, 1);
    $akhir  = min($pg->currentPage() + 1, $pg->lastPage());
    $btn    = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-[#F1D5E0] bg-white px-2 text-sm font-semibold text-[#542D3D] transition hover:bg-[#FCE7F0]';
    $btnOff = 'inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-[#F1D5E0] bg-white text-lg text-slate-300';
@endphp

<nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Navigasi halaman">
    <p class="text-xs font-medium text-slate-600">
        Menampilkan {{ $pg->firstItem() ?? 0 }}–{{ $pg->lastItem() ?? 0 }} dari {{ $pg->total() }} {{ $satuan }}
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
                @if ($awal > 2) <span class="px-1 text-slate-400">…</span> @endif
            @endif

            @for ($i = $awal; $i <= $akhir; $i++)
                @if ($i === $pg->currentPage())
                    <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-[#C9517E] px-2 text-sm font-bold text-white shadow-sm">{{ $i }}</span>
                @else
                    <a href="{{ $pg->url($i) }}" class="{{ $btn }}">{{ $i }}</a>
                @endif
            @endfor

            @if ($akhir < $pg->lastPage())
                @if ($akhir < $pg->lastPage() - 1) <span class="px-1 text-slate-400">…</span> @endif
                <a href="{{ $pg->url($pg->lastPage()) }}" class="{{ $btn }}">{{ $pg->lastPage() }}</a>
            @endif

            @if ($pg->hasMorePages())
                <a href="{{ $pg->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $btn }} text-lg text-[#C9517E]">›</a>
            @else
                <span class="{{ $btnOff }}" aria-disabled="true">›</span>
            @endif
        </div>
    @endif
</nav>