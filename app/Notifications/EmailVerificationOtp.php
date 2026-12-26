<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationOtp extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $expiresIn,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = [
            'name' => $notifiable->name,
            'code' => $this->code,
            'expiresIn' => $this->expiresIn,
        ];

        return (new MailMessage)
            ->subject('Your Vibely verification code')
            ->view('emails.verify-email', $data)
            ->text('emails.verify-email-text', $data);
    }
}
