<?php

namespace App\Services;

use App\Models\EmailTemplate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class EmailTemplateService
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = EmailTemplate::query();
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('label', 'like', "%{$search}%")
                    ->orWhere('template_key', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $status = $filters['status'] ?? 'all';

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function options(): array
    {
        return EmailTemplate::query()
            ->where('is_active', true)
            ->orderBy('label')
            ->get()
            ->map(fn (EmailTemplate $template) => $template->toOption())
            ->all();
    }

    public function create(array $data): EmailTemplate
    {
        return EmailTemplate::query()->create($this->normalize($data));
    }

    public function update(EmailTemplate $template, array $data): EmailTemplate
    {
        $template->fill($this->normalize($data, $template))->save();

        return $template->refresh();
    }

    public function delete(EmailTemplate $template): void
    {
        $template->delete();
    }

    public function duplicate(EmailTemplate $template): EmailTemplate
    {
        return EmailTemplate::query()->create([
            'template_key' => $this->uniqueKey($template->template_key.'-copy'),
            'label' => $template->label.' (Copy)',
            'subject' => $template->subject,
            'body' => $template->body,
            'variables' => $template->variables ?? [],
            'is_active' => false,
        ]);
    }

    public function toPayload(EmailTemplate $template): array
    {
        return [
            'id' => $template->id,
            'key' => $template->template_key,
            'label' => $template->label,
            'subject' => $template->subject,
            'body' => $template->body,
            'variables' => $template->variables ?? [],
            'is_active' => $template->is_active,
            'updated_at' => $template->updated_at?->toIso8601String(),
        ];
    }

    private function normalize(array $data, ?EmailTemplate $template = null): array
    {
        $subject = trim((string) ($data['subject'] ?? ''));
        $body = (string) ($data['body'] ?? '');

        $key = strtolower(trim((string) ($data['template_key'] ?? $data['label'] ?? '')));
        $key = trim(preg_replace('/[^a-z0-9_-]+/', '-', $key) ?? '', '-');

        return [
            'template_key' => $template?->template_key ?? $key,
            'label' => trim((string) ($data['label'] ?? '')),
            'subject' => $subject,
            'body' => $body,
            'variables' => $this->extractVariables($subject, $body),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    private function extractVariables(string ...$values): array
    {
        $text = implode(' ', $values);

        preg_match_all('/\{([a-z_]+)\}/', $text, $matches);

        return array_values(array_unique($matches[1] ?? []));
    }

    private function uniqueKey(string $candidate): string
    {
        $base = Str::slug($candidate) ?: 'email-template';
        $key = $base;
        $counter = 2;

        while (EmailTemplate::query()->where('template_key', $key)->exists()) {
            $key = $base.'-'.$counter;
            $counter++;
        }

        return $key;
    }
}
