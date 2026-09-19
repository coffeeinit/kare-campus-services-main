<?php

declare(strict_types=1);

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAdministrationController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()->with('permissions')->withCount('users')->orderBy('name')->paginate(25);
        return view('administration.roles.index', ['roles' => $roles, 'grouped' => $this->groupedPermissions()]);
    }

    public function permissions(): View
    {
        $roles = Role::query()->with('permissions')->orderBy('name')->get();
        return view('administration.roles.permissions', ['roles' => $roles, 'grouped' => $this->groupedPermissions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);
        return redirect()->route('admin.roles.index')->with('status', 'Role created.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'student' && $request->string('name')->toString() !== 'student') {
            return back()->withErrors(['name' => 'The student role is system-protected and cannot be renamed.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:roles,name,'.$role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions'] ?? []);
        return redirect()->route('admin.roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'student') {
            return back()->withErrors(['role' => 'The student role is system-protected and cannot be deleted.']);
        }
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'This role still has users assigned. Reassign them before deleting.']);
        }
        $role->delete();
        return redirect()->route('admin.roles.index')->with('status', 'Role deleted.');
    }

    /** @return Collection<string, Collection<int, Permission>> */
    private function groupedPermissions(): Collection
    {
        return Permission::query()->orderBy('name')->get()->groupBy(
            static fn (Permission $permission): string => explode('.', (string) $permission->name)[0] ?? 'general'
        );
    }
}
