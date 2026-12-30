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
        Schema::create('proyek_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 20);
            $table->decimal('jumlah', 15, 2);
            $table->decimal('potongan_kasbon', 15, 2)->default(0);
            $table->string('keterangan', 1000)->nullable();
            $table->index(['proyek_id', 'tanggal']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proyek_payments');
    }
};
