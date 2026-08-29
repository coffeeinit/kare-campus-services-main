<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Person;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TransportProfileFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_update_legacy_transport_profile_details(): void
    {
        $institution = Institution::query()->create(['code' => 'TP-01', 'name' => 'Transport Profile University', 'is_active' => true]);
        $person = Person::query()->create(['external_id' => 'TP-PERSON', 'first_name' => 'Transport', 'last_name' => 'Student', 'email' => 'old-transport@example.test', 'mobile' => '9000000000']);
        $student = StudentProfile::query()->create(['person_id' => $person->id, 'institution_id' => $institution->id, 'register_number' => 'TP-STU', 'admission_number' => 'TP-ADM', 'joining_year' => 2024, 'current_year' => 2, 'status' => 'active']);
        $user = User::factory()->create(['person_id' => $person->id]);
        app(IdentityAccountService::class)->createStudent($user, $student->id);
        $user->assignRole('student');

        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs($user)->get(route('student.transport.profile.edit'))->assertOk();
        $this->actingAs($user)->put(route('student.transport.profile.update'), ['mobile' => '9111111111', 'email' => 'new-transport@example.test', 'joining_year' => 2025, 'current_year' => 3])->assertRedirect();

        $this->assertDatabaseHas('persons', ['id' => $person->id, 'mobile' => '9111111111', 'email' => 'new-transport@example.test']);
        $this->assertDatabaseHas('student_profiles', ['id' => $student->id, 'joining_year' => 2025, 'current_year' => 3]);
    }
}
