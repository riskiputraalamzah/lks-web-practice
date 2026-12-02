<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CRUD #2 - Alat lab. Setiap alat milik satu kategori (relasi many-to-one).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tools', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: kategori TIDAK bisa dihapus selama masih punya alat.
            // (di controller juga dicek dulu supaya pesan errornya ramah)
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();          // contoh: LAB-NET-001
            $table->string('name', 150);
            $table->unsignedInteger('stock')->default(0);  // stok yang TERSEDIA
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tools');
    }
};
