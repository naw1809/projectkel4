<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Rename Master Tables
        Schema::rename('categories', 'kategori');
        Schema::rename('units', 'satuan');
        Schema::rename('items', 'obat');
        Schema::rename('item_sizes', 'batch_obat');
        Schema::rename('item_requests', 'permintaan_obat');

        // 2. Rename Foreign Key Columns
        
        // Tabel OBAT
        Schema::table('obat', function (Blueprint $table) {
            $table->renameColumn('category_id', 'kategori_id');
            $table->renameColumn('unit_id', 'satuan_id');
        });

        // Tabel BATCH_OBAT
        Schema::table('batch_obat', function (Blueprint $table) {
            $table->renameColumn('item_id', 'obat_id');
        });

        // Tabel PERMINTAAN_OBAT
        Schema::table('permintaan_obat', function (Blueprint $table) {
            $table->renameColumn('item_id', 'obat_id');
            $table->renameColumn('item_size_id', 'batch_obat_id');
        });

        // Tabel TRANSACTIONS
        Schema::table('transactions', function (Blueprint $table) {
            $table->renameColumn('item_id', 'obat_id');
            $table->renameColumn('item_size_id', 'batch_obat_id');
        });

        // Tabel Lainnya (E-Commerce Pharmacare)
        Schema::table('store_order_items', function (Blueprint $table) {
            $table->renameColumn('item_id', 'obat_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->renameColumn('item_id', 'obat_id');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->renameColumn('item_id', 'obat_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse Column Renames
        Schema::table('cart_items', function (Blueprint $table) { $table->renameColumn('obat_id', 'item_id'); });
        Schema::table('subscriptions', function (Blueprint $table) { $table->renameColumn('obat_id', 'item_id'); });
        Schema::table('store_order_items', function (Blueprint $table) { $table->renameColumn('obat_id', 'item_id'); });
        Schema::table('transactions', function (Blueprint $table) { 
            $table->renameColumn('obat_id', 'item_id'); 
            $table->renameColumn('batch_obat_id', 'item_size_id'); 
        });
        Schema::table('permintaan_obat', function (Blueprint $table) { 
            $table->renameColumn('obat_id', 'item_id'); 
            $table->renameColumn('batch_obat_id', 'item_size_id'); 
        });
        Schema::table('batch_obat', function (Blueprint $table) { $table->renameColumn('obat_id', 'item_id'); });
        Schema::table('obat', function (Blueprint $table) { 
            $table->renameColumn('kategori_id', 'category_id'); 
            $table->renameColumn('satuan_id', 'unit_id'); 
        });

        // Reverse Table Renames
        Schema::rename('permintaan_obat', 'item_requests');
        Schema::rename('batch_obat', 'item_sizes');
        Schema::rename('obat', 'items');
        Schema::rename('satuan', 'units');
        Schema::rename('kategori', 'categories');
    }
};
