<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$requiredRoles = ['hostel_staff', 'hostel_assistant_warden', 'hostel_warden', 'hostel_admin', 'hostel_manager'];
$requiredPermissions = [
    'hostel.booking.view', 'hostel.booking.create', 'hostel.booking.approve',
    'hostel.allocation.manage', 'hostel.master_data.manage', 'hostel.reports.view', 'hostel.gate.scan',
    'attendance.view', 'attendance.manage', 'leave.create', 'leave.approve',
    'permission.create', 'permission.approve', 'payments.reconcile',
];

$migrationPath = __DIR__.'/../database/migrations/2026_08_14_095600_seed_rbac_roles_and_permissions.php';
$seederSource = file_get_contents(__DIR__.'/../database/seeders/RolesAndPermissionsSeeder.php');
if (! is_file($migrationPath)) {
    fwrite(STDERR, "RBAC data migration is missing.\n");
    exit(1);
}
if (str_contains($seederSource, 'Permission::') || str_contains($seederSource, 'Role::') || str_contains($seederSource, 'syncPermissions')) {
    fwrite(STDERR, "RolesAndPermissionsSeeder must not create or mutate RBAC data.\n");
    exit(1);
}

$missingRoles = array_values(array_filter($requiredRoles, fn (string $role): bool => ! Role::where('name', $role)->where('guard_name', 'web')->exists()));
$missingPermissions = array_values(array_filter($requiredPermissions, fn (string $permission): bool => ! Permission::where('name', $permission)->where('guard_name', 'web')->exists()));

foreach ($requiredRoles as $roleName) {
    $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
    if ($role) {
        printf("ROLE %s: %s\n", $roleName, $role->permissions()->pluck('name')->sort()->implode(','));
    }
}

if ($missingRoles || $missingPermissions) {
    fwrite(STDERR, 'Missing roles: '.implode(',', $missingRoles)."\n");
    fwrite(STDERR, 'Missing permissions: '.implode(',', $missingPermissions)."\n");
    exit(1);
}

echo "Hostel RBAC verification passed.\n";
