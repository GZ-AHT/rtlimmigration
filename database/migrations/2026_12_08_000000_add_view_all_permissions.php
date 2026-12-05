<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the read-only "view all records" permissions. Deploys run migrations
 * but no seeders. No role is given them: a Super Admin ticks them per role.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['leads.view-all', 'students.view-all', 'payments.view-all'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', ['leads.view-all', 'students.view-all', 'payments.view-all'])->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
