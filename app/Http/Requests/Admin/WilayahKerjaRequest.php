<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WilayahKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $wilayah = $this->input('wilayah', []);

        if (!is_array($wilayah)) {
            return;
        }

        // Buang formulir yang seluruh field-nya kosong.
        $wilayah = array_filter($wilayah, function ($item) {
            if (!is_array($item)) {
                return false;
            }

            return collect([
                'kecamatan_id',
                'puskesmas_id',
                'kelurahan_desa_id',
                'rw_id',
                'deskripsi',
            ])->contains(function ($field) use ($item) {
                return trim((string) ($item[$field] ?? '')) !== '';
            });
        });

        $this->merge([
            'wilayah' => array_values($wilayah),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'wilayah' => ['required', 'array', 'min:1'],
            'wilayah.*.rw_id' => ['distinct'],
        ];

        foreach ($this->input('wilayah', []) as $index => $item) {
            $rules["wilayah.$index.kecamatan_id"] = [
                'required',
                'integer',
                'exists:kecamatan,id',
            ];

            $rules["wilayah.$index.puskesmas_id"] = [
                'required',
                'integer',
                Rule::exists('puskesmas', 'id')
                    ->where('kecamatan_id', $item['kecamatan_id'] ?? null),
            ];

            $rules["wilayah.$index.kelurahan_desa_id"] = [
                'required',
                'integer',
                Rule::exists('kelurahan_desa', 'id')
                    ->where('kecamatan_id', $item['kecamatan_id'] ?? null)
                    ->where('puskesmas_id', $item['puskesmas_id'] ?? null),
            ];

            $rules["wilayah.$index.rw_id"] = [
                'required',
                'integer',
                'distinct',
                Rule::exists('rw', 'id')
                    ->where('kelurahan_desa_id', $item['kelurahan_desa_id'] ?? null),
                Rule::unique('wilayah_kerja', 'rw_id'),
            ];

            $rules["wilayah.$index.deskripsi"] = [
                'nullable',
                'string',
                'max:1000',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'wilayah.required' => 'Isi minimal satu wilayah terlebih dahulu.',
            'wilayah.min' => 'Isi minimal satu wilayah terlebih dahulu.',
            'wilayah.*.kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'wilayah.*.puskesmas_id.required' => 'Puskesmas wajib dipilih.',
            'wilayah.*.kelurahan_desa_id.required' => 'Kelurahan/Desa wajib dipilih.',
            'wilayah.*.rw_id.required' => 'RW wajib dipilih.',
            'wilayah.*.rw_id.unique' => 'RW tersebut sudah terdaftar sebagai wilayah kerja.',
            'wilayah.*.rw_id.distinct' => 'RW yang sama tidak boleh dimasukkan lebih dari satu kali.',
        ];
    }
}
