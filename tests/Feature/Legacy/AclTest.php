<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Acl\AclConversion;
use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\Step;
use App\Legacy\Preflight\Report;
use App\Models\User;
use App\Support\Settings\Settings;
use App\Support\Tenancy\TenantPermissions;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Conversion of legacy permissions into spatie.
 *
 * The legacy app inherits rules down a tree of groups, which spatie does
 * not know, so the conversion flattens it. Losing propagation from a parent
 * is the accepted price; the grant itself must not be lost.
 */
class AclTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->scratchResolutions();
        $this->seed(PermissionSeeder::class);
    }

    public function test_a_group_becomes_a_role_and_keeps_what_it_was_granted(): void
    {
        $this->legacyAcl();

        app(AclConversion::class)->run();

        $this->assertSame(['all', 'engineers', 'admins'], DB::table('roles')->orderBy('id')->pluck('name')->all());
        $this->assertSame(['members.view'], $this->permissionsOf('all'));
    }

    /**
     * A parent's rule holds for its descendants (`models/groups_aro_map.php`);
     * spatie roles know nothing of each other, so it must stand in each.
     */
    public function test_a_role_carries_what_its_ancestors_were_granted(): void
    {
        $this->legacyAcl();

        app(AclConversion::class)->run();

        $this->assertSame([
            'devices.view',
            'devices.view.own',
            'files.delete',
            'files.edit',
            'files.view',
            'local_extension.view',
        ], $this->permissionsOf('admins'));

        // Nothing is inherited the other way: the parent lacks what the child has.
        $this->assertNotContains('devices.view.own', $this->permissionsOf('engineers'));
    }

    /** Who could delete a VLAN may archive it now, so they see the archive and restore from it; deleting for good is granted by hand. */
    public function test_the_right_to_delete_brings_the_archive_with_it(): void
    {
        $this->legacyAcl();
        $this->legacyRows('acl', [['id' => 13, 'note' => null]]);
        $this->legacyRows('aro_groups_map', [['acl_id' => 13, 'group_id' => 2]]);
        $this->legacyRows('axo_map', [['acl_id' => 13, 'section_value' => 'Vlans_Controller', 'value' => 'vlan']]);
        $this->legacyRows('aco', [['id' => 3, 'value' => 'delete_all', 'name' => 'Smazat vše']]);
        $this->legacyRows('aco_map', [['acl_id' => 13, 'value' => 'delete_all']]);

        $result = app(AclConversion::class)->run();

        foreach (['engineers', 'admins'] as $role) {
            $vlans = array_values(array_filter($this->permissionsOf($role), static fn (string $name): bool => str_starts_with($name, 'vlans.')));
            $this->assertSame(['vlans.vlan.delete', 'vlans.vlan.restore', 'vlans.vlan.view_archived'], $vlans, $role);
        }
        $this->assertSame([], array_values(array_filter($this->permissionsOf('all'), static fn (string $name): bool => str_starts_with($name, 'vlans.'))));
        $this->assertSame(4, $result->changes['acl.archive rights (derived from delete)'] ?? null);
    }

    /**
     * A grant to the root group holds only for its own members.
     *
     * The legacy app adds an ancestor only when it has a non-null parent
     * itself (`models/groups_aro_map.php`), so the root never takes part in
     * inheritance. Without that exception the conversion would hand the
     * root's permissions to everybody.
     */
    public function test_a_grant_to_the_root_group_stays_with_its_own_members(): void
    {
        $this->legacyAcl();

        app(AclConversion::class)->run();

        $this->assertSame(['members.view'], $this->permissionsOf('all'));
        $this->assertNotContains('members.view', $this->permissionsOf('engineers'));
        $this->assertNotContains('members.view', $this->permissionsOf('admins'));
    }

    /**
     * Rights to file categories are asked differently from the ACL: by the
     * nested set `lft`/`rgt` with no exception for the root
     * (`models/file_category.php`), so they go down from it too.
     */
    public function test_a_right_to_a_file_category_reaches_the_tree_from_the_root_too(): void
    {
        $this->legacyAcl();
        $this->legacyRows('file_categories_permissions', [
            ['id' => 2, 'file_category_id' => 6, 'aro_group_id' => 1, 'edit' => 0],
        ]);

        app(AclConversion::class)->run();

        $this->assertContains('files.view', $this->permissionsOf('all'));
        $this->assertContains('files.view', $this->permissionsOf('engineers'));
        $this->assertContains('files.view', $this->permissionsOf('admins'));
    }

    /**
     * A grant to a group missing from `aro_groups` is ignored by the legacy
     * app too, but it must be counted, not vanish.
     */
    public function test_a_grant_to_a_group_that_is_not_there_is_counted(): void
    {
        $this->legacyAcl();
        $this->legacyRows('aro_groups_map', [['acl_id' => 10, 'group_id' => 404]]);

        $result = app(AclConversion::class)->run();

        $this->assertSame(1, $result->changes['acl.granted to a group that is not there'] ?? null);
    }

    /**
     * The right to a file category is all that decides file access today, and
     * its edit means delete too (`controllers/files.php`).
     */
    public function test_a_right_to_a_file_category_becomes_the_global_file_permissions(): void
    {
        $this->legacyAcl();
        $this->legacyRows('file_categories_permissions', [
            ['id' => 2, 'file_category_id' => 6, 'aro_group_id' => 2, 'edit' => 0],
        ]);

        app(AclConversion::class)->run();

        $this->assertSame(['devices.view', 'files.view', 'local_extension.view'], $this->permissionsOf('engineers'));
    }

    /**
     * Another installation has something in `axo` the catalogue does not
     * know. Dropping such a grant silently is worse, for personal data and
     * finance, than a conversion with something to clean up.
     */
    public function test_a_permission_the_catalogue_does_not_know_is_created_and_counted(): void
    {
        $this->legacyAcl();

        $result = app(AclConversion::class)->run();

        $this->assertContains('local_extension.view', $this->permissionsOf('engineers'));
        $this->assertSame(1, $result->changes['acl.permissions beyond the catalogue'] ?? null);
    }

    public function test_a_user_gets_the_role_of_the_group_they_are_in(): void
    {
        $this->legacyAcl();
        $user = User::factory()->createOne();
        $this->legacyRows('groups_aro_map', [['group_id' => 3, 'aro_id' => $user->id]]);

        $result = app(AclConversion::class)->run();

        $this->assertTrue($user->fresh()?->hasRole('admins'));
        $this->assertSame(1, $result->changes['acl.users (groups_aro_map)'] ?? null);
    }

    /** The legacy code gives new members the group 22 and applicants the group 23, whatever they are called. */
    public function test_the_groups_given_to_new_people_become_a_setting(): void
    {
        $this->legacyAcl();
        $this->legacyRows('aro_groups', [
            ['id' => 22, 'parent_id' => 1, 'name' => 'Řádní členové', 'value' => 'regular_members'],
            ['id' => 23, 'parent_id' => 1, 'name' => 'Registrovaní zájemci', 'value' => 'registered_applicants'],
        ]);

        app(AclConversion::class)->run();

        $this->assertSame(
            [Role::findByName('regular_members')->getKey(), Role::findByName('registered_applicants')->getKey()],
            [app(Settings::class)->int('member_role_id'), app(Settings::class)->int('applicant_role_id')],
        );
    }

    public function test_the_roles_are_given_in_the_tenant_the_data_go_to(): void
    {
        $this->legacyAcl();
        $user = User::factory()->createOne();
        $this->legacyRows('groups_aro_map', [['group_id' => 3, 'aro_id' => $user->id]]);

        app(AclConversion::class)->run();

        $this->assertSame([$this->tenant->id], DB::table('model_has_roles')->pluck('tenant_id')->all());
        $this->assertSame([null, null, null], DB::table('roles')->pluck('tenant_id')->all());
    }

    /** A role is defined for every tenant at once, so whoever edited the groups keeps editing the roles as the installation. */
    public function test_whoever_may_edit_the_groups_gets_the_rights_of_the_installation(): void
    {
        $this->legacyAcl();
        $this->legacyRows('acl', [['id' => 13, 'note' => null]]);
        $this->legacyRows('aro_groups_map', [['acl_id' => 13, 'group_id' => 2]]);
        $this->legacyRows('axo_map', [['acl_id' => 13, 'section_value' => 'Aro_groups_Controller', 'value' => 'aro_group']]);
        $this->legacyRows('aco', [['id' => 3, 'value' => 'edit_all', 'name' => 'Upravit vše']]);
        $this->legacyRows('aco_map', [['acl_id' => 13, 'value' => 'edit_all']]);
        $admin = User::factory()->createOne();
        $member = User::factory()->createOne();
        $this->legacyRows('groups_aro_map', [['group_id' => 3, 'aro_id' => $admin->id], ['group_id' => 1, 'aro_id' => $member->id]]);

        $result = app(AclConversion::class)->run();

        $permissions = app(TenantPermissions::class);
        $this->assertTrue($permissions->inInstallation($admin, 'roles.role.edit'));
        $this->assertTrue($permissions->inInstallation($admin, 'tenants.tenant.new'));
        $this->assertFalse($permissions->inInstallation($member, 'roles.role.edit'));
        $this->assertSame([$this->tenant->id], $permissions->tenants($admin));
        $this->assertSame(1, $result->changes['acl.installation administrators (aro_groups.aro_group.edit)'] ?? null);
    }

    /** A user the conversion's decisions dropped has nothing to get a role on. */
    public function test_an_assignment_to_a_user_who_is_not_here_is_dropped_and_counted(): void
    {
        $this->legacyAcl();
        $this->legacyRows('groups_aro_map', [['group_id' => 3, 'aro_id' => 999_999]]);

        $result = app(AclConversion::class)->run();

        $this->assertSame(0, DB::table('model_has_roles')->count());
        $this->assertSame(1, $result->changes['acl.assignments without a user'] ?? null);
    }

    public function test_it_refuses_a_target_that_already_has_roles(): void
    {
        $this->legacyAcl();
        app(AclConversion::class)->run();

        $this->expectException(ImportFailure::class);

        app(AclConversion::class)->run();
    }

    public function test_the_import_converts_the_permissions_once_the_users_are_in(): void
    {
        $this->legacyAcl();

        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertContains(AclConversion::STEP, $steps);
        $this->assertSame([AclConversion::STEP], array_slice($steps, -1));
    }

    /**
     * The permission catalogue is a precondition of the conversion.
     *
     * Over an unseeded target the conversion would create every granted name
     * and count it as outside the catalogue, blaming the legacy installation
     * for a missing seed: 868 such permissions on the production copy, all
     * of them known to the catalogue.
     */
    public function test_a_target_without_the_permission_catalogue_is_refused(): void
    {
        $this->legacyAcl();
        DB::table('permissions')->delete();

        $this->expectException(ImportFailure::class);
        $this->expectExceptionMessage('katalog oprávnění');

        app(AclConversion::class)->run();
    }

    /** An installation without ACL tables is no error; it has nothing to convert. */
    public function test_an_installation_without_the_old_permissions_has_nothing_to_convert(): void
    {
        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertNotContains(AclConversion::STEP, $steps);
    }

    /**
     * The tree: `all` → `engineers` → `admins`. Each group gets one rule to
     * show what was inherited where.
     */
    private function legacyAcl(): void
    {
        $this->legacyTable('CREATE TABLE aro_groups (id int NOT NULL PRIMARY KEY, parent_id int NOT NULL DEFAULT 0, lft int NOT NULL DEFAULT 0, rgt int NOT NULL DEFAULT 0, name varchar(255) NOT NULL, value varchar(255) NOT NULL)');
        $this->legacyTable('CREATE TABLE acl (id int NOT NULL PRIMARY KEY, note text)');
        $this->legacyTable('CREATE TABLE aro_groups_map (acl_id int NOT NULL, group_id int NOT NULL)');
        $this->legacyTable('CREATE TABLE axo_map (acl_id int NOT NULL, section_value varchar(230) NOT NULL, value varchar(230) NOT NULL)');
        $this->legacyTable('CREATE TABLE aco (id int NOT NULL PRIMARY KEY, value varchar(240) NOT NULL, name varchar(255) NOT NULL)');
        $this->legacyTable('CREATE TABLE aco_map (acl_id int NOT NULL, value varchar(230) NOT NULL)');
        $this->legacyTable('CREATE TABLE groups_aro_map (group_id int NOT NULL, aro_id int NOT NULL)');
        $this->legacyTable('CREATE TABLE file_categories_permissions (id int NOT NULL PRIMARY KEY, file_category_id int NOT NULL, aro_group_id int NOT NULL, edit tinyint(1) NOT NULL)');

        $this->legacyRows('aro_groups', [
            ['id' => 1, 'parent_id' => 0, 'name' => 'Všichni', 'value' => 'all'],
            ['id' => 2, 'parent_id' => 1, 'name' => 'Technici', 'value' => 'engineers'],
            ['id' => 3, 'parent_id' => 2, 'name' => 'Správci', 'value' => 'admins'],
        ]);
        $this->legacyRows('acl', [['id' => 10, 'note' => null], ['id' => 11, 'note' => null], ['id' => 12, 'note' => null]]);
        $this->legacyRows('aro_groups_map', [
            ['acl_id' => 10, 'group_id' => 1],
            ['acl_id' => 11, 'group_id' => 2],
            ['acl_id' => 12, 'group_id' => 3],
        ]);
        $this->legacyRows('axo_map', [
            ['acl_id' => 10, 'section_value' => 'Members_Controller', 'value' => 'members'],
            ['acl_id' => 11, 'section_value' => 'Devices_Controller', 'value' => 'devices'],
            ['acl_id' => 11, 'section_value' => 'Local_extension_Controller', 'value' => 'local_extension'],
            ['acl_id' => 12, 'section_value' => 'Devices_Controller', 'value' => 'devices'],
        ]);
        $this->legacyRows('aco', [
            ['id' => 1, 'value' => 'view_all', 'name' => 'Zobrazit vše'],
            ['id' => 2, 'value' => 'view_own', 'name' => 'Zobrazit vlastní'],
        ]);
        $this->legacyRows('aco_map', [
            ['acl_id' => 10, 'value' => 'view_all'],
            ['acl_id' => 11, 'value' => 'view_all'],
            ['acl_id' => 12, 'value' => 'view_own'],
        ]);
        $this->legacyRows('file_categories_permissions', [
            ['id' => 1, 'file_category_id' => 5, 'aro_group_id' => 3, 'edit' => 1],
        ]);
    }

    /** @return list<string> */
    private function permissionsOf(string $role): array
    {
        $names = DB::table('roles')
            ->join('role_has_permissions as granted', 'granted.role_id', '=', 'roles.id')
            ->join('permissions as permission', 'permission.id', '=', 'granted.permission_id')
            ->where('roles.name', $role)
            ->orderBy('permission.name')
            ->pluck('permission.name')
            ->all();

        return array_values(array_map(
            static fn (mixed $name): string => is_string($name) ? $name : throw new RuntimeException('Oprávnění bez jména.'),
            $names,
        ));
    }
}
