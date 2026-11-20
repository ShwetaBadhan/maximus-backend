<?php

namespace App\Console\Commands;

use App\Services\EmailService;
use App\Support\EmailTemplates;
use Illuminate\Console\Command;

class SendTestEmail extends Command
{
    protected $signature = 'mail:test {email : Recipient email address}';

    protected $description = 'Queue a branded test email and record it in the email log';

    public function handle(EmailService $email): int
    {
        $address = (string) $this->argument('email');

        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Please provide a valid email address.');

            return self::FAILURE;
        }

        $log = $email->queueTo(
            EmailTemplates::TEST_EMAIL,
            $address,
            [
                'name' => 'Maximus test recipient',
                'sent_at' => now()->toDateTimeString(),
                'environment' => app()->environment(),
            ],
            transactional: true,
        );

        if ($log === null) {
            $this->error('The test email could not be queued.');

            return self::FAILURE;
        }

        $this->info("Test email queued to {$address} (log #{$log->id}).");

        return self::SUCCESS;
    }
}
