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
            'profile.view', 'profile.update', 'fees.view', 'fees.manage', 'fees.assess', 'fees.approve_adjustment',
            'payments.create', 'payments.view', 'payments.reconcile', 'payments.refund',
            'hostel.booking.view', 'hostel.booking.create', 'hostel.booking.approve', 'hostel.allocation.manage',
            'hostel.master_data.manage', 'hostel.reports.view', 'hostel.gate.scan', 'permission.create', 'permission.approve',
            'transport.booking.view', 'transport.booking.create', 'transport.booking.approve', 'transport.allocation.manage',
            'transport.master_data.manage', 'transport.reports.view', 'attendance.view', 'attendance.manage',
            'leave.create', 'leave.approve', 'reports.view', 'reports.export', 'audit.view', 'users.manage', 'roles.manage',
            'academic_periods.manage', 'integrations.manage',
        ];
        $roles = [
            'student' => ['profile.view', 'profile.update', 'fees.view', 'payments.create', 'payments.view', 'hostel.booking.view', 'hostel.booking.create', 'permission.create', 'transport.booking.view', 'transport.booking.create', 'leave.create'],
            'faculty' => ['profile.view', 'profile.update', 'attendance.view', 'attendance.manage', 'leave.approve', 'reports.view'],
            'hostel_staff' => ['profile.view', 'hostel.booking.view', 'hostel.reports.view', 'hostel.gate.scan', 'attendance.view', 'leave.approve', 'permission.approve'],
            'hostel_assistant_warden' => ['profile.view', 'hostel.booking.view', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.reports.view', 'hostel.gate.scan', 'attendance.view', 'attendance.manage', 'leave.approve', 'permission.approve'],
            'hostel_warden' => ['profile.view', 'hostel.booking.view', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.reports.view', 'hostel.gate.scan', 'attendance.view', 'attendance.manage', 'leave.approve', 'permission.approve'],
            'hostel_admin' => ['profile.view', 'hostel.booking.view', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.master_data.manage', 'hostel.reports.view', 'hostel.gate.scan', 'attendance.view', 'attendance.manage', 'leave.approve', 'permission.approve', 'fees.view', 'reports.view', 'reports.export', 'payments.reconcile'],
            'hostel_manager' => ['profile.view', 'hostel.booking.view', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.master_data.manage', 'hostel.reports.view', 'hostel.gate.scan', 'attendance.view', 'attendance.manage', 'leave.approve', 'permission.approve', 'fees.view', 'reports.view', 'reports.export', 'payments.reconcile'],
            'transport_staff' => ['profile.view', 'transport.booking.view', 'transport.booking.approve', 'transport.allocation.manage', 'transport.reports.view'],
            'transport_manager' => ['profile.view', 'transport.booking.view', 'transport.booking.approve', 'transport.allocation.manage', 'transport.master_data.manage', 'transport.reports.view', 'fees.view', 'reports.view', 'reports.export'],
            'finance_officer' => ['profile.view', 'fees.view', 'fees.manage', 'fees.assess', 'payments.view', 'payments.reconcile', 'reports.view', 'reports.export'],
            'finance_manager' => ['profile.view', 'fees.view', 'fees.manage', 'fees.assess', 'fees.approve_adjustment', 'payments.view', 'payments.reconcile', 'payments.refund', 'reports.view', 'reports.export'],
            'auditor' => ['profile.view', 'fees.view', 'payments.view', 'hostel.reports.view', 'transport.reports.view', 'reports.view', 'reports.export', 'audit.view'],
        ];
        $roles['system_admin'] = $permissions;

        DB::transaction(function () use ($tables, $permissions, $roles, $now): void {
            foreach ($permissions as $name) {
                DB::table($tables['permissions'])->updateOrInsert(['name' => $name, 'guard_name' => 'web'], ['updated_at' => $now, 'created_at' => $now]);
            }
            foreach ($roles as $name => $rolePermissions) {
                DB::table($tables['roles'])->updateOrInsert(['name' => $name, 'guard_name' => 'web'], ['updated_at' => $now, 'created_at' => $now]);
                $roleId = DB::table($tables['roles'])->where(['name' => $name, 'guard_name' => 'web'])->value('id');
                DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->delete();
                foreach (array_values(array_unique($rolePermissions)) as $permission) {
                    $permissionId = DB::table($tables['permissions'])->where(['name' => $permission, 'guard_name' => 'web'])->value('id');
                    DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        });
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        $roleNames = ['student', 'faculty', 'hostel_staff', 'hostel_assistant_warden', 'hostel_warden', 'hostel_admin', 'hostel_manager', 'transport_staff', 'transport_manager', 'finance_officer', 'finance_manager', 'auditor', 'system_admin'];
        $permissionNames = ['profile.view', 'profile.update', 'fees.view', 'fees.manage', 'fees.assess', 'fees.approve_adjustment', 'payments.create', 'payments.view', 'payments.reconcile', 'payments.refund', 'hostel.booking.view', 'hostel.booking.create', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.master_data.manage', 'hostel.reports.view', 'hostel.gate.scan', 'permission.create', 'permission.approve', 'transport.booking.view', 'transport.booking.create', 'transport.booking.approve', 'transport.allocation.manage', 'transport.master_data.manage', 'transport.reports.view', 'attendance.view', 'attendance.manage', 'leave.create', 'leave.approve', 'reports.view', 'reports.export', 'audit.view', 'users.manage', 'roles.manage', 'academic_periods.manage', 'integrations.manage'];
        DB::transaction(function () use ($tables, $roleNames, $permissionNames): void {
            $roleIds = DB::table($tables['roles'])->whereIn('name', $roleNames)->where('guard_name', 'web')->pluck('id');
            DB::table($tables['role_has_permissions'])->whereIn('role_id', $roleIds)->delete();
            DB::table($tables['roles'])->whereIn('id', $roleIds)->delete();
            $permissionIds = DB::table($tables['permissions'])->whereIn('name', $permissionNames)->where('guard_name', 'web')->pluck('id');
            DB::table($tables['permissions'])->whereIn('id', $permissionIds)->delete();
        });
    }
};
