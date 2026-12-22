<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature   = 'ojt:mail-test {to : Address to send the test message to}';
    protected $description = 'Send a test email to check the SMTP settings in .env';

    public function handle(): int
    {
        $this->line('Mailer: ' . config('mail.default') . ' · host: ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port') . ' · from: ' . config('mail.from.address'));

        try {
            Mail::raw('This is a test message from IntelliOJT. If you can read it, your SMTP settings work.', function ($m) {
                $m->to($this->argument('to'))->subject('IntelliOJT test email');
            });
        } catch (\Throwable $e) {
            $this->error('Sending failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Sent. If nothing arrives, check spam and the MAIL_ values in .env.');

        return self::SUCCESS;
    }
}
