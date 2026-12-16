<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('anak')?->id;

        return [
            'ibu_id' => ['required', 'integer', Rule::exists('ibu', 'id')],

            'nik_anak' => [
                'required',
                'string',
                'digits:16',
                Rule::unique('anak', 'nik_anak')->ignore($id),
            ],

            'nama_anak' => [
                'required',
                'string',
                'max:100',
                'regex:/^[\pL]+(?:[ ]+[\pL]+)*$/u',
            ],

            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],

            'nama_ayah' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[\pL]+(?:[ ]+[\pL]+)*$/u',
            ],

            'vitamin' => ['nullable', 'string', 'max:255'],

            // Riwayat vaksin awal anak.
            'riwayat_vaksin' => ['nullable', 'array'],

            'riwayat_vaksin.*.id_imunisasi' => [
            'nullable',
            'integer',
        ],

            'riwayat_vaksin.*.id_jadwal_imunisasi' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('jadwal_imunisasi', 'id_jadwal_imunisasi'),
            ],

            'riwayat_vaksin.*.tanggal_pemberian' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'riwayat_vaksin.*.tempat_pemberian' => [
                'nullable',
                'string',
                'max:150',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ($this->input('riwayat_vaksin', []) as $index => $vaksin) {
                if (empty($vaksin['id_jadwal_imunisasi'])) {
                    continue;
                }

                if (empty($vaksin['tanggal_pemberian'])) {
                    $validator->errors()->add(
                        "riwayat_vaksin.$index.tanggal_pemberian",
                        'Tanggal pemberian vaksin wajib diisi.'
                    );
                }

                if (empty($vaksin['tempat_pemberian'])) {
                    $validator->errors()->add(
                        "riwayat_vaksin.$index.tempat_pemberian",
                        'Tempat pemberian vaksin wajib diisi.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'ibu_id.required' => 'Ibu wajib dipilih.',
            'ibu_id.exists' => 'Data ibu tidak ditemukan.',
            'nik_anak.required' => 'NIK anak wajib diisi.',
            'nik_anak.digits' => 'NIK anak harus terdiri dari 16 digit.',
            'nik_anak.unique' => 'NIK anak sudah terdaftar.',
            'nama_anak.required' => 'Nama anak wajib diisi.',
            'nama_anak.regex' => 'Nama anak hanya boleh berisi huruf dan spasi.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak boleh setelah hari ini.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'riwayat_vaksin.*.id_jadwal_imunisasi.exists' => 'Jadwal vaksin tidak ditemukan.',
            'riwayat_vaksin.*.id_jadwal_imunisasi.distinct' => 'Vaksin dengan dosis yang sama tidak boleh dipilih dua kali.',
            'riwayat_vaksin.*.tanggal_pemberian.before_or_equal' => 'Tanggal pemberian tidak boleh setelah hari ini.',
            'riwayat_vaksin.*.tempat_pemberian.max' => 'Tempat pemberian maksimal 150 karakter.',
        ];
    }
}
