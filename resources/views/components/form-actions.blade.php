@props([
    'cancel',
    'submit' => 'Simpan',
    'cancelLabel' => 'Batal',
])

<div {{ $attributes->class('flex flex-wrap justify-end gap-2.5 border-t border-[#F1D5E0] pt-4') }}>
    <a href="{{ $cancel }}" class="sk-btn sk-btn-secondary sk-btn-kecil">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18"/>
        </svg>
        {{ $cancelLabel }}
    </a>

    <button type="submit" class="sk-btn sk-btn-primary sk-btn-kecil">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5"/>
        </svg>
        {{ $submit }}
    </button>
</div>