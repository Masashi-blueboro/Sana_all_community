<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use App\Rules\PhoneNumber;
use App\Services\TwilioSmsSender;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('throttle:5,10')->only('sendResetLinkEmail');
    }

    public function sendResetLinkEmail(Request $request, TwilioSmsSender $smsSender)
    {
        $request->merge([
            'identifier' => $request->input('identifier', $request->input('email')),
        ]);
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($validated['identifier']);
        $smsRecipientIsUnique = true;
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $channel = 'email';
            $credentials = ['email' => mb_strtolower($identifier)];
        } elseif (PhoneNumber::isSearchInput($identifier)) {
            if (! preg_match('/^\+[1-9]\d{6,14}$/D', preg_replace('/[\s().-]+/', '', $identifier))) {
                return back()->withInput(['identifier' => $identifier])
                    ->withErrors(['identifier' => __('Enter your phone number with the country code, starting with +.')]);
            }

            if (! $smsSender->isConfigured()) {
                return back()->withInput(['identifier' => $identifier])
                    ->withErrors(['identifier' => __('SMS password recovery is not configured. Please use your email address.')]);
            }

            $normalizedPhone = PhoneNumber::normalize($identifier);
            $smsRecipientIsUnique = $normalizedPhone !== null
                && User::query()->where('phone_number_normalized', $normalizedPhone)->count() === 1;

            $channel = 'sms';
            $credentials = ['phone_number_normalized' => $normalizedPhone];
        } else {
            return back()->withInput(['identifier' => $identifier])
                ->withErrors(['identifier' => __('Enter a valid email address or phone number.')]);
        }

        $smsDeliveryFailed = false;
        $this->broker()->sendResetLink($credentials, function ($user, string $token) use (
            &$smsDeliveryFailed,
            $channel,
            $identifier,
            $smsSender,
            $smsRecipientIsUnique
        ) {
            if ($channel === 'sms' && ! $smsRecipientIsUnique) {
                $this->broker()->deleteToken($user);

                return Password::RESET_LINK_SENT;
            }

            if ($channel === 'email') {
                $user->notify(
                    (new PasswordResetCodeNotification($token))
                        ->locale($user->preferred_language ?: app()->getLocale())
                );
            } else {
                try {
                    $smsSender->sendPasswordResetCode(
                        $identifier,
                        $token,
                        route('password.reset', ['token' => $token]),
                        $user->preferred_language ?: app()->getLocale()
                    );
                } catch (RequestException|ConnectionException $exception) {
                    $this->broker()->deleteToken($user);
                    $smsDeliveryFailed = true;
                    Log::warning('Password reset SMS delivery failed.', [
                        'status_code' => $exception instanceof RequestException ? $exception->response?->status() : null,
                        'exception' => $exception::class,
                    ]);

                    return Password::RESET_LINK_SENT;
                }
            }

            event(new PasswordResetLinkSent($user));

            return Password::RESET_LINK_SENT;
        });

        if ($smsDeliveryFailed) {
            return back()->withInput(['identifier' => $identifier])
                ->withErrors(['identifier' => __('We could not send the SMS right now. Please try again or use email.')]);
        }

        return back()->with('status', __('If an account matches these details, a password reset code has been sent to the registered contact.'));
    }
}
