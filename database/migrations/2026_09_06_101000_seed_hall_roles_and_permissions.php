<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $now = now();
        $permissions = [
            'halls.view',
            'halls.book',
            'halls.approve',
            'halls.manage',
            'halls.payments.view',
            'halls.reports.view',
            'halls.reports.export',
        ];
        // Staff/department booking model: students are intentionally NOT granted
        // any halls.* permission. New functional roles drive the multistage flow.
        $roles = [
            'hall_admin' => ['profile.view', 'fees.view', 'reports.view', 'reports.export', 'halls.view', 'halls.book', 'halls.approve', 'halls.manage', 'halls.payments.view', 'halls.reports.view', 'halls.reports.export'],
            'club_admin' => ['profile.view', 'halls.view', 'halls.book'],
            'hod' => ['profile.view', 'reports.view', 'halls.view', 'halls.book', 'halls.approve'],
            'registrar' => ['profile.view', 'reports.view', 'reports.export', 'halls.view', 'halls.approve', 'halls.reports.view', 'halls.reports.export'],
            'student_affairs' => ['profile.view', 'halls.view', 'halls.approve'],
        ];
        // Additive grants to existing roles (never delete existing assignments).
        $grants = [
            'faculty' => ['halls.view', 'halls.book'],
            'hostel_staff' => ['halls.view'],
            'hostel_assistant_warden' => ['halls.view'],
            'hostel_warden' => ['halls.view'],
            'hostel_admin' => ['halls.view', 'halls.reports.view'],
            'hostel_manager' => ['halls.view', 'halls.reports.view'],
            'finance_officer' => ['halls.payments.view', 'halls.reports.view', 'halls.reports.export'],
            'finance_manager' => ['halls.payments.view', 'halls.reports.view', 'halls.reports.export'],
            'auditor' => ['halls.reports.view', 'halls.reports.export'],
            'system_admin' => ['halls.view', 'halls.book', 'halls.approve', 'halls.manage', 'halls.payments.view', 'halls.reports.view', 'halls.reports.export'],
            'super_admin' => ['halls.view', 'halls.book', 'halls.approve', 'halls.manage', 'halls.payments.view', 'halls.reports.view', 'halls.reports.export'],
        ];

        DB::transaction(function () use ($tables, $now, $permissions, $roles, $grants): void {
            foreach ($permissions as $name) {
                DB::table($tables['permissions'])->updateOrInsert(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['updated_at' => $now, 'created_at' => $now],
                );
            }
            foreach ($roles as $name => $rolePermissions) {
                DB::table($tables['roles'])->updateOrInsert(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['updated_at' => $now, 'created_at' => $now],
                );
                $roleId = DB::table($tables['roles'])->where(['name' => $name, 'guard_name' => 'web'])->value('id');
                DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->delete();
                foreach (array_values(array_unique($rolePermissions)) as $permission) {
                    $permissionId = DB::table($tables['permissions'])->where(['name' => $permission, 'guard_name' => 'web'])->value('id');
                    if ($permissionId !== null) {
                        DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                    }
                }
            }
            foreach ($grants as $name => $rolePermissions) {
                $roleId = DB::table($tables['roles'])->where(['name' => $name, 'guard_name' => 'web'])->value('id');
                if ($roleId === null) {
                    continue;
                }
                foreach (array_values(array_unique($rolePermissions)) as $permission) {
                    $permissionId = DB::table($tables['permissions'])->where(['name' => $permission, 'guard_name' => 'web'])->value('id');
                    if ($permissionId !== null) {
                        DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        $roles = ['hall_admin', 'club_admin', 'hod', 'registrar', 'student_affairs'];
        $permissions = ['halls.view', 'halls.book', 'halls.approve', 'halls.manage', 'halls.payments.view', 'halls.reports.view', 'halls.reports.export'];
        DB::transaction(function () use ($tables, $roles, $permissions): void {
            $roleIds = DB::table($tables['roles'])->whereIn('name', $roles)->where('guard_name', 'web')->pluck('id');
            DB::table($tables['role_has_permissions'])->whereIn('role_id', $roleIds)->delete();
            DB::table($tables['roles'])->whereIn('id', $roleIds)->delete();
            $permissionIds = DB::table($tables['permissions'])->whereIn('name', $permissions)->where('guard_name', 'web')->pluck('id');
            DB::table($tables['role_has_permissions'])->whereIn('permission_id', $permissionIds)->delete();
            DB::table($tables['permissions'])->whereIn('id', $permissionIds)->delete();
        });
    }
};
