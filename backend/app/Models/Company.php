<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Models\Concerns\HasUniqueId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, HasUniqueId, SoftDeletes;

    protected string $uniqueIdColumn = 'company_id';
    protected string $uniqueIdEntity = 'company';

    protected $fillable = [
        'company_id',
        'name',
        'logo_path',
        'website',
        'email',
        'contact_number',
        'address',
        'short_introduction',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    public function industries(): BelongsToMany
    {
        return $this->belongsToMany(Industry::class, 'company_industry')
            ->withTimestamps()
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', CompanyStatus::Active->value);
    }

    public function logoUrl(): ?string
    {
        return filled($this->logo_path) ? asset('storage/'.ltrim($this->logo_path, '/')) : null;
    }
}
