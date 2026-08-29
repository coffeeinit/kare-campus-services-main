<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Spatie\Permission\Models\Role;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$layout = file_get_contents(__DIR__.'/../resources/views/layouts/app.blade.php');
$operationalPermissions = ['hostel.master_data.manage', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.reports.view', 'hostel.gate.scan'];
$studentPermission = 'hostel.booking.view';

foreach (['hostel_staff', 'hostel_assistant_warden', 'hostel_warden', 'hostel_admin', 'hostel_manager'] as $roleName) {
    $role = Role::where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
    if (! $role->hasAnyPermission($operationalPermissions)) {
        throw new RuntimeException("{$roleName} has no operational Hostel sidebar permission.");
    }
}
if (! Role::where('name', 'student')->where('guard_name', 'web')->firstOrFail()->hasPermissionTo($studentPermission)) {
    throw new RuntimeException('student role lacks Hostel booking permission.');
}
if (! str_contains($layout, "@canany(['hostel.master_data.manage', 'hostel.booking.approve', 'hostel.allocation.manage', 'hostel.reports.view', 'hostel.gate.scan'])")) {
    throw new RuntimeException('Hostel operational sidebar permission branch is missing.');
}
if (! str_contains($layout, "@elsecanany(['hostel.booking.view'])")) {
    throw new RuntimeException('Student Hostel booking sidebar branch is missing.');
}
if (str_contains($layout, 'Admin user') || str_contains($layout, 'System administration')) {
    throw new RuntimeException('Sidebar profile header still contains hardcoded administrator identity.');
}
echo "Hostel sidebar verification passed.\n";
