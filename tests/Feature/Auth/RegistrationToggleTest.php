<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Przełącznik FEATURE_REGISTRATION z .env.
 *
 * Trasy rejestracji istnieją zawsze – to kontroler zwraca 404 przy wyłączonej
 * funkcji. Dzięki temu przełącznik działa też przy zbudowanym cache tras.
 */
class RegistrationToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_available_by_default(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_disabled_registration_hides_form(): void
    {
        config()->set('features.registration', false);

        $this->get('/register')->assertNotFound();
    }

    public function test_disabled_registration_rejects_post_and_creates_no_account(): void
    {
        config()->set('features.registration', false);

        $this->post('/register', [
            'name' => 'Nieproszony Gość',
            'email' => 'gosc@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'gosc@example.com']);
    }

    public function test_disabled_registration_hides_signup_link(): void
    {
        config()->set('features.registration', false);

        $this->get('/')->assertDontSee('Załóż konto');
    }

    public function test_login_still_works_when_registration_is_disabled(): void
    {
        config()->set('features.registration', false);

        $user = User::factory()->create();

        $this->get('/login')->assertStatus(200);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }
}
