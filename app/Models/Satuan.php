<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL SATUAN - SIAP
 * 
 * Model ini merepresentasikan satuan obat (misal: botol, tablet, strip).
 * 
 * Tabel Database: satuan
 */
class Satuan extends Model
{
    /**
     * Nama tabel eksplisit
     */
    protected $table = 'satuan';

    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'name',     // Nama satuan (contoh: Botol)
        'symbol',   // Simbol satuan (contoh: btl)
    ];

    /**
     * RELASI: Satuan memiliki banyak obat
     */
    public function obat(): HasMany
    {
        return $this->hasMany(Obat::class, 'satuan_id');
    }
}
