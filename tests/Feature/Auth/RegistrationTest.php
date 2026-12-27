<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200)
            ->assertViewIs('auth.register')
            ->assertSee('registerSteps(1)', false)
            ->assertSee('data-step="3"', false);
    }

    public function test_registration_reopens_the_step_with_an_error(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'phone' => '08012345678',
            'username' => 'bad name',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ])->assertSessionHasErrors('username');

        $this->get('/register')->assertOk()->assertSee('registerSteps(2)', false);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'phone' => '08012345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
    }
}
