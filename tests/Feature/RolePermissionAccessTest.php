<?php

use App\Models\User;
use App\Support\PermissionCatalog;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    PermissionCatalog::sync();
});

it('syncs all new module permissions including yudisium, arsip surat, jabatan, kurikulum, and letter settings', function () {
    $all = PermissionCatalog::all();

    expect($all)->toContain(
        'view yudisium',
        'approve yudisium',
        'view yudisium requirements',
        'view arsip surat',
        'view dokumen template',
        'view jabatan',
        'view kurikulum',
        'batch print kartu ujian',
        'manage letter settings'
    );
});

it('allows super-admin role to access all admin endpoints including letter settings and yudisium', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)->get('/admin/role/create')->assertOk();
    $this->actingAs($admin)->get('/admin/yudisium/submissions')->assertOk();
    $this->actingAs($admin)->get('/admin/settings/surat')->assertOk();
});

it('allows a custom role with specific permissions to access only permitted routes and blocks others', function () {
    $customRole = Role::create(['name' => 'staff_yudisium', 'guard_name' => 'web']);
    $customRole->givePermissionTo(['view yudisium', 'view yudisium requirements']);

    $user = User::factory()->create();
    $user->assignRole('staff_yudisium');

    // Permitted routes
    $this->actingAs($user)->get('/admin/yudisium/submissions')->assertOk();
    $this->actingAs($user)->get('/admin/yudisium/requirements')->assertOk();

    // Unpermitted routes
    $this->actingAs($user)->get('/admin/settings/surat')->assertForbidden();
    $this->actingAs($user)->get('/admin/role')->assertForbidden();
    $this->actingAs($user)->get('/admin/arsip-surat')->assertForbidden();
});

it('blocks user with no roles and no permissions from entering admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin/yudisium/submissions')->assertForbidden();
});

it('shares auth roles and permissions via Inertia props', function () {
    $customRole = Role::create(['name' => 'operator_arsip', 'guard_name' => 'web']);
    $customRole->givePermissionTo(['view arsip surat']);

    $user = User::factory()->create();
    $user->assignRole('operator_arsip');

    $this->actingAs($user)
        ->get('/admin/arsip-surat')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('auth.roles', ['operator_arsip'])
            ->where('auth.permissions', ['view arsip surat'])
        );
});
