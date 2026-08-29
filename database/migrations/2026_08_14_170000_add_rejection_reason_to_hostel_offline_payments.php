<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('hostel_offline_payments', 'rejection_reason')) {
            Schema::table('hostel_offline_payments', function (Blueprint $table): void {
                $table->text('rejection_reason')->nullable()->after('remarks');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hostel_offline_payments', 'rejection_reason')) {
            Schema::table('hostel_offline_payments', function (Blueprint $table): void {
                $table->dropColumn('rejection_reason');
            });
        }
    }
};
