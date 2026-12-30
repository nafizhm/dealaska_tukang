<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\MandorUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MandorProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_mandor_uses_the_mobile_application(): void
    {
        $this->seed(MandorUserSeeder::class);

        $this->from('/login')->post('/login', ['username' => 'mandor', 'password' => '123'])
            ->assertRedirect('/login')->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->get('/mandor')->assertNotFound();
    }

    public function test_mandor_cannot_access_admin_project_routes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'mandor']));
        $project = Proyek::factory()->create();

        $this->get('/progres')->assertForbidden();
        $this->get('/progres/'.$project->id)->assertForbidden();
        $this->postJson('/progres/'.$project->id, ['pengerjaan_persen' => 50])->assertForbidden();
        $this->get('/proyek')->assertForbidden();
    }

    public function test_admin_can_review_mobile_progress(): void
    {
        $project = Proyek::factory()->create(['pengerjaan_persen' => 40]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get('/progres/'.$project->id)->assertOk()->assertSee('40%');
        $this->postJson('/progres/'.$project->id, ['pengerjaan_persen' => 50])->assertCreated();
        $this->assertSame(50.0, (float) $project->fresh()->pengerjaan_persen);
    }
}
