<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PropertyDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_read_imported_data(): void
    {
        $this->get('/lokasi')->assertRedirect('/login');
        $this->getJson('/kavling/data-import')->assertUnauthorized();
        $this->getJson('/kavling/detail/1')->assertUnauthorized();
    }

    public function test_locations_kavling_search_filter_and_detail(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([1, 2] as $id) {
            DB::table('lokasi_kavling')->insert(['id' => $id, 'nama_kavling' => 'Lokasi '.$id, 'nama_singkat' => 'L'.$id, 'alamat' => 'Alamat', 'urutan' => $id, 'header' => '', 'no_kwitansi' => '', 'no_bast' => '', 'no_ppjb' => '', 'reset_nomor' => 0]);
        }
        DB::table('kavling_peta')->insert([['id' => 1, 'id_lokasi' => 1, 'kode_kavling' => 'A-01', 'luas_tanah' => 100, 'hrg_jual' => 150000000], ['id' => 2, 'id_lokasi' => 2, 'kode_kavling' => 'B-01', 'luas_tanah' => 120, 'hrg_jual' => 170000000]]);
        $this->get('/lokasi')->assertOk();
        $this->get('/kavling')->assertOk();
        $this->getJson('/lokasi/data-import')->assertOk()->assertJsonPath('recordsTotal', 2)->assertJsonPath('data.0.kavlings_count', 1);
        $this->getJson('/kavling/data-import?lokasi=2')->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.kode_kavling', 'B-01')->assertJsonPath('data.0.lokasi_nama', 'Lokasi 2');
        $this->getJson('/kavling/data-import?search[value]=A-01')->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->getJson('/kavling/detail/1')->assertOk()->assertJsonPath('kode_kavling', 'A-01')->assertJsonPath('lokasi', 'Lokasi 1');
        $this->getJson('/kavling/detail/999')->assertNotFound();
        $this->artisan('properties:import', ['file' => storage_path('app/imports/dealsaka.sql')])->assertFailed();
        $this->assertDatabaseCount('kavling_peta', 2);
    }
}
