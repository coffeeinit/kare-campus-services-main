<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\FeeDue;
use App\Models\FeeHead;
use App\Models\FeeSchedule;
use App\Models\StudentProfile;
use App\Models\Institution;
use App\Models\Person;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class FeesConfigurationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_officer_can_create_and_update_fee_head_and_schedule(): void
    {
        $institution = Institution::query()->create(['code' => 'FEE-01', 'name' => 'Finance University', 'is_active' => true]);
        $period = AcademicPeriod::query()->create(['code' => 'FEE-AY', 'name' => 'Fee Year', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]);
        $person = Person::query()->create(['external_id' => 'FEE-STAFF', 'first_name' => 'Fee', 'last_name' => 'Officer', 'email' => 'fee-officer@example.test']);
        $admin = User::factory()->create(['person_id' => $person->id]);
        app(IdentityAccountService::class)->createStaff($admin, $person->id, 'FEE-001', 'Finance', 'Officer');
        $admin->assignRole('finance_officer');
        $studentPerson = Person::query()->create(['external_id' => 'FEE-STUDENT', 'first_name' => 'Fee', 'last_name' => 'Student', 'email' => 'fee-student@example.test']);
        $student = StudentProfile::query()->create(['person_id' => $studentPerson->id, 'institution_id' => $institution->id, 'register_number' => 'FEE-STU', 'admission_number' => 'FEE-ADM', 'joining_year' => 2026, 'current_year' => 1, 'status' => 'active']);

        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs($admin)->get(route('finance.fee_heads.index'))->assertOk();
        $this->actingAs($admin)->post(route('finance.fee_heads.store'), ['code' => 'HOSTEL-LEGACY', 'name' => 'Legacy Hostel Fee', 'service_type' => 'hostel'])->assertRedirect();
        $head = FeeHead::query()->where('code', 'HOSTEL-LEGACY')->firstOrFail();
        $this->actingAs($admin)->put(route('finance.fee_heads.update', $head), ['code' => 'HOSTEL-UPDATED', 'name' => 'Updated Hostel Fee', 'service_type' => 'hostel', 'is_active' => 1])->assertRedirect();
        $schedule = FeeSchedule::query()->create(['fee_head_id' => $head->id, 'academic_period_id' => $period->id, 'institution_id' => $institution->id, 'amount' => 1000, 'currency' => 'INR', 'is_active' => true]);
        $this->actingAs($admin)->put(route('finance.schedules.update', $schedule), ['fee_head_id' => $head->id, 'academic_period_id' => $period->id, 'institution_id' => $institution->id, 'amount' => 1250, 'currency' => 'INR', 'is_active' => 1])->assertRedirect();

        $this->assertDatabaseHas('fee_heads', ['id' => $head->id, 'code' => 'HOSTEL-UPDATED']);
        $this->assertDatabaseHas('fee_schedules', ['id' => $schedule->id, 'amount' => 1250]);
        $due = FeeDue::query()->create(['student_id' => $student->id, 'fee_head_id' => $head->id, 'academic_period_id' => $period->id, 'amount_due' => 1250, 'amount_paid' => 0, 'status' => 'due', 'due_on' => '2026-01-01', 'source_type' => 'common', 'source_id' => 1]);
        $this->actingAs($admin)->patch(route('finance.dues.status.update', $due), ['amount_paid' => 500, 'status' => 'partially_paid'])->assertRedirect();
        $this->assertDatabaseHas('fee_dues', ['id' => $due->id, 'amount_paid' => 500, 'status' => 'partially_paid']);
    }
}
