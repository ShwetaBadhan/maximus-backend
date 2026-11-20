<?php

namespace App\Models;

use App\Enums\LanguageProficiency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateLanguage extends Model
{
    protected $table = 'candidate_languages';
    protected $fillable = ['candidate_id', 'language', 'proficiency'];

    protected function casts(): array
    {
        return ['proficiency' => LanguageProficiency::class];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
