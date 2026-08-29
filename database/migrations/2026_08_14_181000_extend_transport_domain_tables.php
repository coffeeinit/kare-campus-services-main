<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_buses', function (Blueprint $table): void {
            $table->string('driver_name', 180)->nullable();
            $table->string('driver_phone', 30)->nullable();
            $table->string('conductor_name', 180)->nullable();
            $table->string('conductor_phone', 30)->nullable();
            $table->string('permit_number', 100)->nullable();
            $table->date('permit_expires_on')->nullable();
            $table->string('photo_path', 500)->nullable();
        });

        Schema::table('transport_routes', function (Blueprint $table): void {
            $table->string('direction', 30)->nullable();
            $table->time('departure_time')->nullable();
            $table->time('return_time')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::table('transport_bookings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('seat_number')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['bus_id', 'status']);
        });

        Schema::create('transport_registration_configs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_cycle_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('allow_online_payment')->default(true);
            $table->boolean('allow_offline_payment')->default(true);
            $table->unsignedSmallInteger('max_changes')->default(1);
            $table->json('eligibility_rules')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_booking_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('transport_bookings')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('old_route_id')->constrained('transport_routes')->restrictOnDelete();
            $table->foreignId('old_stop_id')->constrained('transport_stops')->restrictOnDelete();
            $table->foreignId('new_route_id')->constrained('transport_routes')->restrictOnDelete();
            $table->foreignId('new_stop_id')->constrained('transport_stops')->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_approval_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('transport_applications')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['application_id', 'created_at']);
        });

        Schema::create('transport_fee_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('transport_applications')->restrictOnDelete();
            $table->foreignId('fee_due_id')->nullable()->constrained('fee_dues')->nullOnDelete();
            $table->string('operation', 40);
            $table->string('status', 30)->default('pending')->index();
            $table->string('idempotency_key', 180)->unique();
            $table->text('error_message')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('student_profiles')->cascadeOnDelete();
            $table->foreignId('bus_id')->nullable()->constrained('transport_buses')->cascadeOnDelete();
            $table->string('media_type', 40);
            $table->string('path', 500);
            $table->string('mime_type', 120);
            $table->unsignedInteger('size_bytes');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'media_type']);
            $table->index(['bus_id', 'media_type']);
        });

        // Transport indexes
        DB::statement('CREATE INDEX IF NOT EXISTS idx_transport_bookings_student_status ON transport_bookings(student_id, status) WHERE status = \'active\'');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_transport_bookings_bus_time ON transport_bookings(bus_id, starts_at, ends_at) WHERE status = \'active\'');
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_media');
        Schema::dropIfExists('transport_fee_sync_logs');
        Schema::dropIfExists('transport_approval_actions');
        Schema::dropIfExists('transport_booking_change_requests');
        Schema::dropIfExists('transport_registration_configs');
        Schema::table('transport_bookings', function (Blueprint $table): void {
            $table->dropForeign(['assigned_by']);
            $table->dropIndex(['bus_id', 'status']);
            $table->dropColumn(['seat_number', 'assigned_at', 'assigned_by']);
        });
        Schema::table('transport_routes', function (Blueprint $table): void {
            $table->dropColumn(['direction', 'departure_time', 'return_time', 'notes']);
        });
        Schema::table('transport_buses', function (Blueprint $table): void {
            $table->dropColumn(['driver_name', 'driver_phone', 'conductor_name', 'conductor_phone', 'permit_number', 'permit_expires_on', 'photo_path']);
        });
    }
};
