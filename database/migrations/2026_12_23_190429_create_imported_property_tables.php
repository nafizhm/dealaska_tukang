<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kavling_peta', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_lokasi');
            $table->integer('id_projek')->nullable();
            $table->string('cluster', 100)->default('0');
            $table->string('blok', 10)->nullable();
            $table->string('no', 25)->nullable();
            $table->integer('id_perusahaan')->default('0');
            $table->string('kode_kavling', 15)->nullable();
            $table->decimal('panjang_kanan', 12, 2)->nullable();
            $table->decimal('panjang_kiri', 12, 2)->nullable();
            $table->decimal('lebar_depan', 12, 2)->nullable();
            $table->decimal('lebar_belakang', 12, 2)->nullable();
            $table->decimal('luas_tanah', 11, 1)->nullable();
            $table->decimal('tipe_bangunan', 11, 1)->nullable();
            $table->string('daya_listrik', 15)->nullable();
            $table->decimal('luas_bangunan', 11, 1)->nullable();
            $table->integer('hrg_meter')->nullable();
            $table->longText('rincian_biaya')->nullable();
            $table->bigInteger('hrg_jual')->nullable();
            $table->integer('biaya_surat')->nullable();
            $table->integer('peningkatan_mutu')->nullable();
            $table->string('id_rumah_sikumbang', 50)->nullable();
            $table->string('no_sertifikat', 35)->nullable();
            $table->string('jenis_map', 15)->nullable();
            $table->mediumText('map')->nullable();
            $table->string('matrik', 250)->nullable();
            $table->integer('status')->nullable();
            $table->mediumText('keterangan')->nullable();
            $table->string('atas_nama_surat', 100)->nullable();
            $table->integer('id_customer')->nullable();
            $table->integer('tgl_jatuh_tempo')->nullable();
            $table->integer('stt_cicilan')->nullable();
            $table->string('foto', 255)->nullable();
            $table->integer('status_ready')->default('1');
            $table->index('id_lokasi');
        });
        Schema::create('lokasi_kavling', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_kavling', 200);
            $table->string('nama_singkat', 15);
            $table->text('alamat');
            $table->integer('urutan');
            $table->integer('stt_tampil')->default('0');
            $table->string('header', 100);
            $table->tinyInteger('is_cluster')->default('0');
            $table->string('no_kwitansi', 255);
            $table->string('no_bast', 255);
            $table->string('no_ppjb', 255);
            $table->integer('reset_nomor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kavling_peta');
        Schema::dropIfExists('lokasi_kavling');
    }
};
