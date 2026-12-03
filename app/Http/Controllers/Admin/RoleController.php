<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::withCount('users')->latest()->get();

        return Inertia::render('Admin/Role/Index', [
            'roles' => $roles,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Role/Form', [
            'permissions' => $this->getGroupedPermissions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $request->name]);
        
        if (!empty($request->permissions)) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.role.index')
            ->with('success', 'Role berhasil dibuat');
    }

    public function edit(Role $role): Response
    {
        $role->load('permissions');

        return Inertia::render('Admin/Role/Form', [
            'role' => $role,
            'currentPermissions' => $role->permissions->pluck('name'),
            'permissions' => $this->getGroupedPermissions(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->update(['name' => $request->name]);
        
        if (isset($request->permissions)) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.role.index')
            ->with('success', 'Role berhasil diperbarui');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'admin') {
            return back()->with('error', 'Role admin tidak dapat dihapus');
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Role masih digunakan oleh user, tidak dapat dihapus');
        }

        try {
            $role->delete();
            return redirect()->route('admin.role.index')
                ->with('success', 'Role berhasil dihapus');
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() == 23000) {
                return redirect()->route('admin.role.index')->with('error', 'Data tidak bisa dihapus karena sedang berelasi dengan data lain.');
            }
            return redirect()->route('admin.role.index')->with('error', 'Terjadi kesalahan saat menghapus data.');
        }
    }

    public function importNeo(): RedirectResponse
    {
        $roles = [
            'Dosen',
            'Mahasiswa',
            'Tenaga Kependidikan',
            'Administrator PT',
            'Kaprodi',
        ];

        $existingRoles = Role::whereIn('name', $roles)->pluck('name')->toArray();
        $count = 0;
        $insertData = [];

        foreach ($roles as $roleName) {
            if (!in_array($roleName, $existingRoles)) {
                $insertData[] = [
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now()
                ];
                $count++;
            }
        }

        if (!empty($insertData)) {
            Role::insert($insertData);
        }

        if ($count > 0) {
            return back()->with('success', "$count Role Neo berhasil diimport.");
        }
        
        return back()->with('info', "Semua Role Neo sudah ada.");
    }

    private function getGroupedPermissions(): array
    {
        $permissionsByName = Permission::all()->keyBy('name');
        $grouped = [];
        $assigned = [];

        foreach (PermissionCatalog::groupedDefinitions() as $groupName => $names) {
            foreach ($names as $name) {
                $permission = $permissionsByName->get($name);
                if ($permission) {
                    $grouped[$groupName][] = [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'label' => ucwords($permission->name),
                    ];
                    $assigned[$name] = true;
                }
            }
        }

        foreach ($permissionsByName as $name => $permission) {
            if (!isset($assigned[$name])) {
                $grouped['Lainnya'][] = [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'label' => ucwords($permission->name),
                ];
            }
        }

        return $grouped;
    }
}
