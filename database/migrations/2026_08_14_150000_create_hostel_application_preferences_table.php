<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hostel_application_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('hostel_applications')->cascadeOnDelete();
            $table->string('semester_year', 40)->nullable();
            $table->string('bed_type', 50)->nullable();
            $table->string('room_type', 50)->nullable();
            $table->foreignId('hostel_id')->nullable()->constrained()->nullOnDelete();
            $table->string('food_diet', 50)->nullable();
            $table->string('mess_type', 80)->nullable();
            $table->decimal('payable_amount', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_application_preferences');
    }
};
