<?php

namespace App\Console\Commands;

use App\Mail\TestMail;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailTest extends Command
{
    protected $signature = 'aa:mail-test {to? : Email address to send the test to (default: your notification email)}';

    protected $description = 'Send a test email so you can check your email (SMTP) settings';

    public function handle(SettingsService $settings): int
    {
        $to = $this->argument('to') ?: $settings->notificationEmail();
        $mailer = config('mail.default');

        $this->line('');
        $this->info('Email settings in use:');
        $this->table(['Setting', 'Value'], [
            ['Mailer (MAIL_MAILER)', $mailer],
            ['Server (MAIL_HOST)', config('mail.mailers.smtp.host')],
            ['Port (MAIL_PORT)', config('mail.mailers.smtp.port')],
            ['Username', $this->mask((string) config('mail.mailers.smtp.username'))],
            ['Password', config('mail.mailers.smtp.password') ? '******** (set)' : '(not set)'],
            ['From address', config('mail.from.address')],
            ['From name', config('mail.from.name')],
            ['Sending to', $to ?: '(none: give an address, e.g. php artisan aa:mail-test you@gmail.com)'],
        ]);

        if (! $to) {
            return self::FAILURE;
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("MAIL_MAILER is \"{$mailer}\": emails are NOT really sent, they are only written to storage/logs/laravel.log.");
            $this->warn('Set MAIL_MAILER=smtp and your SMTP details in .env (see README, section "Email").');
        }

        if (str_ends_with((string) config('mail.from.address'), '@example.com')) {
            $this->warn('MAIL_FROM_ADDRESS still looks like a placeholder (@example.com). Use an address on your own domain or your Gmail/Brevo sender.');
        }

        try {
            Mail::to($to)->send(new TestMail);
        } catch (Throwable $e) {
            $this->error('The email could NOT be sent.');
            $this->line('Reason: '.$e->getMessage());
            $this->line('');
            $this->line($this->hint($e->getMessage()));

            return self::FAILURE;
        }

        $this->info("Done. A test email was sent to {$to}.".(in_array($mailer, ['log', 'array'], true) ? ' (It is in the log file, not in a real inbox.)' : ' Check the inbox (and the spam folder).'));

        return self::SUCCESS;
    }

    private function mask(string $value): string
    {
        return $value === '' ? '(not set)' : substr($value, 0, 3).str_repeat('*', max(3, strlen($value) - 3));
    }

    private function hint(string $message): string
    {
        $m = strtolower($message);

        return match (true) {
            str_contains($m, 'username and password not accepted'), str_contains($m, '535') =>
                "Hint: the server refused the login. For Gmail use an \"App Password\" (not your normal password; 2-step verification must be on). For Brevo use the SMTP key, not your account password.",
            str_contains($m, 'could not be established'), str_contains($m, 'connection'), str_contains($m, 'timed out') =>
                "Hint: could not reach the mail server. Check MAIL_HOST and MAIL_PORT (Gmail: smtp.gmail.com / 587, Brevo: smtp-relay.brevo.com / 587) and that your host allows outgoing mail on that port.",
            str_contains($m, 'ssl'), str_contains($m, 'tls') =>
                "Hint: try MAIL_PORT=587 with MAIL_SCHEME=smtp (or MAIL_PORT=465 with MAIL_SCHEME=smtps).",
            default => 'Hint: run `php artisan config:clear` after editing .env, then try again. Details are in storage/logs/laravel.log.',
        };
    }
}