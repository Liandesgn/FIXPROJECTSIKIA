@extends('layouts.app')

@section('title', 'Input Pemeriksaan Anak')

@section('content')
@php
    $fieldClass = 'mt-1.5 w-full rounded-xl border border-[#E99AB7] bg-white px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-[#C9517E] focus:ring-4 focus:ring-[#E99AB7]/40';
    $errorFieldClass = 'mt-1.5 w-full rounded-xl border border-red-400 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-gray-900 outline-none transition placeholder:text-slate-400 focus:border-red-500 focus:ring-4 focus:ring-red-200';
    $lockedClass = 'mt-1.5 w-full cursor-not-allowed rounded-xl border border-[#F1D5E0] bg-slate-100 px-3.5 py-2.5 text-sm font-semibold text-slate-700 outline-none sm:w-56';
    $labelClass = 'text-sm font-semibold text-[#542D3D]';
    $errorClass = 'mt-1 text-xs font-medium text-red-600';
    $star = '<span class="text-[#C9517E]">*</span>';

    $field = fn (string $nama) => $errors->has($nama) ? $errorFieldClass : $fieldClass;

    // Judul mengikuti role
    $untukBidan = ($base ?? null) === 'bidan';
    $judul = ($untukBidan ? 'Input Pemeriksaan ' : 'Input Pengukuran ') . $anak->nama_anak;
    $remahRoti = ($untukBidan ? 'Posyandu' : 'Pendataan Posyandu') . ' / Input';

    // Pemeriksaan dilakukan pada hari ini, tidak bergantung pada jadwal Posyandu
    $tanggalPemeriksaan = now()->toDateString();

    // Umur anak dihitung berdasarkan tanggal pemeriksaan hari ini
    $umurBulan = $anak->tgl_lahir
        ? (int) \Carbon\Carbon::parse($anak->tgl_lahir)->diffInMonths(
            \Carbon\Carbon::parse($tanggalPemeriksaan)
        )
        : null;

    $namaIbu = $anak->ibu?->user?->name ?? '-';
@endphp

<div class="mx-auto w-full max-w-4xl space-y-5">

    {{-- Judul --}}
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">{{ $judul }}</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">{{ $remahRoti }}</p>
    </div>

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <div class="flex items-center gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
            </svg>
            Data belum valid. Mohon perbaiki isian yang ditandai.
        </div>
    @endif

    {{-- Form pemeriksaan --}}
    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm transition duration-200 hover:border-[#E99AB7] hover:shadow-md">
        <form method="POST"
             action="{{ route($base . '.data-posyandu.pemeriksaan.store', [
                'kegiatan' => $kegiatan->id,
                'anak' => $anak->id,
            ]) }}"
              class="space-y-5 p-4 sm:p-6">
            @csrf

            {{-- Identitas anak --}}
            <div class="border-b border-[#F1D5E0] pb-4 text-sm text-slate-700">
                <span class="font-semibold text-slate-600">Anak :</span>
                <span class="ml-1 font-bold text-[#542D3D]">{{ $anak->nama_anak }}</span>
                <span class="mx-1.5 text-slate-400">-</span>
                <span class="font-bold text-[#542D3D]">{{ $umurBulan !== null ? $umurBulan . ' bulan' : '-' }}</span>
                <span class="mx-1.5 text-slate-400">-</span>
                <span class="font-semibold text-slate-600">Ibu:</span>
                <span class="ml-1 font-bold text-[#542D3D]">{{ $namaIbu }}</span>
                <span class="mx-3 text-[#E99AB7]">|</span>
                <span class="font-semibold text-slate-600">Jenis Kegiatan :</span>
                <span class="ml-1 font-bold uppercase text-[#542D3D]">{{ $kegiatan?->jenis_kegiatan ?? '-' }}</span>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div class="sm:col-span-2">
                    <label for="tgl_pemeriksaan" class="{{ $labelClass }}">Tanggal Pemeriksaan</label>
                    <input type="date"
                           id="tgl_pemeriksaan"
                           name="tgl_pemeriksaan"
                           readonly
                           value="{{ old('tgl_pemeriksaan', $tanggalPemeriksaan) }}"
                           class="{{ $lockedClass }}">
                    @error('tgl_pemeriksaan')
                        <p class="{{ $errorClass }}">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="berat_badan" class="{{ $labelClass }}">Berat Badan (kg) {!! $star !!}</label>
                    <input type="number"
                           step="0.01"
                           min="0.1"
                           max="100"
                           id="berat_badan"
                           name="berat_badan"
                           value="{{ old('berat_badan') }}"
                           required
                           placeholder="Contoh: 12.50"
                           class="{{ $field('berat_badan') }}">
                    @error('berat_badan')
                        <p class="{{ $errorClass }}">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tinggi_badan" class="{{ $labelClass }}">Tinggi Badan (cm) {!! $star !!}</label>
                    <input type="number"
                           step="0.01"
                           min="1"
                           max="200"
                           id="tinggi_badan"
                           name="tinggi_badan"
                           value="{{ old('tinggi_badan') }}"
                           required
                           placeholder="Contoh: 85.50"
                           class="{{ $field('tinggi_badan') }}">
                    @error('tinggi_badan')
                        <p class="{{ $errorClass }}">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="lingkar_kepala" class="{{ $labelClass }}">Lingkar Kepala (cm)</label>
                    <input type="number"
                           step="0.01"
                           min="1"
                           max="100"
                           id="lingkar_kepala"
                           name="lingkar_kepala"
                           value="{{ old('lingkar_kepala') }}"
                           placeholder="Contoh: 45.00"
                           class="{{ $field('lingkar_kepala') }}">
                    @error('lingkar_kepala')
                        <p class="{{ $errorClass }}">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="lila" class="{{ $labelClass }}">LILA (cm)</label>
                    <input type="number"
                           step="0.01"
                           min="1"
                           max="100"
                           id="lila"
                           name="lila"
                           value="{{ old('lila') }}"
                           placeholder="Contoh: 15.00"
                           class="{{ $field('lila') }}">
                    @error('lila')
                        <p class="{{ $errorClass }}">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="catatan" class="{{ $labelClass }}">Catatan</label>
                    <textarea id="catatan"
                              name="catatan"
                              rows="2"
                              placeholder="Tuliskan catatan pemeriksaan (jika ada)"
                              class="{{ $field('catatan') }}">{{ old('catatan') }}</textarea>
                    @error('catatan')
                        <p class="{{ $errorClass }}">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Vaksin dan vitamin: diisi Bidan --}}
            <div class="grid grid-cols-1 gap-5 border-t border-[#F1D5E0] pt-5 sm:grid-cols-2">
                <div>
                    <span class="{{ $labelClass }}">Vaksin</span>
                    <input type="text" disabled value="Belum diisi" class="{{ $lockedClass }}">
                </div>
                <div>
                    <span class="{{ $labelClass }}">Vitamin</span>
                    <input type="text" disabled value="Belum diisi" class="{{ $lockedClass }}">
                </div>
            </div>

            {{-- Tombol --}}
            <div class="flex flex-col-reverse gap-3 border-t border-[#F1D5E0] pt-5 sm:flex-row sm:justify-end">
              <a href="{{ route($base . '.data-posyandu.index', ['kegiatan' => $kegiatan->id]) }}"
                   class="inline-flex w-full justify-center rounded-xl border-2 border-[#E99AB7] bg-white px-6 py-3 text-sm font-semibold text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/30 sm:w-auto">
                    Batal
                </a>

                <button type="submit"
                        class="inline-flex w-full justify-center rounded-xl bg-[#C9517E] px-8 py-3 text-sm font-semibold text-white shadow-md shadow-[#C9517E]/25 transition hover:bg-[#B7436D] focus:outline-none focus:ring-4 focus:ring-[#E99AB7]/40 sm:w-auto">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection