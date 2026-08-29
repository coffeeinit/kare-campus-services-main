<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hostel_gate_access_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('direction', 10);
            $table->string('decision', 20);
            $table->string('source', 20)->default('manual');
            $table->string('token_hash', 128)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('scanned_at');
            $table->timestamps();
            $table->index(['student_id', 'scanned_at']);
            $table->index(['decision', 'scanned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_gate_access_logs');
    }
};
