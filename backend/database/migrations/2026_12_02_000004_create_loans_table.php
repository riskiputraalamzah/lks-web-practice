<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peminjaman alat - inilah bagian FLOW STATUS:
 *   pending -> approved -> returned
 *   pending -> rejected
 * (aturannya ada di App\Enums\LoanStatus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->date('borrow_date');            // tanggal mulai pinjam
            $table->date('due_date');               // rencana tanggal kembali
            $table->string('purpose', 255);         // keperluan
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_note')->nullable(); // alasan tolak / catatan admin
            $table->timestamp('decided_at')->nullable();  // kapan disetujui/ditolak
            $table->timestamp('returned_at')->nullable(); // kapan dikembalikan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
