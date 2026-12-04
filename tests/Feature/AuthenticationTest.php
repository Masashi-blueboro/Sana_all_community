<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_their_forms(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Create Account')
            ->assertSee('class="auth-main ', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Create Account')
            ->assertSee('class="auth-main ', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="preferred_language"', false)
            ->assertSee('name="agree"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_registration_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/register', [])->assertSessionHasErrors();
        }

        $this->post('/register', [])->assertTooManyRequests();
    }

    public function test_user_can_register_and_log_in(): void
    {
        $this->post('/register', [
            'name' => 'Sana User',
            'username' => 'sana-user',
            'preferred_language' => 'en',
            'email' => 'sana@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'agree' => '1',
        ])->assertRedirect('/home');

        $user = User::where('email', 'sana@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(password_verify('secret-password', $user->password));

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => 'sana@example.com',
            'password' => 'secret-password',
        ])->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_me_cookie_restores_authentication_after_session_data_is_lost(): void
    {
        $user = User::factory()->create();

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ])->assertRedirect('/home');

        $recallerName = Auth::guard('web')->getRecallerName();
        $recallerCookie = $loginResponse->getCookie($recallerName);

        $this->assertNotNull($recallerCookie);
        $this->assertNotEmpty($user->fresh()->getRememberToken());
        $this->assertGreaterThan(time(), $recallerCookie->getExpiresTime());

        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($recallerName, $recallerCookie->getValue());

        $this->get('/home')->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Auth::guard('web')->viaRemember());
    }
}
