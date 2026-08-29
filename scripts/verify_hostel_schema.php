<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$required = [
    'hostels' => ['id', 'institution_id', 'code', 'name', 'gender_policy', 'is_active'],
    'hostel_rooms' => ['id', 'hostel_id', 'block', 'room_number', 'capacity', 'status'],
    'hostel_beds' => ['id', 'room_id', 'bed_number', 'status'],
    'hostel_applications' => ['id', 'student_id', 'booking_cycle_id', 'reference', 'preference', 'status', 'review_notes'],
    'hostel_allocations' => ['id', 'application_id', 'bed_id', 'starts_at', 'ends_at', 'status'],
    'hostel_leave_requests' => ['id', 'student_id', 'application_id', 'leave_type', 'starts_at', 'ends_at', 'reason', 'status', 'reviewed_by', 'reviewed_at', 'review_notes'],
    'hostel_attendance' => ['id', 'student_id', 'allocation_id', 'attendance_date', 'status', 'source', 'recorded_by'],
    'hostel_permission_requests' => ['id', 'student_id', 'from_at', 'to_at', 'permission_type', 'reason', 'status'],
    'hostel_staff_assignments' => ['id', 'hostel_id', 'staff_id', 'assignment_type', 'starts_on', 'ends_on', 'is_active'],
    'hostel_charge_types' => ['id', 'hostel_id', 'code', 'name', 'category', 'amount', 'one_semester', 'is_active'],
    'hostel_application_preferences' => ['id', 'application_id', 'semester_year', 'bed_type', 'room_type', 'hostel_id', 'food_diet', 'mess_type', 'payable_amount'],
    'hostel_gate_access_logs' => ['id', 'student_id', 'recorded_by', 'direction', 'decision', 'source', 'token_hash', 'reason', 'scanned_at'],
];

$failed = false;
foreach ($required as $table => $columns) {
    if (! Schema::hasTable($table)) {
        fwrite(STDERR, "MISSING TABLE {$table}\n");
        $failed = true;
        continue;
    }
    $actual = Schema::getColumnListing($table);
    $missing = array_values(array_diff($columns, $actual));
    printf("TABLE %s: %d columns checked\n", $table, count($columns));
    if ($missing) {
        fwrite(STDERR, "MISSING COLUMNS {$table}: ".implode(',', $missing)."\n");
        $failed = true;
    }
}

if ($failed) {
    exit(1);
}

echo "Hostel schema verification passed.\n";
