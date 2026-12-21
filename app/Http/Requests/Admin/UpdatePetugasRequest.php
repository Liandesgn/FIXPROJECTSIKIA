<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\Support\Facades\DB;

class UpdatePetugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bidan = $this->route('bidan');
        $kader = $this->route('kader');

        $userId = $bidan?->id ?? $kader?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL]+(?:[ ]+[\pL]+)*$/u',
                Rule::unique('users', 'name')->ignore($userId),
            ],

            'email' => [
                'required',
                'string',
                'email',
                Rule::unique('users', 'email')->ignore($userId),
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'max:8',
            ],

            'phone' => [
                'required',
                'digits_between:10,13',
                'regex:/^[0-9]+$/',
            ],

            'kelurahan_desa_id' => [
                'required',
                'integer',
                Rule::exists('kelurahan_desa', 'id'),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $kelurahanId = (int) $this->input('kelurahan_desa_id');
                $puskesmasId = $this->user()?->managedPuskesmasId();

                // Pastikan Kelurahan/Desa berada di Puskesmas Admin.
                $wilayahValid = $puskesmasId
                    && DB::table('kelurahan_desa')
                        ->where('id', $kelurahanId)
                        ->where('puskesmas_id', $puskesmasId)
                        ->exists();

                if (! $wilayahValid) {
                    $validator->errors()->add(
                        'kelurahan_desa_id',
                        'Kelurahan/Desa yang dipilih tidak tersedia atau bukan bagian dari Puskesmas Anda.'
                    );

                    return;
                }

               // Satu Kelurahan/Desa hanya boleh memiliki satu Bidan.
if ($this->routeIs('admin.bidan.*')) {
    $userBidan = $this->route('bidan');

    $currentId = $userBidan
        ? DB::table('bidan')
            ->where('user_id', $userBidan->id)
            ->value('id')
        : null;

    $sudahAdaBidan = DB::table('bidan')
        ->where('kelurahan_desa_id', $kelurahanId)
        ->when(
            $currentId !== null,
            fn ($query) => $query->where('id', '!=', $currentId)
        )
        ->exists();

    if ($sudahAdaBidan) {
        $validator->errors()->add(
            'kelurahan_desa_id',
            'Kelurahan/Desa ini sudah memiliki bidan penanggung jawab.'
        );
    }
}

                // Maksimal 5 Kader dalam satu Kelurahan/Desa.
                if ($this->routeIs('admin.kader.*')) {
                    $currentId = $this->route('kader')?->kader?->id;

                    $jumlahKader = DB::table('kader')
                        ->where('kelurahan_desa_id', $kelurahanId)
                        ->when(
                            $currentId,
                            fn ($query) => $query->where('id', '!=', $currentId)
                        )
                        ->count();

                    if ($jumlahKader >= 5) {
                        $validator->errors()->add(
                            'kelurahan_desa_id',
                            'Kelurahan/Desa ini sudah mencapai batas maksimal 5 kader.'
                        );
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.regex' => 'Nama hanya boleh berisi huruf dan spasi. Angka dan simbol tidak diperbolehkan.',
            'name.unique' => 'Nama lengkap sudah digunakan. Gunakan nama lain.',

            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar. Silakan gunakan email lain.',

            'password.min' => 'Password harus tepat 8 karakter.',
            'password.max' => 'Password harus tepat 8 karakter.',

            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.digits_between' => 'Nomor HP harus terdiri dari 10 sampai 13 digit.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',

            'kelurahan_desa_id.required' => 'Wilayah kerja wajib dipilih.',
            'kelurahan_desa_id.exists' => 'Kelurahan/Desa yang dipilih tidak ditemukan.',
        ];
    }
}