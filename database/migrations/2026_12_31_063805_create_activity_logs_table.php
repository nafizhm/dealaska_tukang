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
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('created_at')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->text('actor');
            $table->string('action')->index();
            $table->string('subject');
            $table->boolean('successful');
            $table->longText('details');
            $table->ipAddress('ip')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
