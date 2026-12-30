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
        Schema::table('tukangs', function (Blueprint $table): void {
            $table->unsignedInteger('gaji_per_hari')->default(0);
        });

        Schema::create('tukang_payroll_weeks', function (Blueprint $table): void {
            $table->id();
            $table->date('mulai')->unique();
            $table->unsignedInteger('versi')->default(0);
            $table->timestamps();
        });

        Schema::create('tukang_payroll_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('week_id')->constrained('tukang_payroll_weeks')->cascadeOnDelete();
            $table->foreignId('tukang_id')->constrained('tukangs')->restrictOnDelete();
            $table->json('hari');
            $table->unsignedInteger('gaji_per_hari');
            $table->unsignedInteger('tambahan_gaji')->default(0);
            $table->unique(['week_id', 'tukang_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tukang_payroll_entries');
        Schema::dropIfExists('tukang_payroll_weeks');
        Schema::table('tukangs', function (Blueprint $table): void {
            $table->dropColumn('gaji_per_hari');
        });
    }
};
