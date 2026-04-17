<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL BATCH OBAT - SIAP
 * 
 * Model ini merepresentasikan batch dari sebuah obat dalam sistem farmasi.
 * 
 * Tabel Database: batch_obat
 */
class BatchObat extends Model
{
    use HasFactory;

    /**
     * Nama tabel eksplisit
     */
    protected $table = 'batch_obat';

    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'obat_id',      // ID obat induk
        'batch_number',  // Nomor Batch
        'expiry_date',   // Tanggal Kadaluwarsa
        'stock'         // Stok untuk batch ini
    ];

    // ========================================================================
    // ELOQUENT RELATIONSHIPS
    // ========================================================================

    /**
     * RELASI: Batch belongs to satu obat induk
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    /**
     * RELASI: Batch memiliki banyak riwayat transaksi
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaction::class, 'batch_obat_id');
    }

    /**
     * RELASI: Batch bisa diminta berkali-kali
     */
    public function permintaan(): HasMany
    {
        return $this->hasMany(PermintaanObat::class, 'batch_obat_id');
    }
}
