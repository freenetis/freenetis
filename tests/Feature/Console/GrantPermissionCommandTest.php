<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** `freenetis:permission:grant` gives a role what the conversion does not derive, from the catalogue only. */
class GrantPermissionCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Role::create(['name' => 'admins']);
        $this->withoutMockingConsoleOutput();
    }

    public function test_it_grants_a_permission_of_the_catalogue_and_takes_it_away(): void
    {
        $this->assertSame(0, $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.delete_permanently']));
        $this->assertTrue($this->admins()->hasPermissionTo('vlans.vlan.delete_permanently'));

        $this->assertSame(0, $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.delete_permanently', '--revoke' => true]));
        $this->assertFalse($this->admins()->hasPermissionTo('vlans.vlan.delete_permanently'));
    }

    public function test_it_refuses_a_permission_outside_the_catalogue_and_creates_none(): void
    {
        $count = Permission::query()->count();

        $this->assertSame(1, $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.delete_permanentyl']));
        $this->assertStringContainsString('Takové oprávnění v katalogu není.', Artisan::output());

        $this->assertSame($count, Permission::query()->count());
        $this->assertSame([], $this->admins()->permissions->pluck('name')->all());
    }

    /** A database seeded before a right was added to the catalogue still gets it. */
    public function test_a_right_of_the_catalogue_missing_from_the_table_is_granted(): void
    {
        Permission::findByName('vlans.vlan.view_archived')->delete();

        $this->assertSame(0, $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.view_archived']));
        $this->assertTrue($this->admins()->hasPermissionTo('vlans.vlan.view_archived'));
    }

    public function test_a_name_known_only_to_the_table_is_refused(): void
    {
        Permission::create(['name' => 'legacy.something.view']);

        $this->assertSame(1, $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'legacy.something.view']));
    }

    public function test_it_warns_that_a_right_on_the_archive_needs_the_archive_seen(): void
    {
        $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.restore']);
        $this->assertStringContainsString('Bez vlans.vlan.view_archived', Artisan::output());

        $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.view_archived']);
        $this->artisan('freenetis:permission:grant', ['role' => 'admins', 'permission' => 'vlans.vlan.delete_permanently']);
        $this->assertStringNotContainsString('Bez ', Artisan::output());
    }

    public function test_it_refuses_a_role_that_is_not_there(): void
    {
        $this->assertSame(1, $this->artisan('freenetis:permission:grant', ['role' => 'nobody', 'permission' => 'vlans.vlan.restore']));
        $this->assertStringContainsString('Taková role neexistuje.', Artisan::output());

        $this->assertSame(1, Role::query()->count());
    }

    private function admins(): Role
    {
        return Role::findByName('admins')->refresh();
    }
}
