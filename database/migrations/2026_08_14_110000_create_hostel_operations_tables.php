<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('hostel_applications')->nullOnDelete();
            $table->string('leave_type', 50);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->text('reason');
            $table->string('status', 30)->default('submitted')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status']);
        });

        Schema::create('hostel_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('allocation_id')->nullable()->constrained('hostel_allocations')->nullOnDelete();
            $table->date('attendance_date');
            $table->string('status', 30)->default('present');
            $table->string('source', 30)->default('staff');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'attendance_date']);
            $table->index(['attendance_date', 'status']);
        });

        // Hostel allocation indexes (bed conflict prevention, student current allocation)
        DB::statement('CREATE INDEX IF NOT EXISTS idx_hostel_allocations_bed_time ON hostel_allocations(bed_id, starts_at, ends_at) WHERE status = \'active\'');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_hostel_allocations_student_status ON hostel_allocations(student_id, status) WHERE status IN (\'active\', \'checked_in\')');

        // Hostel application indexes
        DB::statement('CREATE INDEX IF NOT EXISTS idx_hostel_applications_student_cycle ON hostel_applications(student_id, booking_cycle_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_hostel_applications_cycle_status ON hostel_applications(booking_cycle_id, status)');

        // Booking cycle active lookup
        DB::statement('CREATE INDEX IF NOT EXISTS idx_booking_cycles_active ON booking_cycles(academic_period_id, service_type, status) WHERE status = \'open\'');
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_attendance');
        Schema::dropIfExists('hostel_leave_requests');
    }
};
