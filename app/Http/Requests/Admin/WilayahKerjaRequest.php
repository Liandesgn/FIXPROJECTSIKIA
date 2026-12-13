<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WilayahKerjaRequest extends FormRequest
{
    private function untukSuperAdmin(): bool
    {
        return $this->routeIs('superadmin.wilayah-kerja.*');
    }

    protected function prepareForValidation(): void
    {
        if ($this->untukSuperAdmin()) {
            $desa = $this->input('desa', []);

            if (!is_array($desa)) {
                $desa = [];
            }

            $desa = array_values(array_filter($desa, function ($item) {
                return is_array($item)
                    && !empty($item['kelurahan_desa_id'])
                    && !empty($item['rw_ids'])
                    && is_array($item['rw_ids']);
            }));

            $this->merge(['desa' => $desa]);

            return;
        }

        $wilayah = $this->input('wilayah', []);

        if (!is_array($wilayah)) {
            return;
        }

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
        if ($this->untukSuperAdmin()) {
            $rules = [
                'kecamatan_id' => [
                    'required',
                    'integer',
                    'exists:kecamatan,id',
                ],

                'puskesmas_id' => [
                    'required',
                    'integer',
                    Rule::exists('puskesmas', 'id')
                        ->where('kecamatan_id', $this->input('kecamatan_id')),
                ],

                'desa' => ['required', 'array', 'min:1'],

                'desa.*.kelurahan_desa_id' => [
                    'required',
                    'integer',
                    'distinct',
                    Rule::exists('kelurahan_desa', 'id')
                        ->where('puskesmas_id', $this->input('puskesmas_id'))
                        ->where('kecamatan_id', $this->input('kecamatan_id')),
                ],

                'desa.*.rw_ids' => [
                    'required',
                    'array',
                    'min:1',
                ],

                'desa.*.rw_ids.*' => [
                    'required',
                    'integer',
                    'distinct',
                ],
            ];

            foreach ($this->input('desa', []) as $index => $item) {
                foreach (($item['rw_ids'] ?? []) as $rwIndex => $rwId) {
                    $rules["desa.$index.rw_ids.$rwIndex"][] =
                        Rule::exists('rw', 'id')
                            ->where(
                                'kelurahan_desa_id',
                                $item['kelurahan_desa_id'] ?? null
                            );
                }
            }

            return $rules;
        }

        // Validasi lama untuk Admin tetap dipertahankan.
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

            'kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'puskesmas_id.required' => 'Puskesmas wajib dipilih.',
            'desa.required' => 'Pilih minimal satu desa atau kelurahan.',
            'desa.min' => 'Pilih minimal satu desa atau kelurahan.',
            'desa.*.kelurahan_desa_id.required' => 'Desa/Kelurahan wajib dipilih.',
            'desa.*.kelurahan_desa_id.distinct' => 'Desa/Kelurahan tidak boleh dipilih dua kali.',
            'desa.*.rw_ids.required' => 'Pilih minimal satu RW.',
            'desa.*.rw_ids.min' => 'Pilih minimal satu RW.',
            'desa.*.rw_ids.*.distinct' => 'RW yang sama tidak boleh dipilih dua kali.',
        ];
    }
}
