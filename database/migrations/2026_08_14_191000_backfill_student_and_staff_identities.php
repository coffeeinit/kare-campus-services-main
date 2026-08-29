<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $studentRoleId = DB::table('roles')->where('name', 'student')->where('guard_name', 'web')->value('id');
        $studentUserIds = $studentRoleId === null ? [] : DB::table('model_has_roles')->where('role_id', $studentRoleId)->where('model_type', User::class)->pluck('model_id')->all();
        foreach (DB::table('users')->whereIn('id', $studentUserIds)->whereNotNull('person_id')->get(['id', 'person_id']) as $user) {
            $studentProfileId = DB::table('student_profiles')->where('person_id', $user->person_id)->value('id');
            if ($studentProfileId !== null) DB::table('student_identities')->insertOrIgnore(['user_id' => $user->id, 'student_profile_id' => $studentProfileId, 'identity_status' => 'active', 'activated_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        $staffRoleIds = DB::table('roles')->where('guard_name', 'web')->where('name', '<>', 'student')->pluck('id')->all();
        $staffUserIds = empty($staffRoleIds) ? [] : DB::table('model_has_roles')->whereIn('role_id', $staffRoleIds)->where('model_type', User::class)->pluck('model_id')->unique()->all();
        foreach (DB::table('users')->whereIn('id', $staffUserIds)->whereNotNull('person_id')->get(['id', 'person_id']) as $user) {
            $alreadyStudent = DB::table('student_identities')->where('user_id', $user->id)->exists();
            if (! $alreadyStudent) DB::table('staff_identities')->insertOrIgnore(['user_id' => $user->id, 'person_id' => $user->person_id, 'employee_number' => 'LEGACY-'.$user->id, 'identity_status' => 'active', 'activated_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('staff_identities')->where('employee_number', 'like', 'LEGACY-%')->delete();
        DB::table('student_identities')->delete();
    }
};
