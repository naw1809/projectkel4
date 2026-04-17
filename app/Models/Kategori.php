<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL KATEGORI - SIAP
 * 
 * Model ini merepresentasikan kategori obat (misal: Obat Bebas, Obat Keras, Alat Kesehatan).
 * 
 * Tabel Database: kategori
 */
class Kategori extends Model
{
    /**
     * Nama tabel eksplisit
     */
    protected $table = 'kategori';

    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'name',         // Nama kategori
        'description',  // Deskripsi kategori
        'icon',         // Icon (opsional)
    ];

    /**
     * RELASI: Kategori memiliki banyak obat
     */
    public function obat(): HasMany
    {
        return $this->hasMany(Obat::class, 'kategori_id');
    }
}
