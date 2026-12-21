<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** A permission holds in the tenant it was given in; the rights of the installation in none. */
class TenantPermissionsTest extends TestCase
{
    use RefreshDatabase, UserWithPermissions;

    private Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->other = Tenant::factory()->createOne();
        app(Settings::class)->set(Module::Networks->setting(), true);
    }

    public function test_a_permission_holds_only_in_the_tenant_it_was_given_in(): void
    {
        $user = $this->userWith('vlans.vlan.view');

        $this->assertFalse($this->tenancy()->within($this->other, static fn (): bool => $user->can('vlans.vlan.view')));
        $this->assertTrue($user->can('vlans.vlan.view'));
    }

    /** Outside a record, several tenants answer together: what one of them did not give does not hold for its rows. */
    public function test_in_several_tenants_it_holds_where_every_one_of_them_gave_it(): void
    {
        $user = $this->userWith('vlans.vlan.view');
        $both = fn (): bool => $this->tenancy()->among([$this->tenant->id, $this->other->id], static fn (): bool => $user->can('vlans.vlan.view'));

        $this->assertFalse($both());
        $this->tenancy()->within($this->other, fn (): User => $this->grant($user, 'vlans.vlan.view'));
        $this->assertTrue($both());
        $this->assertTrue($this->tenancy()->among([$this->tenant->id, $this->other->id], fn (): bool => $this->tenancy()->inAny(static fn (): bool => $user->can('vlans.vlan.view'))));
    }

    public function test_a_record_is_decided_about_in_its_own_tenant(): void
    {
        $user = $this->userWith('vlans.vlan.view');
        $mine = Vlan::factory()->createOne();
        $theirs = $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne());

        $this->tenancy()->among([$this->tenant->id, $this->other->id], function () use ($user, $mine, $theirs): void {
            $this->assertTrue($user->can('view', $mine));
            $this->assertFalse($user->can('view', $theirs));
        });
    }

    public function test_the_rights_of_the_installation_hold_in_no_tenant(): void
    {
        $admin = $this->installationAdminWith('tenants.tenant.view');
        $permissions = app(TenantPermissions::class);

        $this->assertTrue($permissions->inInstallation($admin, 'tenants.tenant.view'));
        $this->assertFalse($admin->can('tenants.tenant.view'));
        $this->assertSame([], $permissions->tenants($admin));
    }

    public function test_a_right_in_a_tenant_is_no_right_of_the_installation(): void
    {
        $user = $this->userWith('vlans.vlan.view');

        $this->assertFalse(app(TenantPermissions::class)->inInstallation($user, 'vlans.vlan.view'));
        $this->assertSame([$this->tenant->id], app(TenantPermissions::class)->tenants($user));
    }

    public function test_the_permissions_are_read_once(): void
    {
        $user = $this->userWith('vlans.vlan.view', 'vlans.vlan.edit');
        $vlans = Vlan::factory()->count(3)->create();

        DB::enableQueryLog();
        foreach ($vlans as $vlan) {
            $user->can('view', $vlan);
            $user->can('update', $vlan);
        }

        $reads = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], 'model_has_roles'));
        $this->assertCount(1, $reads);
    }

    public function test_a_permission_given_later_is_seen(): void
    {
        $user = $this->userWith('vlans.vlan.view');
        $this->assertFalse($user->can('vlans.vlan.edit'));

        $this->grant($user, 'vlans.vlan.edit');

        $this->assertTrue(User::query()->findOrFail($user->id)->can('vlans.vlan.edit'));
    }

    public function test_a_role_made_in_a_tenant_is_defined_for_every_tenant(): void
    {
        $role = Role::findOrCreate('Technik');

        $this->assertNull($role->fresh()?->getAttribute('tenant_id'));
    }

    private function tenancy(): Tenancy
    {
        return app(Tenancy::class);
    }

    /** A stored record read without its tenant is decided about where the request writes; in "Vše" nowhere. */
    public function test_a_record_read_without_its_tenant_is_not_decided_about_in_any_tenant(): void
    {
        $user = $this->userWith('vlans.vlan.view');
        $this->tenancy()->within($this->other, fn (): User => $this->grant($user, 'vlans.vlan.view'));
        $vlan = Vlan::factory()->createOne();
        $bare = $this->tenancy()->within($this->tenant, static fn (): ?Vlan => Vlan::query()->select('id', 'name')->find($vlan->id));
        $this->assertInstanceOf(Vlan::class, $bare);

        $this->assertSame(['written into' => true, 'every tenant' => false], [
            'written into' => $user->can('view', $bare),
            'every tenant' => $this->tenancy()->among([$this->tenant->id, $this->other->id], static fn (): bool => $user->can('view', $bare)),
        ]);
    }
}
