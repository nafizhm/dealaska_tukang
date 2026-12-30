<?php

namespace Tests\Feature;

use App\Models\JenisPekerjaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenisPekerjaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access(): void
    {
        $this->get('/jenis-pekerjaan')->assertRedirect('/login');
        $this->postJson('/jenis-pekerjaan', [])->assertUnauthorized();
    }

    public function test_crud_search_sorting_and_decimal_values(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/jenis-pekerjaan')->assertOk();
        $this->postJson('/jenis-pekerjaan', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'nilai_borongan']);
        $data = ['jenis' => 'unit', 'name' => 'Pasang Bata', 'nilai_borongan' => '150000.25', 'keterangan' => 'Per meter'];
        $this->postJson('/jenis-pekerjaan', $data)->assertCreated();
        $item = JenisPekerjaan::firstOrFail();
        $this->getJson('/jenis-pekerjaan/'.$item->id)->assertOk()->assertJsonPath('nilai_borongan', '150000.25')->assertJsonPath('jenis', 'unit');
        $this->getJson('/jenis-pekerjaan/data?search[value]=Bata')->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.number', 1);
        $this->putJson('/jenis-pekerjaan/'.$item->id, ['jenis' => 'non_unit', 'name' => 'Pasang Keramik', 'nilai_borongan' => 200000, 'keterangan' => null])->assertOk();
        $this->assertDatabaseHas('jenis_pekerjaans', ['id' => $item->id, 'name' => 'Pasang Keramik', 'nilai_borongan' => 200000, 'keterangan' => null, 'jenis' => 'non_unit']);
        $this->putJson('/jenis-pekerjaan/'.$item->id, array_replace($data, ['nilai_borongan' => -1]))->assertUnprocessable()->assertJsonValidationErrors('nilai_borongan');
        $this->postJson('/jenis-pekerjaan', array_replace($data, ['jenis' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('jenis');
        $this->deleteJson('/jenis-pekerjaan/'.$item->id)->assertOk();
        $this->assertDatabaseMissing('jenis_pekerjaans', ['id' => $item->id]);
    }
}
