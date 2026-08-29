<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * RBAC is schema data, not runtime seed data.
 *
 * The authoritative permission catalog, roles, and role-permission assignments
 * are created by the versioned RBAC data migration. This seeder intentionally
 * performs no writes so `db:seed` cannot silently drift authorization policy.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Intentionally empty. Run migrations to create or change RBAC policy.
    }
}
