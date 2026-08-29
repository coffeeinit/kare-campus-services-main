<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\FeeDue;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\HostelBed;
use App\Models\HostelRoom;
use App\Models\Institution;
use App\Models\PaymentIntent;
use App\Models\Person;
use App\Models\StudentProfile;
use App\Models\TransportApplication;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStop;
use App\Models\User;
use App\Services\Hostel\HostelFeeBatchService;
use App\Services\Hostel\HostelReceiptService;
use App\Services\Transport\TransportFeeBatchService;
use App\Services\Transport\TransportReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FeeLedgerReceiptFlowTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicPeriod $period;
    private StudentProfile $student;
    private User $studentUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::query()->create(['code' => 'LEDGER-01', 'name' => 'Ledger University', 'is_active' => true]);
        $this->period = AcademicPeriod::query()->create(['code' => 'LEDGER-AY', 'name' => 'Ledger Year', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]);
        $person = Person::query()->create(['external_id' => 'LEDGER-PERSON', 'first_name' => 'Ledger', 'last_name' => 'Student', 'email' => 'ledger@example.test']);
        $this->studentUser = User::factory()->create(['person_id' => $person->id]);
        $this->student = StudentProfile::query()->create(['person_id' => $person->id, 'institution_id' => $this->institution->id, 'register_number' => 'LEDGER-STU', 'admission_number' => 'LEDGER-ADM', 'joining_year' => 2026, 'current_year' => 1, 'status' => 'active']);
    }

    public function test_hostel_and_transport_fee_batches_create_idempotent_shared_dues(): void
    {
        $hostel = Hostel::query()->create(['institution_id' => $this->institution->id, 'code' => 'LEDGER-H', 'name' => 'Ledger Hostel', 'gender_policy' => 'mixed', 'is_active' => true]);
        $room = HostelRoom::query()->create(['hostel_id' => $hostel->id, 'block' => 'A', 'room_number' => '1', 'capacity' => 1, 'status' => 'available']);
        $bed = HostelBed::query()->create(['room_id' => $room->id, 'bed_number' => '1', 'status' => 'available']);
        DB::table('hostel_charge_types')->insert(['hostel_id' => $hostel->id, 'code' => 'LEDGER-ROOM', 'name' => 'Ledger room', 'category' => 'room', 'room_type' => null, 'bed_type' => null, 'amount' => 10000, 'one_semester' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $hostelApplication = HostelApplication::query()->create(['student_id' => $this->student->id, 'booking_cycle_id' => $this->period->bookingCycles()->create(['service_type' => 'hostel', 'name' => 'Ledger Hostel Cycle', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'status' => 'open', 'enforce_single_service_choice' => true])->id, 'reference' => 'LEDGER-H-APP', 'status' => 'approved']);
        HostelAllocation::query()->create(['application_id' => $hostelApplication->id, 'bed_id' => $bed->id, 'starts_at' => now(), 'status' => 'active']);
        $hostelBatch = app(HostelFeeBatchService::class);
        $this->assertSame(1, $hostelBatch->raiseDues());
        $this->assertSame(0, $hostelBatch->raiseDues());

        $route = TransportRoute::query()->create(['institution_id' => $this->institution->id, 'code' => 'LEDGER-R', 'name' => 'Ledger Route', 'is_active' => true]);
        $stop = TransportStop::query()->create(['code' => 'LEDGER-S', 'name' => 'Ledger Stop', 'is_active' => true]);
        TransportRouteStop::query()->create(['route_id' => $route->id, 'stop_id' => $stop->id, 'sequence' => 1, 'fare' => 5000]);
        $transportCycle = $this->period->bookingCycles()->create(['service_type' => 'transport', 'name' => 'Ledger Transport Cycle', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'status' => 'open', 'enforce_single_service_choice' => true]);
        $transportApplication = TransportApplication::query()->create(['student_id' => $this->student->id, 'booking_cycle_id' => $transportCycle->id, 'route_id' => $route->id, 'stop_id' => $stop->id, 'reference' => 'LEDGER-T-APP', 'status' => 'approved']);
        $transportBatch = app(TransportFeeBatchService::class);
        $this->assertSame(1, $transportBatch->raiseDues());
        $this->assertSame(0, $transportBatch->raiseDues());

        $this->assertSame(2, FeeDue::query()->where('student_id', $this->student->id)->count());
        $this->assertDatabaseHas('fee_dues', ['source_type' => 'hostel', 'source_id' => $hostelApplication->id + 0]);
        $this->assertDatabaseHas('transport_fee_sync_logs', ['application_id' => $transportApplication->id, 'status' => 'recorded']);
    }

    public function test_hostel_and_transport_completed_payments_issue_receipts_and_render_pdfs(): void
    {
        $hostelIntent = PaymentIntent::query()->create(['student_id' => $this->student->id, 'academic_period_id' => $this->period->id, 'reference' => 'LEDGER-H-PAY', 'amount' => 10000, 'currency' => 'INR', 'purpose_type' => 'hostel_application', 'purpose_id' => 1, 'status' => 'paid', 'gateway' => 'billdesk']);
        $hostelReceipt = app(HostelReceiptService::class)->issue($hostelIntent);
        $this->assertSame('issued', $hostelReceipt->status);
        $this->assertStringStartsWith('%PDF', app(HostelReceiptService::class)->renderPdf($hostelReceipt));
        $this->studentUser->assignRole('student');
        $this->actingAs($this->studentUser)->get(route('hostel.receipts.show', ['payment' => $hostelIntent]))->assertOk();
        $this->actingAs($this->studentUser)->get(route('hostel.receipts.pdf', ['receipt' => $hostelReceipt]))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $transportIntent = PaymentIntent::query()->create(['student_id' => $this->student->id, 'academic_period_id' => $this->period->id, 'reference' => 'LEDGER-T-PAY', 'amount' => 5000, 'currency' => 'INR', 'purpose_type' => 'transport_application', 'purpose_id' => 1, 'status' => 'completed', 'gateway' => 'billdesk']);
        $transportReceipt = app(TransportReceiptService::class)->issue($transportIntent);
        $this->assertSame('issued', $transportReceipt->status);
        $this->assertStringStartsWith('%PDF', app(TransportReceiptService::class)->renderPdf($transportReceipt));
    }
}
