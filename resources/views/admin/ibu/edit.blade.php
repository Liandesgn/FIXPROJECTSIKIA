@extends('layouts.app')

@section('title', 'Edit Ibu')

@section('content')
<div class="mx-auto w-full max-w-3xl space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#542D3D] sm:text-3xl">Kelola Ibu</h1>
        <p class="mt-1 text-sm font-medium text-slate-700">Manajemen User / Kelola Ibu / Edit</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#F1D5E0] bg-white shadow-sm">
        <div class="border-b border-[#F1D5E0] bg-[#FCE7F0] px-6 py-4">
            <h2 class="text-lg font-bold text-[#542D3D]">Edit Ibu</h2>
            <p class="mt-0.5 text-sm text-slate-600">Perbarui data akun dan data ibu.</p>
        </div>

        <form action="{{ route('admin.ibu.update', $ibu->id) }}" method="POST" class="space-y-6 p-4 sm:p-6">
            @csrf
            @method('PUT')

            @include('admin.ibu.partials.fields', ['ibu' => $ibu])

            <x-form-actions :cancel="route('admin.ibu.index')" />
        </form>
    </div>
</div>
@endsection