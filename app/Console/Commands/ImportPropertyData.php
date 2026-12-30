<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportPropertyData extends Command
{
    protected $signature = 'properties:import {file}';

    protected $description = 'Import data lokasi dan kavling dari SQL ke tabel kosong';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_file($path)) {
            $this->error('File SQL tidak ditemukan.');

            return self::FAILURE;
        }
        if (DB::table('lokasi_kavling')->exists() || DB::table('kavling_peta')->exists()) {
            $this->error('Impor dihentikan: tabel tujuan sudah berisi data.');

            return self::FAILURE;
        }
        $sql = file_get_contents($path);
        preg_match_all('/^INSERT INTO `(lokasi_kavling|kavling_peta)`[^;]*?(?:;(?=\r?\n|$))/ms', $sql, $matches);
        if (! $matches[0]) {
            $this->error('Data lokasi dan kavling tidak ditemukan.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($matches): void {
            foreach ($matches[0] as $statement) {
                DB::unprepared($statement);
            }
            $missing = DB::table('kavling_peta')->leftJoin('lokasi_kavling', 'lokasi_kavling.id', '=', 'kavling_peta.id_lokasi')->whereNull('lokasi_kavling.id')->count();
            if ($missing) {
                throw new \RuntimeException('Relasi lokasi tidak ditemukan. Impor dibatalkan.');
            }
        });
        $this->info('Impor selesai: '.DB::table('lokasi_kavling')->count().' lokasi, '.DB::table('kavling_peta')->count().' kavling.');

        return self::SUCCESS;
    }
}
