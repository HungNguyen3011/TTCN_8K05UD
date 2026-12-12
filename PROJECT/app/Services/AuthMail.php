<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

final class AuthMail
{
    public static function available(): bool
    {
        if (filled(config('services.brevo.key'))) {
            return filled(config('mail.from.address')) && config('mail.from.address') !== 'hello@example.com';
        }

        return config('mail.default') === 'smtp';
    }

    public static function send(string $email, string $subject, string $text): void
    {
        if (! self::available()) {
            throw new RuntimeException('Account email delivery is not configured.');
        }

        if (filled($key = config('services.brevo.key'))) {
            try {
                $response = Http::withHeaders(['api-key' => $key])->acceptJson()
                    ->connectTimeout(3)->timeout(8)
                    ->post('https://api.brevo.com/v3/smtp/email', [
                        'sender' => ['email' => config('mail.from.address'), 'name' => config('mail.from.name')],
                        'to' => [['email' => $email]],
                        'subject' => $subject,
                        'textContent' => $text,
                    ]);
            } catch (\Illuminate\Http\Client\ConnectionException) {
                throw new RuntimeException('Account email provider connection failed.');
            }

            if (! $response->successful()) {
                throw new RuntimeException('Account email provider rejected delivery (HTTP '.$response->status().').');
            }

            return;
        }

        Mail::mailer('smtp')->raw($text, fn ($message) => $message->to($email)->subject($subject));
    }
}
