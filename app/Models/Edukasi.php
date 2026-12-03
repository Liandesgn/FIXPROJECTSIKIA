<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Edukasi extends Model
{
    protected $table = 'materiedukasi';

    protected $primaryKey = 'id_materi';

    protected $fillable = [
        'id_admin',
        'judul',
        'kategori',
        'ringkasan',
        'isi',
        'file_materi',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id');
    }
}
