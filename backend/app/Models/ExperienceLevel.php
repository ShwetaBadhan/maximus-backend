<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExperienceLevel extends Model
{
    protected $fillable = ['name', 'slug', 'min_years', 'max_years', 'sort_order'];

    protected function casts(): array
    {
        return [
            'min_years' => 'integer',
            'max_years' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }
}
