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
        Schema::table('proyek_weekly_pay_plans', function (Blueprint $table): void {
            $table->unsignedBigInteger('jumlah_disetujui')->nullable()->after('jumlah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proyek_weekly_pay_plans', function (Blueprint $table): void {
            $table->dropColumn('jumlah_disetujui');
        });
    }
};
