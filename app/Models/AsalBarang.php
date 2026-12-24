<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsalBarang extends Model
{
    protected $table = 'asal_barang';

    protected $primaryKey = 'id_asal';

    protected $fillable = [
        'jenis_asal',
        'asal_negara',
        'sumber_lokal',
    ];

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_asal', 'id_asal');
    }
}
