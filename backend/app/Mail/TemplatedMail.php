<?php

namespace App\Mail;

use App\Models\EmailLog;
use App\Support\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;
use Throwable;

class TemplatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries;

    public array $backoff;

    public function __construct(
        public string $templateKey,
        public array $data = [],
        public ?int $emailLogId = null,
        public ?string $subjectLine = null,
        public ?string $templateView = null,
    ) {
        $this->tries = (int) config('maximus.email.tries', 3);
        $this->backoff = config('maximus.email.backoff', [60, 300]);
        $this->subjectLine ??= EmailTemplates::subject($templateKey, $data);
    }

    public function build(): static
    {
        if ($this->emailLogId !== null) {
            $this->withSymfonyMessage(function (Email $message) {
                $message->getHeaders()->addTextHeader('X-Email-Log-Id', (string) $this->emailLogId);
            });
        }

        return $this;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: $this->templateView ?? EmailTemplates::view($this->templateKey),
            with: [
                'data' => $this->data,
                'subjectLine' => $this->subjectLine,
            ],
        );
    }

    public function failed(Throwable $exception): void
    {
        if ($this->emailLogId === null) {
            return;
        }

        $log = EmailLog::query()->find($this->emailLogId);

        if (! $log) {
            return;
        }

        $log->forceFill([
            'status' => 'failed',
            'error_message' => Str::limit($exception->getMessage(), 2000),
            'attempts' => max((int) $log->attempts, 1),
        ])->save();
    }
}
