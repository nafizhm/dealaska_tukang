<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_have_a_history_visible_only_to_admins(): void
    {
        $project = Proyek::factory()->create();
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get(route('activity.index'))->assertForbidden();
        $data = ['proyek_id' => $project->id, 'tanggal' => '2026-12-26', 'jenis' => 'pembayaran', 'jumlah' => 25000];
        $this->postJson(route('payments.store'), $data)->assertCreated();
        $payment = $project->payments()->sole();
        $this->putJson(route('payments.update', $payment), array_replace($data, ['jumlah' => 900000]))->assertUnprocessable();
        $this->assertSame('25000.00', $payment->fresh()->jumlah);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Edit', 'successful' => false]);
        $data['jumlah'] = 35000;
        $this->putJson(route('payments.update', $payment), $data)->assertOk();
        $this->deleteJson(route('payments.destroy', $payment))->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('activity.index', ['q' => $project->kode_proyek]))->assertOk()
            ->assertSee($user->username)->assertSee('Hapus')->assertSee('Rp 25.000,00 → Rp 35.000,00')->assertSee('Rp 35.000,00 → —');
    }

    public function test_login_and_logout_are_recorded_without_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->post('/login', ['username' => $admin->username, 'password' => 'salah123'])->assertSessionHasErrors();
        $this->post('/login', ['username' => $admin->username, 'password' => 'password'])->assertRedirect();
        $this->post('/logout')->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'Login', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Logout', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Login', 'user_id' => null, 'successful' => false]);
        $this->assertStringNotContainsString('salah123', DB::table('activity_logs')->get()->toJson());
    }
}
