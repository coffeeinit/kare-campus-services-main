<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hostel_staff_assignments', function (Blueprint $table): void {
            $table->text('room_scope')->nullable()->after('assignment_type');
        });
    }

    public function down(): void
    {
        Schema::table('hostel_staff_assignments', function (Blueprint $table): void {
            $table->dropColumn('room_scope');
        });
    }
};
