<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $token,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Reset Password'))
            ->line(__('Your one-time password reset code is :code. It expires in :minutes minutes.', [
                'code' => $this->token,
                'minutes' => config('auth.passwords.users.expire'),
            ]))
            ->action(__('Reset Password'), route('password.reset', ['token' => $this->token]))
            ->line(__('If you did not request a password reset, you can ignore this message.'));
    }
}
