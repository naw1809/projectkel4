<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL TRANSACTION (TRANSAKSI)
 * 
 * Model ini merepresentasikan transaksi pergerakan stok obat.
 * 
 * Tabel Database: transactions
 */
class Transaction extends Model
{
    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'obat_id',      // ID obat yang ditransaksikan
        'batch_obat_id', // ID batch obat yang ditransaksikan
        'user_id',      // ID user yang membuat transaksi
        'type',         // Tipe: 'in' (masuk) atau 'out' (keluar)
        'quantity',     // Jumlah obat
        'date',         // Tanggal transaksi
        'note'          // Catatan tambahan
    ];

    /**
     * ATTRIBUTE CASTING
     */
    protected $casts = [
        'date' => 'date',
    ];

    // ========================================================================
    // ELOQUENT RELATIONSHIPS
    // ========================================================================

    /**
     * RELASI: Transaksi belongs to satu obat
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    /**
     * RELASI: Transaksi belongs to satu user
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * RELASI: Transaksi belongs to satu batch obat
     */
    public function batchObat(): BelongsTo
    {
        return $this->belongsTo(BatchObat::class, 'batch_obat_id');
    }
}