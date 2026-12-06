<?php

use App\Enums\Area;
use App\Enums\Role;
use App\Models\Student;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as RoleModel;

uses(RefreshDatabase::class);

const HR = ['students.view', 'students.view-all', 'files.view', 'applications.view'];
const AUDITOR = ['students.view', 'students.view-all', 'payments.view', 'payments.view-all', 'invoices.view', 'reports.view', 'reports.financial'];
const CEO = ['students.view', 'students.view-all', 'leads.view', 'leads.view-all', 'payments.view', 'payments.view-all', 'reports.view'];

/** Creates the role the way a Super Admin does, and a user holding it. */
function customUser(string $name, array $permissions): User
{
    test()->actingAs(test()->userWithRole(Role::SuperAdmin))
        ->post(route('admin.roles.store'), ['name' => $name, 'permissions' => $permissions])
        ->assertSessionHasNoErrors();

    return User::factory()->create()->assignRole(RoleModel::findByName(strtolower($name), 'web'));
}

dataset('custom roles', ['HR' => ['HR', HR], 'Auditor' => ['Auditor', AUDITOR], 'CEO' => ['CEO', CEO]]);

it('sends a new role to the admin dashboard under its own name', function (string $name, array $permissions) {
    $user = customUser($name, $permissions);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->get(route('admin.dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->where('area.label', fn (string $label) => $label !== 'Super Admin'));
})->with('custom roles');

it('opens every menu it shows and nothing it was not given', function (string $name, array $permissions) {
    $user = customUser($name, $permissions);
    $hrefs = collect(app(Navigation::class)->for(Area::Admin, $user))
        ->flatMap(fn ($g) => $g['items'])
        ->flatMap(fn ($i) => [$i['href'], ...array_column($i['children'], 'href')])
        ->filter();

    foreach ($hrefs as $href) {
        $this->actingAs($user)->get($href)->assertOk();
    }

    foreach (['admin.users.index', 'admin.roles.index', 'admin.system.backups.index', 'admin.cms.settings', 'admin.expenses.index', 'admin.system.audit'] as $route) {
        $this->actingAs($user)->get(route($route))->assertForbidden();
    }

    foreach (['counselor.dashboard', 'accounts.dashboard', 'portal.dashboard'] as $route) {
        $this->actingAs($user)->get(route($route))->assertForbidden();
    }
})->with('custom roles');

it('shows only the widgets of permitted modules', function () {
    $hr = customUser('HR', HR);
    $this->actingAs($hr)->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('stats', fn ($stats) => collect($stats)->pluck('key')->all() === ['students', 'applications'])
        ->where('monthlyRevenue', null)
        ->where('recentActivity', null));

    // Payment access without "view all" never exposes everyone's totals.
    $limited = customUser('Limited', ['payments.view']);
    $this->actingAs($limited)->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('stats', [])->where('monthlyRevenue', null)->where('recentRegistrations', null));
});

it('lets view-all read every record but change none', function () {
    $student = Student::factory()->create();
    $auditor = customUser('Auditor', [...AUDITOR, 'leads.view', 'leads.view-all', 'files.view', 'documents.view', 'applications.view']);

    $this->actingAs($auditor)->get(route('admin.students.show', $student))->assertOk();

    expect($auditor->can('view', $student))->toBeTrue()
        ->and($auditor->can('update', $student))->toBeFalse()
        ->and($auditor->can('addNote', $student))->toBeFalse()
        ->and($auditor->can('assignCounselor', $student))->toBeFalse();

    $this->post(route('admin.students.notes.store', $student), ['body' => 'x'])->assertForbidden();
    $this->post(route('admin.students.store'), [])->assertForbidden();
});

it('does not widen change permissions that come without assignment rights', function () {
    $student = Student::factory()->create();
    $user = customUser('Editor', ['students.view', 'students.view-all', 'students.manage']);

    expect($user->can('view', $student))->toBeTrue()->and($user->can('update', $student))->toBeFalse();
});

it('applies permission changes on the next request', function () {
    $hr = customUser('HR', HR);
    $this->actingAs($hr)->get(route('admin.payments.index'))->assertForbidden();

    $role = RoleModel::findByName('hr', 'web');
    $this->actingAs($this->userWithRole(Role::SuperAdmin))->put(route('admin.roles.update', $role), [
        'name' => 'HR', 'permissions' => [...$role->permissions()->pluck('name')->all(), 'payments.view'],
    ])->assertSessionHasNoErrors();

    $this->actingAs($hr->fresh())->get(route('admin.payments.index'))->assertOk();
});

it('leaves a role made for another area on that area', function () {
    $user = customUser('Agent', ['area.counselor', 'leads.view']);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('counselor.dashboard'));
    expect($user->can('area.admin'))->toBeFalse();
});

it('hides related records the role has no permission for', function () {
    $student = Student::factory()->create();
    $user = customUser('Reader', ['students.view', 'students.view-all', 'payments.view']);

    // payments.view alone does not reach another counselor's student.
    $this->actingAs($user)->get(route('admin.students.show', $student))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('files', [])->where('checklist.items', [])->where('can.view_documents', false)->where('payments', null)->where('emails', null));
});

it('gives older custom roles with no area the admin dashboard', function () {
    $old = Spatie\Permission\Models\Role::create(['name' => 'crm-role', 'guard_name' => 'web']);
    $old->givePermissionTo('leads.view');
    $portal = Spatie\Permission\Models\Role::create(['name' => 'portal-only', 'guard_name' => 'web']);
    $portal->givePermissionTo('area.portal');

    (require database_path('migrations/2026_12_09_000000_give_arealess_custom_roles_the_admin_dashboard.php'))->up();

    expect($old->fresh()->hasPermissionTo('area.admin'))->toBeTrue()
        ->and($old->fresh()->hasPermissionTo('dashboard.view'))->toBeTrue()
        ->and($portal->fresh()->hasPermissionTo('area.admin'))->toBeFalse();
});
