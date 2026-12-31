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
        Schema::table('proyeks', function (Blueprint $table): void {
            $table->string('kode_proyek', 40)->nullable()->after('id');
        });

        DB::table('proyeks')->select(['id', 'tgl_mulai'])->orderBy('id')->chunkById(200, function ($projects): void {
            foreach ($projects as $project) {
                DB::table('proyeks')->where('id', $project->id)->update([
                    'kode_proyek' => 'PRJ-'.str_replace('-', '', (string) $project->tgl_mulai).'-'.str_pad((string) $project->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
        });

        Schema::table('proyeks', function (Blueprint $table): void {
            $table->unique('kode_proyek');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proyeks', function (Blueprint $table): void {
            $table->dropUnique(['kode_proyek']);
            $table->dropColumn('kode_proyek');
        });
    }
};
