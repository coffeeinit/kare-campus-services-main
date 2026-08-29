<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $roleId = DB::table($tables['roles'])->where(['name' => 'transport_student', 'guard_name' => 'web'])->value('id');
        if ($roleId !== null) {
            DB::transaction(function () use ($tables, $roleId): void {
                DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->delete();
                DB::table($tables['roles'])->where('id', $roleId)->delete();
            });
        }
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        $now = now();
        DB::table($tables['roles'])->updateOrInsert(
            ['name' => 'transport_student', 'guard_name' => 'web'],
            ['created_at' => $now, 'updated_at' => $now],
        );
    }
};
