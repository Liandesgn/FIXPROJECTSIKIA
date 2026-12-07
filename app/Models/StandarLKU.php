<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarLKU extends Model
{
    protected $table = 'standar_lku';

    protected $fillable = [
        'jenis_kelamin',
        'umur_bulan',
        'median',
    ];

    protected function casts(): array
    {
        return [
            'umur_bulan' => 'integer',
            'median' => 'decimal:2',
        ];
    }
}
