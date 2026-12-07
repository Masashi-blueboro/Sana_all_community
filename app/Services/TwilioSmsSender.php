<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class TwilioSmsSender
{
    public function isConfigured(): bool
    {
        return filled(config('services.twilio.account_sid'))
            && filled(config('services.twilio.auth_token'))
            && (filled(config('services.twilio.from')) || filled(config('services.twilio.messaging_service_sid')));
    }

    public function sendPasswordResetCode(string $phoneNumber, string $code, string $resetUrl, string $locale): void
    {
        $recipient = preg_replace('/[\s().-]+/', '', $phoneNumber);
        if (! preg_match('/^\+[1-9]\d{6,14}$/D', $recipient)) {
            throw new InvalidArgumentException('SMS recipients must use international phone number format.');
        }

        $message = trans('Your one-time password reset code is :code. It expires in :minutes minutes.', [
            'code' => $code,
            'minutes' => config('auth.passwords.users.expire'),
        ], $locale)."\n".$resetUrl;

        $sid = config('services.twilio.account_sid');
        $payload = [
            'To' => $recipient,
            'Body' => $message,
        ];

        if (filled(config('services.twilio.messaging_service_sid'))) {
            $payload['MessagingServiceSid'] = config('services.twilio.messaging_service_sid');
        } else {
            $payload['From'] = config('services.twilio.from');
        }

        Http::withBasicAuth($sid, config('services.twilio.auth_token'))
            ->asForm()
            ->connectTimeout(3)
            ->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", $payload)
            ->throw();
    }
}
