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
        // Only run on PostgreSQL
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // =========================================================================
        // MATERIALIZED VIEWS FOR DASHBOARDS (pre-computed aggregates)
        // =========================================================================

        // Hostel occupancy dashboard (staff)
        DB::statement('
            CREATE MATERIALIZED VIEW IF NOT EXISTS mv_hostel_occupancy AS
            SELECT
                h.id AS hostel_id,
                h.name AS hostel_name,
                h.gender_policy,
                i.name AS institution_name,
                COUNT(DISTINCT hr.id) AS total_rooms,
                SUM(hr.capacity) AS total_capacity,
                COUNT(DISTINCT hb.id) FILTER (WHERE hb.status = \'available\') AS available_beds,
                COUNT(DISTINCT hb.id) FILTER (WHERE hb.status = \'occupied\') AS occupied_beds,
                COUNT(DISTINCT ha.id) FILTER (WHERE ha.status = \'active\') AS active_allocations,
                ROUND(
                    100.0 * COUNT(DISTINCT hb.id) FILTER (WHERE hb.status = \'occupied\')
                    / NULLIF(COUNT(DISTINCT hb.id), 0), 2
                ) AS occupancy_pct
            FROM hostels h
            JOIN institutions i ON i.id = h.institution_id
            LEFT JOIN hostel_rooms hr ON hr.hostel_id = h.id
            LEFT JOIN hostel_beds hb ON hb.room_id = hr.id
            LEFT JOIN hostel_allocations ha ON ha.bed_id = hb.id AND ha.status = \'active\'
            WHERE h.is_active = true
            GROUP BY h.id, h.name, h.gender_policy, i.name
        ');

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS idx_mv_hostel_occupancy_pk ON mv_hostel_occupancy(hostel_id)');

        // Student fee summary (student portal)
        DB::statement('
            CREATE MATERIALIZED VIEW IF NOT EXISTS mv_student_fee_summary AS
            SELECT
                fd.student_id,
                sp.register_number,
                ap.code AS period_code,
                SUM(fd.amount_due) AS total_due,
                SUM(fd.amount_paid) AS total_paid,
                SUM(fd.amount_due - fd.amount_paid) AS total_outstanding,
                COUNT(*) FILTER (WHERE fd.status = \'due\') AS dues_count,
                COUNT(*) FILTER (WHERE fd.status = \'paid\') AS paid_count,
                COUNT(*) FILTER (WHERE fd.status = \'overdue\') AS overdue_count
            FROM fee_dues fd
            JOIN student_profiles sp ON sp.id = fd.student_id
            JOIN academic_periods ap ON ap.id = fd.academic_period_id
            GROUP BY fd.student_id, sp.register_number, ap.code
        ');

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS idx_mv_student_fee_pk ON mv_student_fee_summary(student_id, period_code)');

        // Transport route utilization (staff)
        DB::statement('
            CREATE MATERIALIZED VIEW IF NOT EXISTS mv_transport_utilization AS
            SELECT
                tr.id AS route_id,
                tr.code AS route_code,
                tr.name AS route_name,
                i.name AS institution_name,
                tb.id AS bus_id,
                tb.registration_number,
                tb.capacity,
                COUNT(DISTINCT bk.id) FILTER (WHERE bk.status = \'active\') AS active_bookings,
                ROUND(
                    100.0 * COUNT(DISTINCT bk.id) FILTER (WHERE bk.status = \'active\')
                    / NULLIF(tb.capacity, 0), 2
                ) AS utilization_pct
            FROM transport_routes tr
            JOIN institutions i ON i.id = tr.institution_id
            LEFT JOIN transport_buses tb ON tb.institution_id = i.id AND tb.status = \'active\'
            LEFT JOIN transport_bookings bk ON bk.route_id = tr.id AND bk.status = \'active\'
            WHERE tr.is_active = true
            GROUP BY tr.id, tr.code, tr.name, i.name, tb.id, tb.registration_number, tb.capacity
        ');

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS idx_mv_transport_util_pk ON mv_transport_utilization(route_id, bus_id)');

        // Hall booking calendar view (for availability checks)
        // Only created if hall tables exist
        DB::statement('
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_name = \'hall_bookings\')
                AND EXISTS (SELECT 1 FROM information_schema.tables WHERE table_name = \'hall_rooms\') THEN
                    EXECUTE $$
                        CREATE MATERIALIZED VIEW IF NOT EXISTS mv_hall_availability AS
                        SELECT
                            hb.hall_room_id,
                            hr.name AS room_name,
                            hr.capacity,
                            hb.starts_at,
                            hb.ends_at,
                            hb.status,
                            hb.reference
                        FROM hall_bookings hb
                        JOIN hall_rooms hr ON hr.id = hb.hall_room_id
                        WHERE hb.status IN (\'confirmed\', \'pending_approval\')
                          AND hb.starts_at > now() - interval \'1 day\'
                    $$;
                    EXECUTE $$
                        CREATE INDEX IF NOT EXISTS idx_mv_hall_avail_room_time ON mv_hall_availability(hall_room_id, starts_at, ends_at)
                    $$;
                END IF;
            END
        $$;');

        // =========================================================================
        // AUTOVACUUM TUNING FOR HIGH-WRITE TABLES
        // =========================================================================

        DB::statement('ALTER TABLE IF EXISTS payment_events SET (
            autovacuum_vacuum_scale_factor = 0.05,
            autovacuum_analyze_scale_factor = 0.02
        )');

        DB::statement('ALTER TABLE IF EXISTS outbox_events SET (
            autovacuum_vacuum_scale_factor = 0.01,
            autovacuum_analyze_scale_factor = 0.01
        )');

        DB::statement('ALTER TABLE IF EXISTS audit_events SET (
            autovacuum_vacuum_scale_factor = 0.1,
            autovacuum_analyze_scale_factor = 0.05
        )');

        DB::statement('ALTER TABLE IF EXISTS fee_dues SET (
            autovacuum_vacuum_scale_factor = 0.05,
            autovacuum_analyze_scale_factor = 0.02
        )');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP MATERIALIZED VIEW IF EXISTS mv_hall_availability');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS mv_transport_utilization');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS mv_student_fee_summary');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS mv_hostel_occupancy');

        // Reset autovacuum to defaults
        DB::statement('ALTER TABLE IF EXISTS payment_events RESET (autovacuum_vacuum_scale_factor, autovacuum_analyze_scale_factor)');
        DB::statement('ALTER TABLE IF EXISTS outbox_events RESET (autovacuum_vacuum_scale_factor, autovacuum_analyze_scale_factor)');
        DB::statement('ALTER TABLE IF EXISTS audit_events RESET (autovacuum_vacuum_scale_factor, autovacuum_analyze_scale_factor)');
        DB::statement('ALTER TABLE IF EXISTS fee_dues RESET (autovacuum_vacuum_scale_factor, autovacuum_analyze_scale_factor)');
    }
};