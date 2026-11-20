<?php

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\EmailLog;
use App\Models\User;
use App\Support\EmailTemplates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EmailService
{
    public function queue(
        string $templateKey,
        User $user,
        array $data = [],
        ?Model $related = null,
        ?bool $transactional = null,
        ?string $subject = null,
        array $logAttributes = [],
        ?string $view = null,
    ): ?EmailLog {
        return $this->queueTo(
            $templateKey,
            $user->email,
            $data,
            $user,
            $related,
            $transactional,
            $subject,
            $logAttributes,
            $view,
        );
    }

    public function queueTo(
        string $templateKey,
        string $email,
        array $data = [],
        ?User $user = null,
        ?Model $related = null,
        ?bool $transactional = null,
        ?string $subject = null,
        array $logAttributes = [],
        ?string $view = null,
    ): ?EmailLog {
        $template = EmailTemplates::get($templateKey);
        $isTransactional = $transactional ?? $template['transactional'];

        if ($user !== null && ! $isTransactional && ! $this->allows($user, $template['preference'])) {
            return null;
        }

        $data['name'] ??= $user?->name;
        $subjectLine = $subject ?? EmailTemplates::subject($templateKey, $data);

        $log = EmailLog::query()->create(array_merge([
            'user_id' => $user?->getKey(),
            'to_email' => $email,
            'subject' => $subjectLine,
            'template_key' => $templateKey,
            'status' => 'queued',
            'attempts' => 0,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
        ], $logAttributes));

        try {
            Mail::to($email)->queue(new TemplatedMail($templateKey, $data, $log->id, $subjectLine, $view));
        } catch (Throwable $exception) {
            $log->forceFill([
                'status' => 'failed',
                'error_message' => Str::limit($exception->getMessage(), 2000),
                'attempts' => max((int) $log->attempts, 1),
            ])->save();

            report($exception);
        }

        return $log;
    }

    private function allows(User $user, ?string $preference): bool
    {
        if ($preference === null || ! $user->isCandidate()) {
            return true;
        }

        $settings = $user->candidate?->notificationSetting;
        $default = $preference !== 'marketing';

        if ($settings === null) {
            return $default;
        }

        return (bool) $settings->{$preference};
    }
}
