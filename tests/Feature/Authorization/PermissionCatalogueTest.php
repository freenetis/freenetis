<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The catalogue is generated from the legacy app (`docs/permissions/`) and
 * its shape decides access to personal data and finance, hence the guard.
 */
class PermissionCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_every_permission_in_the_catalogue(): void
    {
        $seeder = new PermissionSeeder;
        $seeder->run();

        $this->assertSame(
            count($seeder->catalogue()),
            Permission::query()->count(),
        );
    }

    public function test_seeding_twice_does_not_duplicate_anything(): void
    {
        (new PermissionSeeder)->run();
        $after = Permission::query()->count();

        (new PermissionSeeder)->run();

        $this->assertSame($after, Permission::query()->count());
    }

    public function test_a_value_used_in_two_sections_stays_two_permissions(): void
    {
        $catalogue = (new PermissionSeeder)->catalogue();

        // `Members_Controller` × `members` is the member agenda,
        // `Notifications_Controller` × `members` only notifications.
        $this->assertContains('members.edit', $catalogue);
        $this->assertContains('notifications.members.edit', $catalogue);
    }

    public function test_every_name_is_lowercase_and_dotted(): void
    {
        foreach ((new PermissionSeeder)->catalogue() as $name) {
            $this->assertMatchesRegularExpression('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $name);
        }
    }
}
