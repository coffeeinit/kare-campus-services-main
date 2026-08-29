<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tables = [
    'transport_buses' => ['registration_number', 'capacity', 'driver_name', 'permit_expires_on'],
    'transport_routes' => ['code', 'direction', 'departure_time'],
    'transport_stops' => ['code', 'name'],
    'transport_route_stops' => ['route_id', 'stop_id', 'sequence', 'fare'],
    'transport_applications' => ['student_id', 'booking_cycle_id', 'route_id', 'stop_id', 'reference', 'status'],
    'transport_bookings' => ['application_id', 'bus_id', 'seat_number', 'assigned_by'],
    'transport_registration_configs' => ['booking_cycle_id', 'max_changes'],
    'transport_booking_change_requests' => ['booking_id', 'new_route_id', 'new_stop_id', 'status'],
    'transport_approval_actions' => ['application_id', 'action', 'to_status'],
    'transport_fee_sync_logs' => ['application_id', 'idempotency_key', 'status'],
    'transport_media' => ['media_type', 'path', 'mime_type'],
    'transport_offline_payments' => ['application_id', 'reference', 'status', 'rejection_reason'],
];
foreach ($tables as $table => $columns) {
    if (! Schema::hasTable($table)) throw new RuntimeException("Missing table {$table}");
    foreach ($columns as $column) if (! Schema::hasColumn($table, $column)) throw new RuntimeException("Missing {$table}.{$column}");
    printf("TABLE %s: %d columns checked\n", $table, count($columns));
}
printf("Transport schema verification passed.\n");
