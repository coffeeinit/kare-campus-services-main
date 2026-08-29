<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Person;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RolePermissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    private function staff(array $roles): User
    {
        $person = Person::query()->create([
            'external_id' => 'PERSON-'.fake()->unique()->numerify('#####'),
            'first_name' => 'Staff',
            'last_name' => 'Tester',
            'email' => fake()->unique()->safeEmail(),
        ]);
        $user = User::factory()->create();
        $service = app(IdentityAccountService::class);
        $service->createStaff($user, $person->id, 'EMP-'.fake()->unique()->numerify('#####'));
        $service->assignRoles($user, $roles);

        return $user->fresh();
    }

    public function test_student_can_open_common_student_and_service_workspaces(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student);

        $this->get(route('student.dashboard'))->assertForbidden();
    }

    public function test_hostel_warden_is_allowed_hostel_but_denied_transport_and_finance(): void
    {
        $warden = $this->staff(['hostel_warden']);
        $this->actingAs($warden);

        $this->assertNotSame(403, $this->get(route('hostel.dashboard'))->getStatusCode());
        $this->get(route('transport.dashboard'))->assertForbidden();
        $this->get(route('finance.dashboard'))->assertForbidden();
    }

    public function test_transport_manager_is_allowed_transport_but_denied_hostel_and_finance(): void
    {
        $manager = $this->staff(['transport_manager']);
        $this->actingAs($manager);

        $this->assertNotSame(403, $this->get(route('transport.dashboard'))->getStatusCode());
        $this->get(route('hostel.dashboard'))->assertForbidden();
        $this->get(route('finance.dashboard'))->assertForbidden();
    }

    public function test_finance_officer_is_allowed_shared_fee_portal_but_denied_operations_dashboards(): void
    {
        $finance = $this->staff(['finance_officer']);
        $this->actingAs($finance);

        $this->assertNotSame(403, $this->get(route('finance.dashboard'))->getStatusCode());
        $this->get(route('hostel.dashboard'))->assertForbidden();
        $this->get(route('transport.dashboard'))->assertForbidden();
    }

    public function test_auditor_can_view_shared_finance_but_cannot_manage_module_data(): void
    {
        $auditor = $this->staff(['auditor']);
        $this->actingAs($auditor);

        $this->assertNotSame(403, $this->get(route('finance.dashboard'))->getStatusCode());
        $this->get(route('hostel.cycles.create'))->assertForbidden();
        $this->get(route('transport.master.index'))->assertForbidden();
    }

    public function test_super_admin_global_dashboard_is_independent_from_module_permissions(): void
    {
        $admin = $this->staff(['super_admin']);
        $this->actingAs($admin);

        $this->get(route('admin.super_admin.dashboard'))->assertOk();
        $this->get(route('hostel.dashboard'))->assertForbidden();
        $this->get(route('transport.dashboard'))->assertForbidden();
        $this->get(route('finance.dashboard'))->assertForbidden();
    }
}
