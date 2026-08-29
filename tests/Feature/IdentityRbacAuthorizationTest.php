<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Person;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class IdentityRbacAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function studentProfile(): StudentProfile
    {
        $person = Person::query()->create([
            'external_id' => 'PERSON-'.fake()->unique()->numerify('#####'),
            'first_name' => 'Student',
            'last_name' => 'User',
            'email' => fake()->unique()->safeEmail(),
        ]);

        $institution = Institution::query()->create([
            'code' => 'INST-'.fake()->unique()->numerify('###'),
            'name' => 'Test University',
            'is_active' => true,
        ]);

        return StudentProfile::query()->create([
            'person_id' => $person->id,
            'institution_id' => $institution->id,
            'register_number' => 'STU-'.fake()->unique()->numerify('#####'),
            'admission_number' => 'ADM-'.fake()->unique()->numerify('#####'),
            'joining_year' => 2026,
            'current_year' => 1,
            'status' => 'active',
        ]);
    }

    private function staffPerson(): Person
    {
        return Person::query()->create([
            'external_id' => 'PERSON-'.fake()->unique()->numerify('#####'),
            'first_name' => 'Staff',
            'last_name' => 'User',
            'email' => fake()->unique()->safeEmail(),
        ]);
    }

    private function studentUser(): User
    {
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStudent($user, $this->studentProfile()->id);
        $service->assignRoles($user, ['student']);

        return $user->fresh();
    }

    private function staffUser(array $roles): User
    {
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStaff($user, $this->staffPerson()->id, 'EMP-'.fake()->unique()->numerify('#####'));
        $service->assignRoles($user, $roles);

        return $user->fresh();
    }

    public function test_student_identity_can_only_receive_common_student_role(): void
    {
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStudent($user, $this->studentProfile()->id);
        $service->assignRoles($user, ['student']);

        $this->assertTrue($user->fresh()->hasRole('student'));
        $this->assertSame(['student'], $user->fresh()->getRoleNames()->all());
        $this->assertDatabaseHas('student_identities', ['user_id' => $user->id, 'identity_status' => 'active']);
    }

    public function test_student_identity_cannot_receive_staff_role(): void
    {
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStudent($user, $this->studentProfile()->id);

        $this->expectException(InvalidArgumentException::class);
        $service->assignRoles($user, ['transport_manager']);
    }

    public function test_staff_identity_can_receive_multiple_non_student_roles(): void
    {
        $user = $this->staffUser(['hostel_warden', 'transport_manager']);

        $this->assertTrue($user->hasAllRoles(['hostel_warden', 'transport_manager']));
        $this->assertFalse($user->hasRole('student'));
    }

    public function test_staff_identity_cannot_receive_student_role(): void
    {
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStaff($user, $this->staffPerson()->id, 'EMP-'.fake()->unique()->numerify('#####'));

        $this->expectException(InvalidArgumentException::class);
        $service->assignRoles($user, ['student']);
    }

    public function test_an_account_cannot_have_both_active_identity_types(): void
    {
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStudent($user, $this->studentProfile()->id);

        $this->expectException(InvalidArgumentException::class);
        $service->createStaff($user, $this->staffPerson()->id, 'EMP-'.fake()->unique()->numerify('#####'));
    }

    public function test_student_cannot_access_staff_workspace(): void
    {
        $student = $this->studentUser();

        $this->actingAs($student)->get(route('staff.shortcut'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.super_admin.dashboard'))->assertForbidden();
    }

    public function test_staff_without_required_module_permission_is_denied(): void
    {
        $staff = $this->staffUser(['auditor']);

        $this->actingAs($staff)->get(route('transport.dashboard'))->assertForbidden();
    }

    public function test_super_admin_can_view_global_dashboard_but_student_cannot(): void
    {
        $admin = $this->staffUser(['super_admin']);
        $this->assertTrue($admin->hasRole('super_admin'));
        $this->assertTrue($admin->can('global.dashboard.view'));
        $this->assertTrue($admin->isStaffAccount());
        $this->assertFalse($admin->isStudentAccount());
        $this->actingAs($admin)->get(route('admin.super_admin.dashboard'))->assertOk();

        $student = $this->studentUser();
        $this->actingAs($student)->get(route('admin.super_admin.dashboard'))->assertForbidden();
    }

    public function test_identity_boundary_middleware_rejects_manually_corrupted_role_assignment(): void
    {
        $student = User::factory()->create();
        $student->studentIdentity()->create([
            'student_profile_id' => $this->studentProfile()->id,
            'identity_status' => 'active',
            'activated_at' => now(),
        ]);
        $student->syncRoles(['student', 'hostel_warden']);

        $this->actingAs($student)->get(route('student.dashboard'))->assertForbidden();
    }
}
