<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('halls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->unique(['institution_id', 'code']);
            $table->timestamps();
        });

        Schema::create('hall_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hall_id')->constrained('halls')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('block_or_floor')->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('available')->index();
            $table->unique(['hall_id', 'name']);
            $table->timestamps();
        });

        Schema::create('hall_amenities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('default_price', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hall_pricing', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hall_room_id')->constrained('hall_rooms')->cascadeOnDelete();
            $table->string('label', 80);
            $table->decimal('amount', 10, 2);
            $table->string('billing_mode', 20)->default('flat');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hall_room_amenity', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hall_room_id')->constrained('hall_rooms')->cascadeOnDelete();
            $table->foreignId('hall_amenity_id')->constrained('hall_amenities')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unique(['hall_room_id', 'hall_amenity_id']);
            $table->timestamps();
        });

        Schema::create('hall_approval_flows', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('event_type', 30)->default('general')->index();
            $table->json('steps');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hall_bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('hall_room_id')->constrained('hall_rooms')->restrictOnDelete();
            $table->foreignId('booker_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approval_flow_id')->nullable()->constrained('hall_approval_flows')->nullOnDelete();
            $table->string('event_type', 30)->default('department')->index();
            $table->string('event_name', 180);
            $table->text('purpose')->nullable();
            $table->string('club_name', 180)->nullable();
            $table->string('department', 180)->nullable();
            $table->unsignedInteger('expected_attendees')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('current_step')->default(0);
            $table->string('status', 30)->default('pending_approval')->index();
            $table->string('payment_status', 20)->default('free')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['hall_room_id', 'starts_at', 'ends_at']);
        });

        Schema::create('hall_booking_amenities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hall_booking_id')->constrained('hall_bookings')->cascadeOnDelete();
            $table->foreignId('hall_amenity_id')->constrained('hall_amenities')->restrictOnDelete();
            $table->decimal('price_at_booking', 10, 2);
            $table->timestamps();
        });

        Schema::create('hall_booking_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hall_booking_id')->constrained('hall_bookings')->cascadeOnDelete();
            $table->string('step_label', 80);
            $table->string('action', 20);
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('acted_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('hall_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Default multi-stage approval flows (staff/department model — no student booking):
        // uni_level  → created by admin/registrar, auto-approved (single registrar step, skipped on create).
        // club       → club_admin -> student_affairs -> registrar.
        // department → hod -> registrar.
        // general    → hall_admin (fallback single step).
        DB::table('hall_approval_flows')->insert([
            ['name' => 'University level (auto-approve)', 'description' => 'University-level events raised by admin/registrar are confirmed on create.', 'event_type' => 'uni_level', 'steps' => json_encode(['registrar']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Club level', 'description' => 'Club events: club_admin -> student_affairs -> registrar.', 'event_type' => 'club', 'steps' => json_encode(['club_admin', 'student_affairs', 'registrar']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Department level', 'description' => 'Department events: hod -> registrar.', 'event_type' => 'department', 'steps' => json_encode(['hod', 'registrar']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'General', 'description' => 'Fallback single-step hall_admin approval.', 'event_type' => 'general', 'steps' => json_encode(['hall_admin']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('hall_settings')->insert([
            ['key' => 'booking_rules', 'value' => 'Staff and department bookings only. University-level events by admin/registrar auto-confirm.', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'payments_mode', 'value' => 'free', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // The 210000 matview migration runs before these tables exist under
        // migrate:fresh, so it skips them — create the guarded matview here.
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }
        DB::statement('CREATE MATERIALIZED VIEW IF NOT EXISTS mv_hall_availability AS SELECT hb.hall_room_id, hr.name AS room_name, hr.capacity, hb.starts_at, hb.ends_at, hb.status, hb.reference FROM hall_bookings hb JOIN hall_rooms hr ON hr.id = hb.hall_room_id WHERE hb.status IN (\'confirmed\', \'pending_approval\') AND hb.starts_at > now() - interval \'1 day\'');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_mv_hall_avail_room_time ON mv_hall_availability(hall_room_id, starts_at, ends_at)');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP MATERIALIZED VIEW IF EXISTS mv_hall_availability');
        }
        Schema::dropIfExists('hall_booking_approvals');
        Schema::dropIfExists('hall_booking_amenities');
        Schema::dropIfExists('hall_bookings');
        Schema::dropIfExists('hall_approval_flows');
        Schema::dropIfExists('hall_room_amenity');
        Schema::dropIfExists('hall_pricing');
        Schema::dropIfExists('hall_amenities');
        Schema::dropIfExists('hall_rooms');
        Schema::dropIfExists('hall_settings');
        Schema::dropIfExists('halls');
    }
};
