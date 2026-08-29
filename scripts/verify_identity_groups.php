<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

foreach (['student_identities', 'staff_identities'] as $table) {
    abort_unless(DB::table('information_schema.tables')->where('table_schema', 'public')->where('table_name', $table)->exists(), 1, "Missing {$table}");
}
$overlap = DB::table('student_identities')->join('staff_identities', 'staff_identities.user_id', '=', 'student_identities.user_id')->count();
abort_unless($overlap === 0, 1, 'A user cannot be both student and staff.');
$studentRoleId = DB::table('roles')->where(['name' => 'student', 'guard_name' => 'web'])->value('id');
$studentWithStaffRoles = DB::table('student_identities')->join('model_has_roles', function ($join): void { $join->on('model_has_roles.model_id', '=', 'student_identities.user_id')->where('model_has_roles.model_type', '=', App\Models\User::class); })->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', '<>', 'student')->count();
$staffWithStudentRole = $studentRoleId === null ? 0 : DB::table('staff_identities')->join('model_has_roles', function ($join): void { $join->on('model_has_roles.model_id', '=', 'staff_identities.user_id')->where('model_has_roles.model_type', '=', App\Models\User::class); })->where('model_has_roles.role_id', $studentRoleId)->count();
abort_unless($studentWithStaffRoles === 0 && $staffWithStudentRole === 0, 1, 'Identity role boundary failed.');
$duplicateStudents = DB::table('student_identities')->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->count();
$duplicateStaff = DB::table('staff_identities')->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->count();
abort_unless($duplicateStudents === 0 && $duplicateStaff === 0, 1, 'Identity uniqueness failed.');
echo "Student/staff identity separation verification passed.\n";
