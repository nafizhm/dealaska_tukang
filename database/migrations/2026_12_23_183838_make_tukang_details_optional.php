<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tukangs', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->change();
            $table->text('address')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tukangs')->whereNull('phone')->update(['phone' => '']);
        DB::table('tukangs')->whereNull('address')->update(['address' => '']);
        Schema::table('tukangs', function (Blueprint $table) {
            $table->string('phone', 30)->nullable(false)->change();
            $table->text('address')->nullable(false)->change();
        });
    }
};
