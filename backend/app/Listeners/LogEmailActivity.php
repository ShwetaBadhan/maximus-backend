<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Symfony\Component\Mime\Email;

class LogEmailActivity
{
    public function sending(MessageSending $event): void
    {
        $logId = $this->logId($event->message);

        if ($logId !== null) {
            EmailLog::query()->whereKey($logId)->increment('attempts');
        }
    }

    public function sent(MessageSent $event): void
    {
        $logId = $this->logId($event->message);

        if ($logId === null) {
            return;
        }

        EmailLog::query()
            ->whereKey($logId)
            ->update([
                'status' => 'sent',
                'error_message' => null,
                'sent_at' => now(),
            ]);
    }

    private function logId(Email $message): ?int
    {
        $header = $message->getHeaders()->get('X-Email-Log-Id');

        if (! $header) {
            return null;
        }

        $value = trim($header->getBodyAsString());

        return ctype_digit($value) ? (int) $value : null;
    }
}
