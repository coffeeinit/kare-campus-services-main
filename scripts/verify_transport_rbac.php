<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tables = config('permission.table_names');
$expected = [
    'student' => ['transport.booking.view', 'transport.booking.create'],
    'transport_operator' => ['transport.booking.update', 'transport.route.view'],
    'transport_approver' => ['transport.booking.approve', 'transport.approvals.manage'],
    'transport_manager' => ['transport.route.manage', 'transport.fleet.manage', 'transport.reports.export'],
    'transport_admin' => ['transport.integration.manage', 'transport.payments.reconcile'],
    'transport_finance' => ['transport.payments.reconcile', 'transport.reports.export'],
    'transport_auditor' => ['transport.reports.view', 'audit.view'],
];
if (DB::table($tables['roles'])->where(['name' => 'transport_student', 'guard_name' => 'web'])->exists()) {
    throw new RuntimeException('The Transport-specific student role must not exist; use the common student role.');
}
foreach ($expected as $role => $required) {
    $roleId = DB::table($tables['roles'])->where(['name' => $role, 'guard_name' => 'web'])->value('id');
    if ($roleId === null) throw new RuntimeException("Missing Transport role: {$role}");
    $names = DB::table($tables['role_has_permissions'].' as rp')
        ->join($tables['permissions'].' as p', 'p.id', '=', 'rp.permission_id')
        ->where('rp.role_id', $roleId)->pluck('p.name')->all();
    foreach ($required as $permission) {
        if (! in_array($permission, $names, true)) throw new RuntimeException("{$role} missing {$permission}");
    }
    printf("ROLE %s: %s\n", $role, implode(',', $names));
}
printf("Transport RBAC verification passed.\n");
