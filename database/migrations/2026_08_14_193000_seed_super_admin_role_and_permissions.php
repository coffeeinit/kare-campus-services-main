<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $permissions = ['global.dashboard.view', 'global.users.view', 'global.identities.view', 'global.roles.view', 'global.permissions.view', 'global.audit.view', 'global.hostel.view', 'global.transport.view', 'global.fees.view', 'global.integrations.view'];
        DB::transaction(function () use ($tables, $permissions): void {
            foreach ($permissions as $permission) DB::table($tables['permissions'])->updateOrInsert(['name' => $permission, 'guard_name' => 'web'], ['updated_at' => now(), 'created_at' => now()]);
            DB::table($tables['roles'])->updateOrInsert(['name' => 'super_admin', 'guard_name' => 'web'], ['updated_at' => now(), 'created_at' => now()]);
            $roleId = DB::table($tables['roles'])->where(['name' => 'super_admin', 'guard_name' => 'web'])->value('id');
            DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->delete();
            foreach ($permissions as $permission) {
                $permissionId = DB::table($tables['permissions'])->where(['name' => $permission, 'guard_name' => 'web'])->value('id');
                DB::table($tables['role_has_permissions'])->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        });
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        DB::transaction(function () use ($tables): void {
            $roleId = DB::table($tables['roles'])->where(['name' => 'super_admin', 'guard_name' => 'web'])->value('id');
            if ($roleId !== null) {
                DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->delete();
                DB::table($tables['roles'])->where('id', $roleId)->delete();
            }
            DB::table($tables['permissions'])->whereIn('name', ['global.dashboard.view', 'global.users.view', 'global.identities.view', 'global.roles.view', 'global.permissions.view', 'global.audit.view', 'global.hostel.view', 'global.transport.view', 'global.fees.view', 'global.integrations.view'])->where('guard_name', 'web')->delete();
        });
    }
};
