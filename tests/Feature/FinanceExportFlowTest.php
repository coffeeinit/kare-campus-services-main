<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\Institution;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FinanceExportFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_csv_and_xlsx_exports_are_available_to_finance_role(): void
    {
        $institution = Institution::query()->create(['code' => 'EXPORT-01', 'name' => 'Export University', 'is_active' => true]);
        $period = AcademicPeriod::query()->create(['code' => 'EXPORT-AY', 'name' => 'Export Year', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'is_current' => true]);
        $person = Person::query()->create(['external_id' => 'EXPORT-PERSON', 'first_name' => 'Export', 'last_name' => 'Student', 'email' => 'export-student@example.test']);
        $student = DB::table('student_profiles')->insertGetId(['person_id' => $person->id, 'institution_id' => $institution->id, 'register_number' => 'EXPORT-STU', 'admission_number' => 'EXPORT-ADM', 'joining_year' => 2026, 'current_year' => 1, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $feeHead = DB::table('fee_heads')->insertGetId(['code' => 'EXPORT-FEE', 'name' => 'Export Fee', 'service_type' => 'hostel', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('fee_dues')->insert(['student_id' => $student, 'fee_head_id' => $feeHead, 'academic_period_id' => $period->id, 'amount_due' => 1000, 'amount_paid' => 0, 'status' => 'due', 'source_type' => 'hostel', 'source_id' => 1, 'due_on' => today(), 'created_at' => now(), 'updated_at' => now()]);
        $finance = User::factory()->create();
        $finance->assignRole('finance_officer');

        $this->actingAs($finance)->get(route('finance.reports.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->actingAs($finance)->get(route('finance.reports.export.xlsx'))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
