<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hostel_charge_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hostel_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 60)->unique();
            $table->string('name', 180);
            $table->string('category', 40); // concession, mess, room, bed, other
            $table->string('room_type', 50)->nullable();
            $table->string('bed_type', 50)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('one_semester')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_charge_types');
    }
};
