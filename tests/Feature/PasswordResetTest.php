<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_reset_a_forgotten_password_with_the_email_code(): void
    {
        $user = User::factory()->create();
        Notification::fake();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertViewIs('auth.passwords.email')
            ->assertSee('name="identifier"', false);

        $this->post(route('password.email'), ['identifier' => $user->email])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, PasswordResetCodeNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $this->assertNotEmpty($token);
        $storedToken = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertNotSame($token, $storedToken);

        $this->get(route('password.reset', ['token' => $token]))
            ->assertOk()
            ->assertSee('value="'.$token.'"', false);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect('/home');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_guest_can_reset_a_forgotten_password_with_an_sms_code(): void
    {
        $user = User::factory()->create([
            'preferred_language' => 'en',
            'phone_number' => '+1 (415) 555-0100',
            'phone_number_normalized' => '14155550100',
        ]);
        Notification::fake();
        config([
            'services.twilio.account_sid' => 'ACtest',
            'services.twilio.auth_token' => 'test-token',
            'services.twilio.from' => '+15005550006',
            'services.twilio.messaging_service_sid' => null,
        ]);
        $smsBody = null;
        Http::fake(function (Request $request) use (&$smsBody) {
            $smsBody = $request['Body'];

            return Http::response(['sid' => 'SMtest'], 201);
        });

        $this->post(route('password.email'), ['identifier' => '+1 (415) 555-0100'])
            ->assertSessionHas('status');

        Http::assertSent(function (Request $request) {
            return str_ends_with($request->url(), '/Messages.json')
                && $request['To'] === '+14155550100'
                && $request['From'] === '+15005550006';
        });
        $this->assertIsString($smsBody);
        $this->assertSame(1, preg_match('/code is ([A-Za-z0-9]+)\./', $smsBody, $matches));
        $token = $matches[1];
        $this->assertStringContainsString(route('password.reset', ['token' => $token]), $smsBody);

        $this->post(route('password.update'), [
            'token' => $token,
            'identifier' => '+1 (415) 555-0100',
            'password' => 'new-sms-password',
            'password_confirmation' => 'new-sms-password',
        ])->assertRedirect('/home');

        $this->assertTrue(Hash::check('new-sms-password', $user->fresh()->password));
    }

    public function test_sms_recovery_requires_a_unique_registered_number(): void
    {
        User::factory()->count(2)->create([
            'phone_number' => '+1 (415) 555-0100',
            'phone_number_normalized' => '14155550100',
        ]);
        config([
            'services.twilio.account_sid' => 'ACtest',
            'services.twilio.auth_token' => 'test-token',
            'services.twilio.from' => '+15005550006',
            'services.twilio.messaging_service_sid' => null,
        ]);
        Http::fake();

        $this->post(route('password.email'), ['identifier' => '+1 (415) 555-0100'])
            ->assertSessionHas('status');

        Http::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_sms_delivery_failure_clears_the_reset_code_and_shows_an_error(): void
    {
        User::factory()->create([
            'phone_number' => '+1 (415) 555-0100',
            'phone_number_normalized' => '14155550100',
        ]);
        config([
            'services.twilio.account_sid' => 'ACtest',
            'services.twilio.auth_token' => 'test-token',
            'services.twilio.from' => '+15005550006',
            'services.twilio.messaging_service_sid' => null,
        ]);
        Http::fake([
            'api.twilio.com/*' => Http::response(['message' => 'delivery failed'], 400),
        ]);

        $this->post(route('password.email'), ['identifier' => '+1 (415) 555-0100'])
            ->assertSessionHasErrors('identifier');

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_sms_recovery_reports_when_no_sms_provider_is_configured(): void
    {
        $this->post(route('password.email'), ['identifier' => '+1 415 555 0100'])
            ->assertSessionHasErrors('identifier');
    }

    public function test_password_recovery_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['identifier' => 'unknown@example.com'])
            ->assertSessionHas('status', __('If an account matches these details, a password reset code has been sent to the registered contact.'));

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
}
