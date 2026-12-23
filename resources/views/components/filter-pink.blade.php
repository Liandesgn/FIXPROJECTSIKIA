@props([
    'name',
    'label' => null,
    'placeholder' => 'Semua',
    'options' => [],
    'selected' => null,
    'submit' => false,
    'search' => null,
    'panelClass' => '',
])

@php
    $opts       = collect($options)->values();
    $selected   = (string) ($selected ?? '');
    $aktif      = $opts->first(fn ($o) => (string) $o['value'] === $selected);
    $pakaiCari  = $search ?? $opts->count() > 8;
    $kelompok   = $opts->groupBy(fn ($o) => $o['group'] ?? '');
    $punyaGrup  = $kelompok->keys()->filter()->isNotEmpty();
    $idUnik     = 'fp-' . $name . '-' . substr(md5($name . $placeholder), 0, 6);
@endphp

<div data-fp data-submit="{{ $submit ? '1' : '0' }}" class="relative">
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}" data-fp-input>

    <button type="button" data-fp-btn
            aria-haspopup="listbox" aria-expanded="false" aria-controls="{{ $idUnik }}"
            @if ($label) aria-label="{{ $label }}" @endif
            class="flex w-full items-center justify-between gap-2 rounded-xl border-2 {{ $aktif ? 'border-[#C9517E] bg-[#FFF7FA]' : 'border-[#C9517E]/60 bg-white' }} px-3.5 py-2.5 text-left text-sm font-semibold text-[#542D3D] outline-none transition hover:border-[#C9517E] focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40">
        <span data-fp-text class="min-w-0 flex-1 truncate">{{ $aktif['label'] ?? $placeholder }}@if (! empty($aktif['badge'])) · {{ $aktif['badge'] }}@endif</span>
        <svg data-fp-chevron class="h-4 w-4 shrink-0 text-[#C9517E] transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
        </svg>
    </button>

    <div data-fp-panel id="{{ $idUnik }}"
         class="absolute left-0 right-0 top-full z-40 mt-2 hidden overflow-hidden rounded-xl border border-[#E99AB7] bg-white shadow-xl shadow-[#C9517E]/15 {{ $panelClass }}">

        @if ($pakaiCari)
            <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] p-2">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    <input type="search" data-fp-search autocomplete="off" placeholder="Ketik untuk mencari"
                           class="w-full rounded-lg border border-[#E99AB7] bg-white py-2 pl-9 pr-3 text-sm font-medium text-[#542D3D] outline-none placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-2 focus:ring-[#E99AB7]/40">
                </div>
            </div>
        @endif

        <ul role="listbox" class="max-h-72 overflow-y-auto p-1.5">
            <li data-fp-item>
                <button type="button" role="option" data-value="" data-text="{{ $placeholder }}"
                        aria-selected="{{ $selected === '' ? 'true' : 'false' }}"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition hover:bg-[#FCE7F0] {{ $selected === '' ? 'bg-[#FCE7F0] font-bold text-[#542D3D]' : 'font-semibold text-[#542D3D]' }}">
                    <span>{{ $placeholder }}</span>
                    @if ($selected === '') <span class="text-[#C9517E]">✓</span> @endif
                </button>
            </li>

            @foreach ($kelompok as $namaGrup => $isi)
                <li data-fp-group>
                    @if ($punyaGrup && $namaGrup !== '')
                        <p class="mt-1.5 flex items-center gap-2 px-3 pb-1 pt-2 text-[11px] font-bold uppercase tracking-wide text-[#C9517E]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#C9517E]"></span>{{ $namaGrup }}
                        </p>
                    @endif

                    <ul>
                        @foreach ($isi as $o)
                            @php $dipilih = (string) $o['value'] === $selected; @endphp
                            <li data-fp-item data-cari="{{ \Illuminate\Support\Str::lower(($namaGrup ?? '') . ' ' . $o['label'] . ' ' . ($o['badge'] ?? '')) }}">
                                <button type="button" role="option"
                                        data-value="{{ $o['value'] }}"
                                        data-text="{{ $o['label'] }}{{ ! empty($o['badge']) ? ' · ' . $o['badge'] : '' }}"
                                        aria-selected="{{ $dipilih ? 'true' : 'false' }}"
                                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm text-[#542D3D] transition hover:bg-[#FCE7F0] {{ $dipilih ? 'bg-[#FCE7F0] font-bold' : 'font-medium' }} {{ $punyaGrup && $namaGrup !== '' ? 'pl-5' : '' }}">
                                    <span class="min-w-0 truncate">{{ $o['label'] }}</span>
                                    <span class="flex shrink-0 items-center gap-2">
                                        @if (! empty($o['badge']))
                                            <span class="rounded-full bg-[#FCE7F0] px-2 py-0.5 text-[11px] font-bold text-[#B7436D] {{ $dipilih ? 'bg-white' : '' }}">{{ $o['badge'] }}</span>
                                        @endif
                                        @if ($dipilih) <span class="text-[#C9517E]">✓</span> @endif
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach

            <li data-fp-kosong class="hidden px-3 py-4 text-center text-sm text-slate-500">Tidak ditemukan.</li>
        </ul>
    </div>
</div>

@once
    @push('scripts')
    <script>
    (function () {
        function init(root) {
            if (root.dataset.fpReady) return;
            root.dataset.fpReady = '1';

            const btn = root.querySelector('[data-fp-btn]');
            const panel = root.querySelector('[data-fp-panel]');
            const input = root.querySelector('[data-fp-input]');
            const teks = root.querySelector('[data-fp-text]');
            const chevron = root.querySelector('[data-fp-chevron]');
            const cari = root.querySelector('[data-fp-search]');
            const kosong = root.querySelector('[data-fp-kosong]');

            const buka = () => {
                panel.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
                chevron.classList.add('rotate-180');
                if (cari) { cari.value = ''; saring(); setTimeout(() => cari.focus(), 30); }
                const aktif = panel.querySelector('[aria-selected="true"][data-value]:not([data-value=""])');
                if (aktif) aktif.scrollIntoView({ block: 'nearest' });
            };
            const tutup = () => {
                panel.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                chevron.classList.remove('rotate-180');
            };

            function saring() {
                const kata = (cari?.value || '').trim().toLowerCase();
                let ada = 0;
                root.querySelectorAll('[data-fp-group]').forEach(function (g) {
                    let tampil = 0;
                    g.querySelectorAll('[data-fp-item]').forEach(function (li) {
                        const cocok = !kata || (li.dataset.cari || '').includes(kata);
                        li.classList.toggle('hidden', !cocok);
                        if (cocok) tampil++;
                    });
                    g.classList.toggle('hidden', tampil === 0);
                    ada += tampil;
                });
                kosong.classList.toggle('hidden', ada > 0 || !kata);
            }

            btn.addEventListener('click', () => panel.classList.contains('hidden') ? buka() : tutup());
            cari?.addEventListener('input', saring);

            panel.addEventListener('click', function (e) {
                const o = e.target.closest('[data-value]');
                if (!o) return;
                input.value = o.dataset.value;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                teks.textContent = o.dataset.text;
                tutup();
                if (root.dataset.submit === '1') {
                    const f = root.closest('form');
                    f && (f.requestSubmit ? f.requestSubmit() : f.submit());
                }
            });

            document.addEventListener('click', e => { if (!root.contains(e.target)) tutup(); });
            root.addEventListener('keydown', e => { if (e.key === 'Escape') { tutup(); btn.focus(); } });
        }

        document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-fp]').forEach(init));
    })();
    </script>
    @endpush
@endonce