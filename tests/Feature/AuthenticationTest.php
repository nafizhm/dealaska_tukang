<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_directed_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/pengaturan/pengguna')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk ke ruang kerja.');
    }

    public function test_valid_credentials_open_the_dashboard_and_allow_logout(): void
    {
        $user = User::factory()->create(['password' => 'Secure123!']);
        $this->post('/login', ['username' => $user->username, 'password' => 'Secure123!', 'remember' => '1'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Statistik proyek');
        $this->get('/login')->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected_without_exposing_passwords(): void
    {
        $user = User::factory()->create();
        $this->from('/login')->post('/login', ['username' => $user->username, 'password' => 'wrong-password'])
            ->assertRedirect('/login')->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertArrayNotHasKey('password', session()->getOldInput());
    }

    public function test_login_attempts_are_limited(): void
    {
        $email = 'limited@example.com';
        RateLimiter::clear($email.'|127.0.0.1');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['username' => $email, 'password' => 'incorrect']);
        }
        $this->post('/login', ['username' => $email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('username');
        $this->assertTrue(RateLimiter::tooManyAttempts($email.'|127.0.0.1', 5));
        $this->assertGuest();
    }

    public function test_login_requires_a_valid_email_and_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['username', 'password']);
    }
}
