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
            'transport.dashboard.view',
            'transport.registration.view',
            'transport.registration.manage',
            'transport.booking.view',
            'transport.booking.create',
            'transport.booking.update',
            'transport.booking.cancel',
            'transport.booking.approve',
            'transport.route.view',
            'transport.route.manage',
            'transport.fleet.view',
            'transport.fleet.manage',
            'transport.allocation.manage',
            'transport.approvals.view',
            'transport.approvals.manage',
            'transport.payments.view',
            'transport.payments.manage',
            'transport.payments.reconcile',
            'transport.reports.view',
            'transport.reports.export',
            'transport.media.manage',
            'transport.integration.manage',
        ];
        $roles = [
            'transport_student' => [
                'profile.view', 'profile.update', 'fees.view', 'payments.create', 'payments.view',
                'transport.dashboard.view', 'transport.registration.view', 'transport.booking.view',
                'transport.booking.create', 'transport.booking.update', 'transport.booking.cancel',
            ],
            'transport_operator' => [
                'profile.view', 'transport.dashboard.view', 'transport.registration.view',
                'transport.booking.view', 'transport.booking.update', 'transport.route.view',
                'transport.fleet.view', 'transport.approvals.view', 'transport.reports.view',
            ],
            'transport_approver' => [
                'profile.view', 'transport.dashboard.view', 'transport.registration.view',
                'transport.booking.view', 'transport.booking.update', 'transport.booking.approve',
                'transport.approvals.view', 'transport.approvals.manage', 'transport.route.view',
                'transport.fleet.view', 'transport.reports.view', 'transport.reports.export',
            ],
            'transport_manager' => [
                'profile.view', 'transport.dashboard.view', 'transport.registration.view',
                'transport.registration.manage', 'transport.booking.view', 'transport.booking.update',
                'transport.booking.cancel', 'transport.booking.approve', 'transport.route.view',
                'transport.route.manage', 'transport.fleet.view', 'transport.fleet.manage',
                'transport.allocation.manage', 'transport.approvals.view', 'transport.approvals.manage',
                'transport.payments.view', 'transport.reports.view', 'transport.reports.export',
                'transport.media.manage',
            ],
            'transport_admin' => [
                'profile.view', 'transport.dashboard.view', 'transport.registration.view',
                'transport.registration.manage', 'transport.booking.view', 'transport.booking.create',
                'transport.booking.update', 'transport.booking.cancel', 'transport.booking.approve',
                'transport.route.view', 'transport.route.manage', 'transport.fleet.view',
                'transport.fleet.manage', 'transport.allocation.manage', 'transport.approvals.view',
                'transport.approvals.manage', 'transport.payments.view', 'transport.payments.manage',
                'transport.payments.reconcile', 'transport.reports.view', 'transport.reports.export',
                'transport.media.manage', 'transport.integration.manage', 'permission.approve',
            ],
            'transport_finance' => [
                'profile.view', 'fees.view', 'payments.view', 'payments.reconcile',
                'transport.dashboard.view', 'transport.payments.view', 'transport.payments.manage',
                'transport.payments.reconcile', 'transport.reports.view', 'transport.reports.export',
            ],
            'transport_auditor' => [
                'profile.view', 'transport.dashboard.view', 'transport.booking.view',
                'transport.route.view', 'transport.fleet.view', 'transport.approvals.view',
                'transport.payments.view', 'transport.reports.view', 'transport.reports.export',
                'audit.view',
            ],
        ];

        DB::transaction(function () use ($tables, $now, $permissions, $roles): void {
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
                        DB::table($tables['role_has_permissions'])->insertOrIgnore([
                            'permission_id' => $permissionId,
                            'role_id' => $roleId,
                        ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        $roles = ['transport_student', 'transport_operator', 'transport_approver', 'transport_manager', 'transport_admin', 'transport_finance', 'transport_auditor'];
        $permissions = [
            'transport.dashboard.view', 'transport.registration.view', 'transport.registration.manage',
            'transport.booking.view', 'transport.booking.create', 'transport.booking.update',
            'transport.booking.cancel', 'transport.booking.approve', 'transport.route.view',
            'transport.route.manage', 'transport.fleet.view', 'transport.fleet.manage',
            'transport.allocation.manage', 'transport.approvals.view', 'transport.approvals.manage',
            'transport.payments.view', 'transport.payments.manage', 'transport.payments.reconcile',
            'transport.reports.view', 'transport.reports.export', 'transport.media.manage',
            'transport.integration.manage',
        ];

        DB::transaction(function () use ($tables, $roles, $permissions): void {
            $roleIds = DB::table($tables['roles'])->whereIn('name', $roles)->where('guard_name', 'web')->pluck('id');
            DB::table($tables['role_has_permissions'])->whereIn('role_id', $roleIds)->delete();
            DB::table($tables['roles'])->whereIn('id', $roleIds)->delete();
            $permissionIds = DB::table($tables['permissions'])->whereIn('name', $permissions)->where('guard_name', 'web')->pluck('id');
            DB::table($tables['permissions'])->whereIn('id', $permissionIds)->delete();
        });
    }
};
