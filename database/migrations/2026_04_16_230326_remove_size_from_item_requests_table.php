<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Hapus kolom 'size' (warisan sistem inventaris lama) dari tabel item_requests.
     * Referensi batch obat sekarang menggunakan item_size_id (FK ke item_sizes).
     */
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropColumn('size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->string('size')->nullable()->after('item_id');
        });
    }
};
