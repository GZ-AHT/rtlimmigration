<?php

use App\Enums\Role as BuiltInRole;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Custom roles made before the admin dashboard was the default have no area
 * permission, so their users landed in the student portal and never saw the
 * menus for the permissions they were given. Give those roles the admin
 * dashboard. Roles that already have an area are left exactly as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        $builtIn = array_map(fn (BuiltInRole $r) => $r->value, BuiltInRole::cases());
        $areas = ['area.admin', 'area.counselor', 'area.accounts', 'area.portal'];

        foreach (['area.admin', 'dashboard.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::query()->whereNotIn('name', $builtIn)->get()->each(function (Role $role) use ($areas) {
            if (! $role->hasAnyPermission($areas)) {
                $role->givePermissionTo(['area.admin', 'dashboard.view']);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Not reversible: the roles that were changed are not recorded.
    }
};
