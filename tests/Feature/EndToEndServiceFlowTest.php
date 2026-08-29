<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\BookingCycle;
use App\Models\Hostel;
use App\Models\HostelBed;
use App\Models\HostelChargeType;
use App\Models\HostelRoom;
use App\Models\Institution;
use App\Models\Person;
use App\Models\StudentProfile;
use App\Models\TransportBus;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStop;
use App\Models\User;
use App\Services\Hostel\HostelAllocationService;
use App\Services\Hostel\HostelApplicationService;
use App\Services\Payments\PaymentCallbackService;
use App\Services\Transport\TransportApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class EndToEndServiceFlowTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;
    private AcademicPeriod $period;
    private User $studentUser;
    private StudentProfile $student;
    private User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::query()->create([
            'code' => 'INST-'.fake()->unique()->numerify('###'),
            'name' => 'Integration Test University',
            'is_active' => true,
        ]);
        $this->period = AcademicPeriod::query()->create([
            'code' => 'AY-2026',
            'name' => 'Academic Year 2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_current' => true,
        ]);

        $person = Person::query()->create([
            'external_id' => 'PERSON-'.fake()->unique()->numerify('#####'),
            'first_name' => 'Integration',
            'last_name' => 'Student',
            'email' => fake()->unique()->safeEmail(),
        ]);
        $this->studentUser = User::factory()->create(['person_id' => $person->id]);
        $this->student = StudentProfile::query()->create([
            'person_id' => $person->id,
            'institution_id' => $this->institution->id,
            'register_number' => 'STU-'.fake()->unique()->numerify('#####'),
            'admission_number' => 'ADM-'.fake()->unique()->numerify('#####'),
            'joining_year' => 2026,
            'current_year' => 1,
            'status' => 'active',
        ]);

        $staffPerson = Person::query()->create([
            'external_id' => 'PERSON-'.fake()->unique()->numerify('#####'),
            'first_name' => 'Integration',
            'last_name' => 'Staff',
            'email' => fake()->unique()->safeEmail(),
        ]);
        $this->staffUser = User::factory()->create(['person_id' => $staffPerson->id]);
        config(['services.payment_gateways.billdesk.webhook_secret' => 'integration-secret']);
    }

    private function openCycle(string $serviceType): BookingCycle
    {
        return BookingCycle::query()->create([
            'academic_period_id' => $this->period->id,
            'service_type' => $serviceType,
            'name' => ucfirst($serviceType).' Cycle 2026',
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
            'status' => 'open',
            'enforce_single_service_choice' => true,
        ]);
    }

    public function test_hostel_booking_approval_allocation_and_payment_intent_flow(): void
    {
        $hostel = Hostel::query()->create([
            'institution_id' => $this->institution->id,
            'code' => 'HST-01',
            'name' => 'Integration Hostel',
            'gender_policy' => 'mixed',
            'is_active' => true,
        ]);
        $room = HostelRoom::query()->create([
            'hostel_id' => $hostel->id,
            'block' => 'A',
            'room_number' => '101',
            'capacity' => 2,
            'status' => 'available',
        ]);
        $bed = HostelBed::query()->create(['room_id' => $room->id, 'bed_number' => '1', 'status' => 'available']);
        HostelChargeType::query()->create([
            'hostel_id' => $hostel->id,
            'code' => 'ROOM-01',
            'name' => 'Standard room charge',
            'category' => 'room',
            'room_type' => 'standard',
            'amount' => 12000,
            'one_semester' => true,
            'is_active' => true,
        ]);
        $cycle = $this->openCycle('hostel');

        $applications = app(HostelApplicationService::class);
        $application = $applications->createForUser($this->studentUser, [
            'booking_cycle_id' => $cycle->id,
            'preference' => 'Near study hall',
            'room_type' => 'standard',
            'hostel_id' => $hostel->id,
        ]);
        $this->assertSame('submitted', $application->status);
        $this->assertDatabaseHas('hostel_application_preferences', ['application_id' => $application->id, 'payable_amount' => 12000]);

        $approved = $applications->approve($application, 'Approved for allocation');
        $this->assertSame('approved', $approved->status);

        $allocation = app(HostelAllocationService::class)->assign($approved, $bed->id, '2026-07-01 09:00:00');
        $this->assertSame('active', $allocation->status);
        $this->assertDatabaseHas('hostel_beds', ['id' => $bed->id, 'status' => 'allocated']);

        $intent = $applications->createPaymentIntent($approved);
        $this->assertSame('hostel_application', $intent->purpose_type);
        $this->assertSame('12000.00', (string) $intent->amount);
        $this->assertDatabaseHas('payment_intents', ['id' => $intent->id, 'status' => 'created']);
    }

    public function test_transport_booking_approval_bus_assignment_and_payment_intent_flow(): void
    {
        $cycle = $this->openCycle('transport');
        $route = TransportRoute::query()->create([
            'institution_id' => $this->institution->id,
            'code' => 'R-01',
            'name' => 'Main Campus Route',
            'is_active' => true,
        ]);
        $stop = TransportStop::query()->create(['code' => 'STP-01', 'name' => 'Central Stop', 'is_active' => true]);
        TransportRouteStop::query()->create(['route_id' => $route->id, 'stop_id' => $stop->id, 'sequence' => 1, 'fare' => 4500]);
        $bus = TransportBus::query()->create([
            'institution_id' => $this->institution->id,
            'registration_number' => 'TN-01-TEST',
            'name' => 'Integration Bus',
            'capacity' => 40,
            'status' => 'active',
        ]);

        $applications = app(TransportApplicationService::class);
        $application = $applications->createForUser($this->studentUser, [
            'booking_cycle_id' => $cycle->id,
            'route_id' => $route->id,
            'stop_id' => $stop->id,
        ]);
        $this->assertSame('submitted', $application->status);
        $approved = $applications->approve($application, $this->staffUser, 'Approved for transport');
        $this->assertSame('approved', $approved->status);
        $this->assertDatabaseHas('transport_bookings', ['application_id' => $application->id, 'status' => 'active']);

        $booking = $approved->booking()->firstOrFail();
        $booking->update(['bus_id' => $bus->id, 'seat_number' => 7, 'assigned_at' => now(), 'assigned_by' => $this->staffUser->id]);
        $this->assertDatabaseHas('transport_bookings', ['id' => $booking->id, 'bus_id' => $bus->id, 'seat_number' => 7]);

        $intent = $applications->createPaymentIntent($approved);
        $this->assertSame('transport_application', $intent->purpose_type);
        $this->assertSame('4500.00', (string) $intent->amount);
    }

    public function test_signed_payment_callback_is_idempotent_and_marks_intent_succeeded(): void
    {
        $intent = DB::table('payment_intents')->insertGetId([
            'student_id' => $this->student->id,
            'academic_period_id' => $this->period->id,
            'reference' => 'PAY-INTEGRATION-01',
            'amount' => 4500,
            'currency' => 'INR',
            'purpose_type' => 'transport_application',
            'purpose_id' => 1,
            'status' => 'created',
            'gateway' => 'billdesk',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $payload = json_encode(['event_id' => 'EVENT-01', 'reference' => 'PAY-INTEGRATION-01', 'status' => 'success', 'amount' => 4500, 'event_type' => 'payment.success'], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $payload, 'integration-secret');
        $request = Request::create('/payments/gateways/billdesk/callback', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYMENT_SIGNATURE' => $signature], $payload);

        $events = app(PaymentCallbackService::class);
        $first = $events->process($request, 'billdesk');
        $second = $events->process($request, 'billdesk');

        $this->assertSame($first->id, $second->id);
        $this->assertSame('succeeded', DB::table('payment_intents')->where('id', $intent)->value('status'));
        $this->assertSame(1, DB::table('payment_events')->where('gateway_event_id', 'EVENT-01')->count());
    }
}
