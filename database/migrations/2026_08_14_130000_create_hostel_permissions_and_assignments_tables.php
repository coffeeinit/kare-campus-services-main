<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hostel_permission_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->dateTime('from_at');
            $table->dateTime('to_at');
            $table->string('permission_type', 50);
            $table->text('reason');
            $table->string('status', 30)->default('submitted')->index();
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status']);
        });
        Schema::create('hostel_staff_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hostel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->string('assignment_type', 50)->default('assistant_warden');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['hostel_id', 'assignment_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_staff_assignments');
        Schema::dropIfExists('hostel_permission_requests');
    }
};
