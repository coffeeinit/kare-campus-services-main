<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\BookingCycle;
use App\Models\FeeDue;
use App\Models\FeeHead;
use App\Models\Hostel;
use App\Models\Institution;
use App\Models\Person;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\TestCase;

final class HostelConcessionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_hostel_admin_can_create_type_and_record_concession_for_register_number(): void
    {
        $institution = Institution::query()->create(['code' => 'CONC-01', 'name' => 'Concession University', 'is_active' => true]);
        $period = AcademicPeriod::query()->create(['code' => 'CONC-AY', 'name' => 'Concession Year', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]);
        $person = Person::query()->create(['external_id' => 'CONC-PERSON', 'first_name' => 'Concession', 'last_name' => 'Student', 'email' => 'concession@example.test']);
        $student = StudentProfile::query()->create(['person_id' => $person->id, 'institution_id' => $institution->id, 'register_number' => 'CONC-STU', 'admission_number' => 'CONC-ADM', 'joining_year' => 2026, 'current_year' => 1, 'status' => 'active']);
        $staffPerson = Person::query()->create(['external_id' => 'CONC-STAFF', 'first_name' => 'Hostel', 'last_name' => 'Admin', 'email' => 'hostel-admin@example.test']);
        $admin = User::factory()->create(['person_id' => $staffPerson->id]);
        app(IdentityAccountService::class)->createStaff($admin, $staffPerson->id, 'CONC-EMP');
        $admin->assignRole('hostel_admin');

        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs($admin)->post(route('hostel.concessions.types.store'), ['code' => 'MERIT', 'name' => 'Merit concession', 'description' => 'Academic concession'])->assertRedirect();
        $typeId = DB::table('hostel_concession_types')->where('code', 'MERIT')->value('id');
        $this->assertNotNull($typeId);

        $this->actingAs($admin)->post(route('hostel.concessions.store'), ['register_number' => $student->register_number, 'concession_type_id' => $typeId, 'academic_period_id' => $period->id, 'amount' => 2500, 'comments' => 'Legacy concession migrated'])->assertRedirect();
        $this->assertDatabaseHas('hostel_concessions', ['student_id' => $student->id, 'concession_type_id' => $typeId, 'academic_period_id' => $period->id, 'amount' => 2500, 'status' => 'approved']);
        $this->actingAs($admin)->get(route('hostel.concessions.index'))->assertOk();

        $hostel = Hostel::query()->create(['institution_id' => $institution->id, 'code' => 'CONC-HOSTEL', 'name' => 'Concession Hostel', 'is_active' => true]);
        $this->actingAs($admin)->post(route('hostel.staff.assignments.store'), ['hostel_id' => $hostel->id, 'staff_id' => $admin->id, 'assignment_type' => 'assistant_warden', 'room_scope' => '101-110,112,115', 'starts_on' => '2026-01-01'])->assertRedirect();
        $this->assertDatabaseHas('hostel_staff_assignments', ['hostel_id' => $hostel->id, 'staff_id' => $admin->id, 'assignment_type' => 'assistant_warden', 'room_scope' => '101-110,112,115']);

        $cycle = BookingCycle::query()->create(['academic_period_id' => $period->id, 'service_type' => 'hostel', 'name' => 'Legacy parity cycle', 'opens_at' => '2026-02-01 09:00:00', 'closes_at' => '2026-02-20 17:00:00', 'status' => 'draft']);
        $this->actingAs($admin)->get(route('hostel.cycles.edit', $cycle))->assertOk();
        $this->actingAs($admin)->put(route('hostel.cycles.update', $cycle), ['academic_period_id' => $period->id, 'name' => 'Updated parity cycle', 'opens_at' => '2026-02-01 09:00:00', 'closes_at' => '2026-02-25 17:00:00'])->assertRedirect();
        $this->assertDatabaseHas('booking_cycles', ['id' => $cycle->id, 'name' => 'Updated parity cycle']);

        $head = FeeHead::query()->create(['code' => 'CONC-HOSTEL-FEE', 'name' => 'Hostel parity fee', 'service_type' => 'hostel', 'is_active' => true]);
        $due = FeeDue::query()->create(['student_id' => $student->id, 'fee_head_id' => $head->id, 'academic_period_id' => $period->id, 'amount_due' => 2500, 'amount_paid' => 0, 'status' => 'due', 'due_on' => '2026-02-01', 'source_type' => 'hostel', 'source_id' => 1]);
        $this->actingAs($admin)->patch(route('hostel.fees.status.update', $due), ['amount_paid' => 1250, 'status' => 'partial'])->assertRedirect();
        $this->assertDatabaseHas('fee_dues', ['id' => $due->id, 'amount_paid' => 1250, 'status' => 'partial']);
    }
}
