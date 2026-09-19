<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HallBooking;
use App\Models\Institution;
use App\Models\Person;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HallBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_department_booking_follows_hod_registrar_approval_to_confirmed(): void
    {
        [$admin, $hod] = $this->staffUsers();

        $this->withoutMiddleware(PreventRequestForgery::class);
        $institution = Institution::query()->create(['code' => 'HALL-01', 'name' => 'Hall University', 'is_active' => true]);

        $this->actingAs($admin)->post(route('halls.admin.halls.store'), [
            'institution_id' => $institution->id, 'code' => 'H-MAIN', 'name' => 'Main Hall', 'location' => 'Block A', 'capacity' => 500,
        ])->assertRedirect();
        $hallId = \DB::table('halls')->where('code', 'H-MAIN')->value('id');
        $this->assertNotNull($hallId);

        $this->actingAs($admin)->post(route('halls.admin.halls.rooms.store', $hallId), [
            'name' => 'Auditorium', 'capacity' => 300,
        ])->assertRedirect();
        $roomId = \DB::table('hall_rooms')->where('name', 'Auditorium')->value('id');
        $this->assertNotNull($roomId);

        $this->actingAs($admin)->post(route('halls.bookings.store'), [
            'hall_room_id' => $roomId, 'event_type' => 'department', 'event_name' => 'Dept seminar',
            'department' => 'Physics', 'starts_at' => '2026-10-01 10:00:00', 'ends_at' => '2026-10-01 12:00:00',
        ])->assertRedirect();
        $this->assertDatabaseHas('hall_bookings', ['event_name' => 'Dept seminar', 'status' => 'pending_approval', 'payment_status' => 'free']);
        $booking = HallBooking::query()->where('event_name', 'Dept seminar')->firstOrFail();

        $this->actingAs($hod)->post(route('halls.approvals.approve', $booking))->assertRedirect();
        $this->assertDatabaseHas('hall_bookings', ['id' => $booking->id, 'status' => 'pending_approval', 'current_step' => 1]);

        $registrar = $this->staffUserWithRole('registrar', 'HALL-REG');
        $this->actingAs($registrar)->post(route('halls.approvals.approve', $booking))->assertRedirect();
        $this->assertDatabaseHas('hall_bookings', ['id' => $booking->id, 'status' => 'confirmed']);

        // Overlapping request on the same room is rejected.
        $this->actingAs($admin)->post(route('halls.bookings.store'), [
            'hall_room_id' => $roomId, 'event_type' => 'department', 'event_name' => 'Clash event',
            'department' => 'Physics', 'starts_at' => '2026-10-01 11:00:00', 'ends_at' => '2026-10-01 13:00:00',
        ])->assertRedirect();
        $this->assertDatabaseMissing('hall_bookings', ['event_name' => 'Clash event']);

        // Free model: payment intent explains no charge instead of creating one.
        $this->actingAs($admin)->post(route('halls.bookings.payment-intent', $booking))->assertRedirect();
        $this->assertDatabaseCount('payment_intents', 0);
    }

    public function test_university_level_booking_auto_confirms(): void
    {
        [$admin] = $this->staffUsers();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $institution = Institution::query()->create(['code' => 'HALL-02', 'name' => 'Hall University Two', 'is_active' => true]);
        $hallId = \DB::table('halls')->insertGetId(['institution_id' => $institution->id, 'code' => 'H-UNI', 'name' => 'Uni Hall', 'capacity' => 1000, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $roomId = \DB::table('hall_rooms')->insertGetId(['hall_id' => $hallId, 'name' => 'Grand Hall', 'capacity' => 800, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($admin)->post(route('halls.bookings.store'), [
            'hall_room_id' => $roomId, 'event_type' => 'uni_level', 'event_name' => 'Convocation',
            'starts_at' => '2026-11-01 09:00:00', 'ends_at' => '2026-11-01 13:00:00',
        ])->assertRedirect();
        $this->assertDatabaseHas('hall_bookings', ['event_name' => 'Convocation', 'status' => 'confirmed']);
    }

    public function test_hall_route_blueprint_resolves(): void
    {
        $names = collect(app('router')->getRoutes()->getRoutes())->map(fn ($route) => $route->getName())->filter()->values();
        foreach (['halls.index', 'halls.bookings.store', 'halls.approvals.approve', 'halls.reports.index', 'halls.admin.dashboard', 'halls.webhook'] as $name) {
            $this->assertTrue($names->contains($name), 'Missing route: '.$name);
        }
        $byName = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => $route->getName() !== null)->keyBy(fn ($route) => $route->getName());
        $this->assertContains('permission:halls.book', $byName['halls.bookings.store']->middleware());
        $this->assertContains('permission:halls.payments.view', $byName['halls.bookings.invoice']->middleware());
        $this->assertContains('permission:halls.reports.export', $byName['halls.reports.export']->middleware());
        $this->assertSame(\App\Http\Controllers\Hall\HallBookingController::class.'@store', $byName['halls.bookings.store']->getActionName());
    }

    /** @return array{0: User, 1: User} */
    private function staffUsers(): array
    {
        $admin = $this->staffUserWithRole('hall_admin', 'HALL-ADM');
        $hod = $this->staffUserWithRole('hod', 'HALL-HOD');

        return [$admin, $hod];
    }

    private function staffUserWithRole(string $role, string $suffix): User
    {
        $person = Person::query()->create(['external_id' => $suffix.'-P', 'first_name' => 'Hall', 'last_name' => ucfirst($role), 'email' => strtolower($suffix).'@example.test']);
        $user = User::factory()->create(['person_id' => $person->id]);
        app(IdentityAccountService::class)->createStaff($user, $person->id, $suffix.'-EMP');
        $user->assignRole($role);

        return $user;
    }
}
