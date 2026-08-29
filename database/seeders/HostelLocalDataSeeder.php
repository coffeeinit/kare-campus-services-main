<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HostelLocalDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        DB::transaction(function () use ($now): void {
            $institutionId = DB::table('institutions')->where('code', 'KARE')->value('id');
            if (! $institutionId) {
                $institutionId = DB::table('institutions')->insertGetId(['code' => 'KARE', 'name' => 'Kalasalingam Academy of Research and Education', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $departmentId = DB::table('departments')->where(['institution_id' => $institutionId, 'code' => 'CSE'])->value('id');
            if (! $departmentId) {
                $departmentId = DB::table('departments')->insertGetId(['institution_id' => $institutionId, 'code' => 'CSE', 'name' => 'Computer Science and Engineering', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $programmeId = DB::table('programmes')->where(['institution_id' => $institutionId, 'code' => 'BTECH-CSE'])->value('id');
            if (! $programmeId) {
                $programmeId = DB::table('programmes')->insertGetId(['institution_id' => $institutionId, 'department_id' => $departmentId, 'code' => 'BTECH-CSE', 'name' => 'B.Tech Computer Science and Engineering', 'duration_years' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $periodId = DB::table('academic_periods')->where('code', '2026-27')->value('id');
            if (! $periodId) {
                $periodId = DB::table('academic_periods')->insertGetId(['code' => '2026-27', 'name' => 'Academic Year 2026-27', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'is_current' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $cycleId = DB::table('booking_cycles')->where(['academic_period_id' => $periodId, 'service_type' => 'hostel', 'name' => 'Hostel Booking 2026-27'])->value('id');
            if (! $cycleId) {
                $cycleId = DB::table('booking_cycles')->insertGetId(['academic_period_id' => $periodId, 'service_type' => 'hostel', 'name' => 'Hostel Booking 2026-27', 'opens_at' => '2026-06-01 00:00:00', 'closes_at' => '2026-12-31 23:59:59', 'status' => 'open', 'eligibility_rules' => json_encode(['active_student' => true]), 'enforce_single_service_choice' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $hostelId = DB::table('hostels')->where(['institution_id' => $institutionId, 'code' => 'BLOCK-A'])->value('id');
            if (! $hostelId) {
                $hostelId = DB::table('hostels')->insertGetId(['institution_id' => $institutionId, 'code' => 'BLOCK-A', 'name' => 'Hostel Block A', 'gender_policy' => 'mixed', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach (['101' => 2, '102' => 4] as $roomNumber => $capacity) {
                $roomId = DB::table('hostel_rooms')->where(['hostel_id' => $hostelId, 'block' => 'A', 'room_number' => $roomNumber])->value('id');
                if (! $roomId) {
                    $roomId = DB::table('hostel_rooms')->insertGetId(['hostel_id' => $hostelId, 'block' => 'A', 'room_number' => $roomNumber, 'capacity' => $capacity, 'status' => 'available', 'created_at' => $now, 'updated_at' => $now]);
                }
                for ($number = 1; $number <= $capacity; $number++) {
                    DB::table('hostel_beds')->updateOrInsert(['room_id' => $roomId, 'bed_number' => (string) $number], ['status' => 'available', 'created_at' => $now, 'updated_at' => $now]);
                }
            }
            foreach ([['HOSTEL-ROOM-SINGLE', 'Single Room', 'room', 'single', null, 45000], ['HOSTEL-BED-SHARED', 'Shared Bed', 'bed', null, 'shared', 30000], ['HOSTEL-MESS-VEG', 'Vegetarian Mess', 'mess', null, null, 18000], ['HOSTEL-CONCESSION-MERIT', 'Merit Concession', 'concession', null, null, -5000]] as [$code, $name, $category, $roomType, $bedType, $amount]) {
                DB::table('hostel_charge_types')->updateOrInsert(['code' => $code], ['hostel_id' => $hostelId, 'name' => $name, 'category' => $category, 'room_type' => $roomType, 'bed_type' => $bedType, 'amount' => $amount, 'one_semester' => false, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $this->provisionPersonAndUser($institutionId, $programmeId, $periodId, $cycleId, $now, 'student.demo@kare.edu', 'STU-DEMO-001', 'Demo', 'Student', 'student', 'hostel.booking.create');
            $this->provisionPersonAndUser($institutionId, null, $periodId, $cycleId, $now, 'hostel.admin@kare.edu', 'STAFF-HOSTEL-001', 'Hostel', 'Administrator', 'hostel_admin', 'hostel.master_data.manage');
        });
    }

    private function provisionPersonAndUser(int $institutionId, ?int $programmeId, int $periodId, int $cycleId, $now, string $email, string $externalId, string $firstName, string $lastName, string $role, string $permission): void
    {
        DB::table('persons')->updateOrInsert(['external_id' => $externalId], ['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'mobile' => '9000000000', 'gender' => 'unspecified', 'metadata' => json_encode(['local_demo' => true]), 'created_at' => $now, 'updated_at' => $now]);
        $personId = DB::table('persons')->where('external_id', $externalId)->value('id');
        $user = User::updateOrCreate(['email' => $email], ['name' => $firstName.' '.$lastName, 'password' => Hash::make('ChangeMe!2026'), 'person_id' => $personId, 'is_active' => true]);
        $user->syncRoles([$role]);
        if ($role === 'student') {
            DB::table('student_profiles')->updateOrInsert(['register_number' => $externalId], ['person_id' => $personId, 'institution_id' => $institutionId, 'programme_id' => $programmeId, 'admission_number' => 'ADM-'.$externalId, 'joining_year' => 2026, 'current_year' => 1, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        } else {
            DB::table('staff_profiles')->updateOrInsert(['employee_number' => $externalId], ['person_id' => $personId, 'institution_id' => $institutionId, 'designation' => 'Hostel Administrator', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}
