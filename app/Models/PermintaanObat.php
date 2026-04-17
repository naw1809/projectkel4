<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL PERMINTAAN OBAT - SIAP
 * 
 * Model ini merepresentasikan permintaan obat dari staff ke admin.
 * 
 * Tabel Database: permintaan_obat
 */
class PermintaanObat extends Model
{
    /**
     * Nama tabel eksplisit
     */
    protected $table = 'permintaan_obat';

    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'obat_id',          // ID obat yang diminta
        'batch_obat_id',     // ID batch obat yang diminta
        'user_id',          // ID staff yang membuat permintaan
        'quantity',         // Jumlah yang diminta
        'reason',           // Alasan permintaan
        'status',           // Status: 'pending', 'approved', 'rejected'
        'rejection_reason', // Alasan penolakan
        'processed_by',     // ID admin yang memproses
        'processed_at'      // Waktu pemrosesan
    ];

    /**
     * ATTRIBUTE CASTING
     */
    protected $casts = [
        'processed_at' => 'datetime',
    ];

    // ========================================================================
    // ELOQUENT RELATIONSHIPS
    // ========================================================================

    /**
     * RELASI: Permintaan belongs to satu obat
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }

    /**
     * RELASI: Permintaan belongs to satu batch obat
     */
    public function batchObat(): BelongsTo
    {
        return $this->belongsTo(BatchObat::class, 'batch_obat_id');
    }

    /**
     * RELASI: Permintaan belongs to satu user (staff yang meminta)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * RELASI: Permintaan belongs to satu user (admin yang memproses)
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
