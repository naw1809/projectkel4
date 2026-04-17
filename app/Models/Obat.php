<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL OBAT (MEDICINE) - SIAP
 * 
 * Model ini merepresentasikan obat atau alat kesehatan dalam sistem farmasi.
 * 
 * Tabel Database: obat
 */
class Obat extends Model
{
    /**
     * Nama tabel yang didefinisikan secara eksplisit
     * 
     * @var string
    */
    protected $table = 'obat';

    /**
     * MASS ASSIGNMENT
     */
    protected $fillable = [
        'code',             // Kode obat (unik)
        'name',             // Nama obat
        'generic_name',      // Nama Generik
        'manufacturer',      // Produsen
        'size',             // Ringkasan Batch (legacy field, format string)
        'kategori_id',      // ID kategori (FK ke tabel kategori)
        'satuan_id',        // ID satuan (FK ke tabel satuan)
        'stock',            // TOTAL stok dari semua batch
        'price',            // Harga
        'description',      // Deskripsi
        'requires_prescription',
        'image_path',
    ];

    // ========================================================================
    // ELOQUENT RELATIONSHIPS
    // ========================================================================

    /**
     * RELASI: Obat belongs to satu kategori
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * RELASI: Obat belongs to satu satuan
     */
    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    /**
     * RELASI: Obat memiliki banyak batch
     */
    public function batches(): HasMany
    {
        return $this->hasMany(BatchObat::class, 'obat_id');
    }

    /**
     * RELASI: Obat memiliki banyak riwayat transaksi
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaction::class, 'obat_id');
    }

    /**
     * RELASI: Obat memiliki banyak permintaan
     */
    public function permintaan(): HasMany
    {
        return $this->hasMany(PermintaanObat::class, 'obat_id');
    }

    // ========================================================================
    // PHARMACARE E-COMMERCE RELATIONSHIPS
    // ========================================================================

    public function storeOrderItems(): HasMany
    {
        return $this->hasMany(StoreOrderItem::class, 'obat_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'obat_id');
    }
}
