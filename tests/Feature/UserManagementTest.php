<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'username' => 'anggota', 'name' => 'Anggota Tim', 'email' => 'anggota@example.com', 'role' => 'user',
            'password' => 'Secure123!', 'password_confirmation' => 'Secure123!',
        ], $overrides);
    }

    public function test_user_management_requires_login_and_administrator_access(): void
    {
        $target = User::factory()->create();
        $urls = ['/pengaturan/pengguna', '/pengaturan/pengguna/data', '/pengaturan/pengguna/'.$target->id];
        foreach ($urls as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        $this->postJson('/pengaturan/pengguna', $this->payload())->assertUnauthorized();
        $this->actingAs($target)->get('/dashboard')->assertOk()->assertDontSee('Pengaturan pengguna');
        foreach ($urls as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->postJson('/pengaturan/pengguna', $this->payload())->assertForbidden();
        $this->putJson('/pengaturan/pengguna/'.$target->id, $this->payload())->assertForbidden();
        $this->deleteJson('/pengaturan/pengguna/'.$target->id)->assertForbidden();
    }

    public function test_administrator_can_create_read_edit_and_delete_users(): void
    {
        $this->actingAs($this->administrator());
        $this->get('/pengaturan/pengguna')->assertOk();
        $this->postJson('/pengaturan/pengguna', $this->payload())->assertCreated();
        $user = User::where('email', 'anggota@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Secure123!', $user->password));
        $this->getJson('/pengaturan/pengguna/'.$user->id)->assertOk()
            ->assertJsonPath('name', 'Anggota Tim')->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');
        $originalHash = $user->password;
        $this->putJson('/pengaturan/pengguna/'.$user->id, $this->payload([
            'name' => 'Nama Diperbarui', 'role' => 'admin', 'password' => '', 'password_confirmation' => '',
        ]))->assertOk();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Diperbarui', 'role' => 'admin', 'password' => $originalHash]);
        $this->deleteJson('/pengaturan/pengguna/'.$user->id)->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_datatable_search_pagination_ordering_and_row_numbers(): void
    {
        $this->actingAs($this->administrator());
        User::factory()->create(['name' => 'Anggota A', 'email' => 'a@example.com']);
        User::factory()->create(['name' => 'Anggota B', 'email' => 'b@example.com']);
        $query = http_build_query(['draw' => 7, 'start' => 1, 'length' => 1, 'search' => ['value' => 'Anggota'], 'order' => [['column' => 1, 'dir' => 'asc']]]);
        $this->getJson('/pengaturan/pengguna/data?'.$query)->assertOk()
            ->assertJsonPath('draw', 7)->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('recordsFiltered', 2)->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Anggota B')->assertJsonPath('data.0.number', 2)
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_validation_rejects_duplicate_email_weak_password_and_unknown_roles(): void
    {
        $admin = $this->administrator();
        $this->actingAs($admin)->postJson('/pengaturan/pengguna', $this->payload([
            'email' => $admin->email, 'password' => 'weak', 'password_confirmation' => 'different', 'role' => 'owner',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['email', 'password', 'role']);
        $this->postJson('/pengaturan/pengguna', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'role', 'password']);
    }

    public function test_administrator_cannot_delete_or_demote_their_own_account(): void
    {
        $admin = $this->administrator();
        $this->actingAs($admin)->deleteJson('/pengaturan/pengguna/'.$admin->id)->assertUnprocessable();
        $this->putJson('/pengaturan/pengguna/'.$admin->id, $this->payload([
            'email' => $admin->email, 'password' => null, 'password_confirmation' => null,
        ]))->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_password_changes_invalidate_old_sessions_and_remember_tokens(): void
    {
        $user = User::factory()->create(['remember_token' => 'previous-token']);
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->administrator())->putJson('/pengaturan/pengguna/'.$user->id, $this->payload([
            'email' => $user->email, 'password' => 'Changed123!', 'password_confirmation' => 'Changed123!',
        ]))->assertOk();
        $this->assertTrue(Hash::check('Changed123!', $user->fresh()->password));
        $this->assertNull($user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
    }

    public function test_deleted_users_sessions_are_removed(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'deleted-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->administrator())->deleteJson('/pengaturan/pengguna/'.$user->id)->assertOk();
        $this->assertDatabaseMissing('sessions', ['id' => 'deleted-session']);
    }
}
