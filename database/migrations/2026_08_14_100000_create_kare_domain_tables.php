<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        // Index for active period lookups
        DB::statement('CREATE INDEX IF NOT EXISTS idx_academic_periods_current ON academic_periods(is_current) WHERE is_current = true');

        Schema::create('institutions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 200);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 200);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
        });

        Schema::create('programmes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 60);
            $table->string('name', 200);
            $table->unsignedSmallInteger('duration_years')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
        });

        Schema::create('persons', function (Blueprint $table): void {
            $table->id();
            $table->string('external_id', 100)->nullable()->unique();
            $table->string('first_name', 120);
            $table->string('last_name', 120)->nullable();
            $table->string('email', 255)->nullable()->index();
            $table->string('mobile', 30)->nullable()->index();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 30)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Composite indexes for person search
        DB::statement('CREATE INDEX IF NOT EXISTS idx_persons_email ON persons(email) WHERE email IS NOT NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_persons_mobile ON persons(mobile) WHERE mobile IS NOT NULL');

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('person_id')->nullable()->after('id')->constrained('persons')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('password');
        });

        // User indexes
        DB::statement('CREATE INDEX IF NOT EXISTS idx_users_person ON users(person_id) WHERE person_id IS NOT NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_users_active ON users(is_active) WHERE is_active = true');

        Schema::create('student_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained('persons')->cascadeOnDelete();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('register_number', 80)->unique();
            $table->string('admission_number', 80)->nullable()->unique();
            $table->unsignedSmallInteger('joining_year')->nullable();
            $table->unsignedSmallInteger('current_year')->nullable();
            $table->string('status', 40)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained('persons')->cascadeOnDelete();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_number', 80)->unique();
            $table->string('designation', 150)->nullable();
            $table->string('status', 40)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('booking_cycles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_period_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 30); // hostel or transport
            $table->string('name', 160);
            $table->timestamp('opens_at');
            $table->timestamp('closes_at');
            $table->string('status', 30)->default('draft')->index();
            $table->json('eligibility_rules')->nullable();
            $table->boolean('enforce_single_service_choice')->default(true);
            $table->timestamps();
            $table->unique(['academic_period_id', 'service_type', 'name']);
        });

        Schema::create('fee_heads', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 180);
            $table->string('service_type', 30)->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('fee_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fee_head_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('INR');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['academic_period_id', 'fee_head_id']);
        });

        Schema::create('fee_dues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('fee_head_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_period_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_due', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('status', 30)->default('due')->index();
            $table->date('due_on')->nullable();
            $table->string('source_type', 60)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['source_type', 'source_id']);
        });

        // Fee dues indexes
        DB::statement('CREATE INDEX IF NOT EXISTS idx_fee_dues_student_period ON fee_dues(student_id, academic_period_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_fee_dues_source ON fee_dues(source_type, source_id)');

        Schema::create('payment_intents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('academic_period_id')->constrained()->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('purpose_type', 60);
            $table->unsignedBigInteger('purpose_id');
            $table->string('status', 30)->default('created')->index();
            $table->string('gateway', 60)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['purpose_type', 'purpose_id']);
        });

        // Critical indexes for payment lookups
        DB::statement('CREATE INDEX IF NOT EXISTS idx_payment_intents_reference ON payment_intents(reference)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_payment_intents_student_period ON payment_intents(student_id, academic_period_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_payment_intents_purpose ON payment_intents(purpose_type, purpose_id)');

        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_intent_id')->constrained()->cascadeOnDelete();
            $table->string('gateway_event_id', 180)->unique();
            $table->string('event_type', 60);
            $table->string('status', 30);
            $table->decimal('amount', 12, 2)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();
            $table->index(['payment_intent_id', 'status']);
        });

        // Idempotent callback lookup
        DB::statement('CREATE INDEX IF NOT EXISTS idx_payment_events_gateway_event ON payment_events(gateway_event_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_payment_events_intent_status ON payment_events(payment_intent_id, status)');

        Schema::create('receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_intent_id')->unique()->constrained()->restrictOnDelete();
            $table->string('receipt_number', 100)->unique();
            $table->timestamp('issued_at');
            $table->string('status', 30)->default('issued');
            $table->timestamps();
        });

        Schema::create('student_service_choices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 30); // hostel or transport
            $table->unsignedBigInteger('booking_id');
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'academic_period_id']);
            $table->index(['service_type', 'booking_id']);
        });

        Schema::create('hostels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 180);
            $table->string('gender_policy', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
        });

        Schema::create('hostel_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->string('block', 80)->nullable();
            $table->string('room_number', 50);
            $table->unsignedSmallInteger('capacity');
            $table->string('status', 30)->default('available')->index();
            $table->timestamps();
            $table->unique(['hostel_id', 'block', 'room_number']);
        });

        Schema::create('hostel_beds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->string('bed_number', 50);
            $table->string('status', 30)->default('available')->index();
            $table->timestamps();
            $table->unique(['room_id', 'bed_number']);
        });

        Schema::create('hostel_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('booking_cycle_id')->constrained()->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('preference', 100)->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'booking_cycle_id']);
        });

        Schema::create('hostel_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('hostel_applications')->restrictOnDelete();
            $table->foreignId('bed_id')->constrained('hostel_beds')->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->index(['bed_id', 'starts_at', 'ends_at']);
        });

        Schema::create('transport_buses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('registration_number', 60)->unique();
            $table->string('name', 120)->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('transport_routes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 60);
            $table->string('name', 180);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
        });

        Schema::create('transport_stops', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 180);
            $table->string('latitude', 30)->nullable();
            $table->string('longitude', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transport_route_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->foreignId('stop_id')->constrained('transport_stops')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->decimal('fare', 12, 2)->nullable();
            $table->timestamps();
            $table->unique(['route_id', 'stop_id']);
            $table->unique(['route_id', 'sequence']);
        });

        Schema::create('transport_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('booking_cycle_id')->constrained()->restrictOnDelete();
            $table->foreignId('route_id')->constrained('transport_routes')->restrictOnDelete();
            $table->foreignId('stop_id')->constrained('transport_stops')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('status', 30)->default('draft')->index();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'booking_cycle_id']);
        });

        Schema::create('transport_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('transport_applications')->restrictOnDelete();
            $table->foreignId('bus_id')->nullable()->constrained('transport_buses')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 120);
            $table->string('auditable_type', 180)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('request_id', 100)->nullable()->index();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['auditable_type', 'auditable_id']);
        });

        // Audit query indexes
        DB::statement('CREATE INDEX IF NOT EXISTS idx_audit_events_actor ON audit_events(actor_id, created_at DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_audit_events_entity ON audit_events(auditable_type, auditable_id, created_at DESC)');

        Schema::create('outbox_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type', 180);
            $table->string('aggregate_type', 180);
            $table->unsignedBigInteger('aggregate_id');
            $table->uuid('event_uuid')->unique();
            $table->json('payload');
            $table->string('status', 30)->default('pending')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['aggregate_type', 'aggregate_id']);
        });

        // Queue polling index (critical for performance)
        DB::statement('CREATE INDEX IF NOT EXISTS idx_outbox_events_status_available ON outbox_events(status, available_at) WHERE status = \'pending\'');
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('transport_bookings');
        Schema::dropIfExists('transport_applications');
        Schema::dropIfExists('transport_route_stops');
        Schema::dropIfExists('transport_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('transport_buses');
        Schema::dropIfExists('hostel_allocations');
        Schema::dropIfExists('hostel_applications');
        Schema::dropIfExists('hostel_beds');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostels');
        Schema::dropIfExists('student_service_choices');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_intents');
        Schema::dropIfExists('fee_dues');
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('fee_heads');
        Schema::dropIfExists('booking_cycles');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('person_id');
            $table->dropColumn('is_active');
        });
        Schema::dropIfExists('persons');
        Schema::dropIfExists('programmes');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('academic_periods');
    }
};
