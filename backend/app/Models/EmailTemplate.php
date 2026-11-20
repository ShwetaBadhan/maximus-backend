<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_key',
        'label',
        'subject',
        'body',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    public function toOption(): array
    {
        return [
            'id' => $this->id,
            'key' => $this->template_key,
            'label' => $this->label,
            'subject' => $this->subject,
            'body' => $this->body,
            'variables' => $this->variables ?? [],
            'is_active' => $this->is_active,
        ];
    }

    public function renderSubject(array $data): string
    {
        return self::renderText($this->subject, $data);
    }

    public function renderBody(array $data): string
    {
        return self::renderText($this->body, $data, true);
    }

    public static function renderText(string $value, array $data, bool $escape = false): string
    {
        return preg_replace_callback('/\{([a-z_]+)\}/', function (array $match) use ($data, $escape) {
            $token = $match[1];

            if (! array_key_exists($token, $data) || ! is_scalar($data[$token])) {
                return $match[0];
            }

            $rendered = (string) $data[$token];

            return $escape ? e($rendered) : $rendered;
        }, $value) ?? $value;
    }
}
