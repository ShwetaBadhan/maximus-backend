<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()
            ->where('user_type', UserType::Admin->value)
            ->with('roles');

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (filled($filters['role'] ?? null)) {
            $query->role($filters['role']);
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('account_status', $filters['status']);
        }

        if (($filters['trashed'] ?? null) === 'only') {
            $query->onlyTrashed();
        }

        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy(match ($filters['sort'] ?? 'latest') {
                'name' => 'name',
                'email' => 'email',
                default => 'created_at',
            }, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'user_type' => UserType::Admin,
                'account_status' => $data['account_status'] ?? 'active',
                'email_verified_at' => now(),
            ]);

            $user->syncRoles($data['roles'] ?? []);

            $this->auditService->log('user.created', $user, 'Administrator account created', [
                'roles' => $data['roles'] ?? [],
            ]);

            return $user->refresh()->load('roles');
        });
    }

    public function update(User $user, array $data): User
    {
        $this->assertCanManage($user);

        return DB::transaction(function () use ($user, $data) {
            if (array_key_exists('roles', $data)) {
                $this->assertProtectedRoleChange($user, $data['roles']);
            }

            $payload = [
                'name' => $data['name'] ?? $user->name,
                'email' => $data['email'] ?? $user->email,
                'phone' => $data['phone'] ?? $user->phone,
                'account_status' => $data['account_status'] ?? $user->account_status,
            ];

            if (filled($data['password'] ?? null)) {
                $payload['password'] = $data['password'];
            }

            $user->update($payload);

            if (array_key_exists('roles', $data)) {
                $user->syncRoles($data['roles']);
            }

            $this->auditService->log('user.updated', $user, 'Administrator account updated');

            return $user->refresh()->load('roles');
        });
    }

    public function delete(User $user): void
    {
        $this->assertCanManage($user);

        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        if ($user->isSuperAdmin() && $this->superAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'The last Super Admin cannot be deleted.',
            ]);
        }

        $user->delete();

        $this->auditService->log('user.deleted', $user, 'Administrator account deleted');
    }

    public function setStatus(User $user, string $status): User
    {
        $this->assertCanManage($user);

        if ($user->is(auth()->user()) && $status !== 'active') {
            throw ValidationException::withMessages([
                'status' => 'You cannot suspend your own account.',
            ]);
        }

        if ($user->isSuperAdmin() && $status !== 'active' && $this->superAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'status' => 'The last Super Admin must remain active.',
            ]);
        }

        $user->forceFill(['account_status' => $status])->save();

        $this->auditService->log('user.status_changed', $user, "Administrator account marked {$status}");

        return $user->refresh()->load('roles');
    }

    public function restore(int $userId): User
    {
        $user = User::query()->onlyTrashed()->findOrFail($userId);
        $user->restore();

        $this->auditService->log('user.restored', $user, 'Administrator account restored');

        return $user->load('roles');
    }

    private function assertCanManage(User $user): void
    {
        if ($user->user_type !== UserType::Admin) {
            throw ValidationException::withMessages([
                'user' => 'Only administrator accounts can be managed here.',
            ]);
        }

        if ($user->isSuperAdmin() && ! auth()->user()?->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'Only a Super Admin can manage another Super Admin.',
            ]);
        }
    }

    private function assertProtectedRoleChange(User $user, array $roles): void
    {
        if (! $user->isSuperAdmin()) {
            return;
        }

        if (in_array('Super Admin', $roles, true)) {
            return;
        }

        if ($this->superAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'roles' => 'The last Super Admin must keep the Super Admin role.',
            ]);
        }
    }

    private function superAdminCount(): int
    {
        return User::query()
            ->where('user_type', UserType::Admin->value)
            ->role('Super Admin')
            ->count();
    }
}
