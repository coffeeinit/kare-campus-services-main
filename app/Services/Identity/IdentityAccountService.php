<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\StaffIdentity;
use App\Models\StudentIdentity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class IdentityAccountService
{
    public function createStudent(User $user, int $studentProfileId): StudentIdentity
    {
        return DB::transaction(function () use ($user, $studentProfileId): StudentIdentity {
            if ($user->staffIdentity()->exists()) throw new InvalidArgumentException('A staff account cannot also be assigned as a student account.');
            return StudentIdentity::updateOrCreate(['user_id' => $user->id], ['student_profile_id' => $studentProfileId, 'identity_status' => 'active', 'activated_at' => now(), 'deactivated_at' => null]);
        });
    }

    public function assignRoles(User $user, array $roles): void
    {
        $roles = array_values(array_unique(array_map('strval', $roles)));
        if ($user->studentIdentity()->where('identity_status', 'active')->exists()) {
            if ($roles !== ['student']) throw new InvalidArgumentException('Student accounts may only receive the common student role.');
            $user->syncRoles(['student']);
            return;
        }
        if ($user->staffIdentity()->where('identity_status', 'active')->exists()) {
            if (in_array('student', $roles, true) || $roles === []) throw new InvalidArgumentException('Staff accounts require one or more non-student roles.');
            $user->syncRoles($roles);
            return;
        }
        throw new InvalidArgumentException('Create a student or staff identity before assigning roles.');
    }

    public function createStaff(User $user, int $personId, string $employeeNumber, ?string $department = null, ?string $designation = null): StaffIdentity
    {
        return DB::transaction(function () use ($user, $personId, $employeeNumber, $department, $designation): StaffIdentity {
            if ($user->studentIdentity()->exists()) throw new InvalidArgumentException('A student account cannot also be assigned as a staff account.');
            return StaffIdentity::updateOrCreate(['user_id' => $user->id], ['person_id' => $personId, 'employee_number' => $employeeNumber, 'department' => $department, 'designation' => $designation, 'identity_status' => 'active', 'activated_at' => now(), 'deactivated_at' => null]);
        });
    }
}
