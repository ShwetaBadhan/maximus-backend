<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\UserType;
use App\Services\EmailService;
use App\Support\EmailTemplates;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'user_type',
        'account_status',
        'email_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'user_type' => 'candidate',
        'account_status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'user_type' => UserType::class,
            'account_status' => AccountStatus::class,
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function candidate(): HasOne
    {
        return $this->hasOne(Candidate::class);
    }

    public function jobsCreated(): HasMany
    {
        return $this->hasMany(Job::class, 'created_by');
    }

    public function jobsUpdated(): HasMany
    {
        return $this->hasMany(Job::class, 'updated_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Application::class, 'reviewed_by');
    }

    public function candidateNotes(): HasMany
    {
        return $this->hasMany(CandidateNote::class, 'admin_id');
    }

    public function applicationNotes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class, 'admin_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function interviewsCreated(): HasMany
    {
        return $this->hasMany(Interview::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->user_type === UserType::Admin;
    }

    public function isCandidate(): bool
    {
        return $this->user_type === UserType::Candidate;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function hasAnyRole(array $roles): bool
    {
        return $this->roles()->whereIn('name', $roles)->exists();
    }

    public function isSuspended(): bool
    {
        return $this->account_status === AccountStatus::Suspended;
    }

    public function sendEmailVerificationNotification(): void
    {
        // Temporarily disabled: verification email sending.
        // $ttl = (int) config('maximus.verification.link_ttl_minutes', 60);
        //
        // $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes($ttl), [
        //     'id' => $this->getKey(),
        //     'hash' => sha1($this->getEmailForVerification()),
        // ]);
        //
        // app(EmailService::class)->queue(EmailTemplates::VERIFY_EMAIL, $this, [
        //     'name' => $this->name,
        //     'url' => $url,
        //     'expires_minutes' => $ttl,
        // ], $this);
    }

    public function sendPasswordResetNotification($token): void
    {
        $url = route('password.reset', [
            'token' => $token,
            'email' => $this->getEmailForVerification(),
        ]);

        $expires = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        app(EmailService::class)->queue(EmailTemplates::RESET_PASSWORD, $this, [
            'name' => $this->name,
            'url' => $url,
            'expires_minutes' => $expires,
        ], $this);
    }
}
