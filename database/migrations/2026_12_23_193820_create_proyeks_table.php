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
        Schema::create('proyeks', function (Blueprint $table) {
            $table->id();
            $table->date('tgl_mulai');
            $table->foreignId('jenis_pekerjaan_id')->constrained('jenis_pekerjaans')->restrictOnDelete();
            $table->foreignId('tukang_id')->constrained('tukangs')->restrictOnDelete();
            $table->decimal('nilai_proyek', 15, 2);
            $table->decimal('pembayaran_persen', 5, 2)->default(0);
            $table->decimal('pengerjaan_persen', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proyeks');
    }
};
