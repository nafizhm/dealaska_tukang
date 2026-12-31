<?php

namespace Tests\Feature;

use App\Models\Tukang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TukangManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_tukang(): void
    {
        $this->get('/tukang')->assertRedirect('/login');
        $this->postJson('/tukang', [])->assertUnauthorized();
    }

    public function test_only_name_is_required(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/tukang', ['name' => 'Nama Saja'])->assertCreated();
        $this->assertDatabaseHas('tukangs', ['name' => 'Nama Saja', 'phone' => null, 'no_rek_dana' => null, 'address' => null, 'status' => 'aktif']);
    }

    public function test_tukang_crud_search_and_validation(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/tukang')->assertOk();
        $this->postJson('/tukang', [])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $data = ['name' => 'Budi', 'phone' => '081234567890', 'no_rek_dana' => 'DANA 081234567890', 'address' => 'Jalan Melati 1', 'status' => 'aktif'];
        $this->postJson('/tukang', $data)->assertCreated();
        $tukang = Tukang::firstOrFail();
        $this->getJson('/tukang/'.$tukang->id)->assertOk()->assertJsonPath('phone', '081234567890')->assertJsonPath('no_rek_dana', 'DANA 081234567890');
        $this->getJson('/tukang/data?draw=1&search[value]=Budi')->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.number', 1);
        $this->getJson('/tukang/data?search[value]=081234567890')->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->putJson('/tukang/'.$tukang->id, array_replace($data, ['status' => 'non_aktif', 'no_rek_dana' => 'BCA 1234567890']))->assertOk();
        $this->assertDatabaseHas('tukangs', ['id' => $tukang->id, 'status' => 'non_aktif', 'no_rek_dana' => 'BCA 1234567890']);
        $this->getJson('/tukang/data?search[value]=BCA')->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.no_rek_dana', 'BCA 1234567890');
        $this->putJson('/tukang/'.$tukang->id, array_replace($data, ['status' => 'invalid', 'phone' => 'abc']))->assertUnprocessable()->assertJsonValidationErrors(['status', 'phone']);
        $this->putJson('/tukang/'.$tukang->id, array_replace($data, ['no_rek_dana' => str_repeat('1', 101)]))->assertUnprocessable()->assertJsonValidationErrors('no_rek_dana');
        $this->deleteJson('/tukang/'.$tukang->id)->assertOk();
        $this->assertDatabaseMissing('tukangs', ['id' => $tukang->id]);
    }
}
