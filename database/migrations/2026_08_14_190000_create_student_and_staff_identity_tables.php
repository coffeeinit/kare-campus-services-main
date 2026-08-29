<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->unique()->constrained('student_profiles')->restrictOnDelete();
            $table->string('identity_status', 30)->default('active')->index();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->unique()->constrained('persons')->restrictOnDelete();
            $table->string('employee_number', 80)->unique();
            $table->string('department', 180)->nullable();
            $table->string('designation', 180)->nullable();
            $table->string('identity_status', 30)->default('active')->index();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });

        // Student profile register number index
        DB::statement('CREATE INDEX IF NOT EXISTS idx_student_profiles_register ON student_profiles(register_number)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_student_profiles_status ON student_profiles(status)');
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_identities');
        Schema::dropIfExists('student_identities');
    }
};
