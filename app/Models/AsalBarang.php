<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsalBarang extends Model
{
    protected $table = 'asal_barang';

    protected $primaryKey = 'id_asal';

    protected $fillable = [
        'kode_asal',
        'nama_asal',
        'negara_asal',
        'kontak',
        'alamat',
    ];

    public function label(): string
    {
        return collect([ucfirst($this->jenis_asal ?? ''), $this->asal_negara, $this->sumber_lokal])
            ->filter()
            ->implode(' - ');
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_asal', 'id_asal');
    }
}
