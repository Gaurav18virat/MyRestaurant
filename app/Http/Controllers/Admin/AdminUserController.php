<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Super admin only: manage admin accounts and their permissions. */
class AdminUserController extends Controller
{
    public function index()
    {
        return view('admin.admins.index', [
            'admins' => User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.admins.form', ['admin' => new User(['role' => User::ROLE_ADMIN, 'is_active' => true, 'permissions' => []])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $admin = User::create($data + ['role' => User::ROLE_ADMIN]);
        AuditLogger::log('admin.admin_created', $admin, [], ['email' => $admin->email, 'permissions' => $admin->permissions]);

        return redirect()->route('admin.admins.index')->with('success', 'Admin account created.');
    }

    public function edit(User $admin)
    {
        abort_unless($admin->isAdmin(), 404);

        return view('admin.admins.form', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        abort_unless($admin->isAdmin(), 404);
        $data = $this->validated($request, $admin);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($admin->isSuperAdmin()) {
            unset($data['permissions'], $data['is_active']); // super admin can't lock themselves out
        }
        $old = $admin->only(['email', 'permissions', 'is_active']);
        $admin->update($data);
        AuditLogger::log('admin.admin_updated', $admin, $old, $admin->only(['email', 'permissions', 'is_active']));

        return redirect()->route('admin.admins.index')->with('success', 'Admin account updated.');
    }

    public function destroy(User $admin)
    {
        abort_unless($admin->isAdmin(), 404);
        if ($admin->isSuperAdmin() || $admin->id === request()->user()->id) {
            return back()->with('error', 'This account cannot be deleted.');
        }
        AuditLogger::log('admin.admin_deleted', $admin, ['email' => $admin->email]);
        $admin->update(['is_active' => false]);
        $admin->delete();

        return back()->with('success', 'Admin account deleted.');
    }

    private function validated(Request $request, ?User $admin = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin?->id)],
            'mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'password' => [$admin ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(User::ADMIN_PERMISSIONS))],
        ]);
        $data['permissions'] = array_values($data['permissions'] ?? []);
        $data['is_active'] = $request->boolean('is_active');
        $data['email'] = strtolower($data['email']);

        return $data;
    }
}
