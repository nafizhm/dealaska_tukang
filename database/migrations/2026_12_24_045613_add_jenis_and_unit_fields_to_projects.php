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
        Schema::table('jenis_pekerjaans', function (Blueprint $table): void {
            $table->string('jenis', 20)->default('non_unit');
        });
        Schema::table('proyeks', function (Blueprint $table): void {
            $table->unsignedInteger('lokasi_id')->nullable();
            $table->unsignedInteger('kavling_id')->nullable();
            $table->foreign('lokasi_id')->references('id')->on('lokasi_kavling')->restrictOnDelete();
            $table->foreign('kavling_id')->references('id')->on('kavling_peta')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proyeks', function (Blueprint $table): void {
            $table->dropForeign(['lokasi_id']);
            $table->dropForeign(['kavling_id']);
            $table->dropColumn(['lokasi_id', 'kavling_id']);
        });
        Schema::table('jenis_pekerjaans', function (Blueprint $table): void {
            $table->dropColumn('jenis');
        });
    }
};
