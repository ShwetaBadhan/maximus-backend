<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'status' => ['nullable', 'in:active,suspended'],
            'trashed' => ['nullable', 'in:only'],
            'sort' => ['nullable', 'in:latest,name,email'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        return view('admin.users.index', [
            'users' => $this->userService->paginate($filters, 15),
            'filters' => $filters,
            'roles' => Role::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function show(User $user): View
    {
        $this->ensureAdmin($user);

        return view('admin.users.show', [
            'user' => $user->load('roles')->loadCount(['jobsCreated', 'reviews']),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['account_status' => 'active']),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'selectedRoles' => [],
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', Password::min(8)],
            'account_status' => ['nullable', 'in:active,suspended'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $this->userService->create($data);

        return redirect()->route('admin.users.index')->with('status', 'Administrator created.');
    }

    public function edit(User $user): View
    {
        $this->ensureAdmin($user);

        return view('admin.users.form', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'selectedRoles' => $user->roles->pluck('name')->all(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', Password::min(8)],
            'account_status' => ['required', 'in:active,suspended'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $this->userService->update($user, $data);

        return redirect()->route('admin.users.index')->with('status', 'Administrator updated.');
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended'],
        ]);

        $this->userService->setStatus($user, $data['status']);

        return back()->with('status', 'Administrator status updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->userService->delete($user);

        return back()->with('status', 'Administrator deleted.');
    }

    public function restore(int $user): RedirectResponse
    {
        $this->userService->restore($user);

        return back()->with('status', 'Administrator restored.');
    }

    private function ensureAdmin(User $user): void
    {
        abort_unless($user->isAdmin(), 404);
    }
}
