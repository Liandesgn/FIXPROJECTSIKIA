@extends('layouts.app')

@section('title', 'Edit Kader')

@section('content')
<div class="mx-auto w-full max-w-3xl space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Kader</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Manajemen User / Kelola Kader / Edit</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">Edit Akun Kader</h2>
            <p class="mt-0.5 text-sm text-slate-600">Perbarui informasi akun dan wilayah kerja kader.</p>
        </div>

        <form action="{{ route('admin.kader.update', $kader->id) }}" method="POST" class="space-y-5 p-4 sm:p-6">
            @csrf
            @method('PUT')

            @include('admin.petugas.partials.fields', [
                'user' => $kader,
                'kelurahans' => $kelurahans
            ])

            <x-form-actions :cancel="route('admin.kader.index')" />
        </form>
    </div>
</div>
@endsection