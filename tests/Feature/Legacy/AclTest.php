<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Acl\AclConversion;
use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\Step;
use App\Legacy\Preflight\Report;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\LegacyTestDatabase;
use Tests\TestCase;

/**
 * Převod oprávnění staré verze do spatie (F2b.4, 5.5).
 *
 * Stará verze dědí pravidla po stromu skupin, spatie strom nezná — převod
 * proto zplošťuje. Co se tím ztratí (změna u rodiče se potomkům
 * nepropíše) je vědomá cena; co se ztratit nesmí, je samotné udělení.
 */
class AclTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase;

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
     * Pravidlo rodiče platí pro potomky (`models/groups_aro_map.php:59`),
     * a protože role spatie o sobě navzájem nevědí, musí to po převodu
     * stát v každé z nich.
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

        // Opačným směrem se nic nedědí: co má potomek, rodič nemá.
        $this->assertNotContains('devices.view.own', $this->permissionsOf('engineers'));
    }

    /**
     * Udělení kořenové skupině platí jen pro její vlastní členy.
     *
     * Stará verze počítá předky tak, že předka přidá, jen když sám má
     * nenulového rodiče (`models/groups_aro_map.php:74`) — kořen se do
     * dědičnosti nikdy nezapočítá. Bez té výjimky by převod rozdal
     * oprávnění kořene celému stromu, tedy všem.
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
     * Práva ke kategoriím souborů se ptají jinak než ACL — vnořenou
     * množinou `lft`/`rgt` bez výjimky pro kořen
     * (`models/file_category.php:190`) — a jdou proto dolů i z něj.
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
     * Udělení skupině, která v `aro_groups` není, stará verze taky
     * ignoruje — ale musí se spočítat, ne zmizet.
     */
    public function test_a_grant_to_a_group_that_is_not_there_is_counted(): void
    {
        $this->legacyAcl();
        $this->legacyRows('aro_groups_map', [['acl_id' => 10, 'group_id' => 404]]);

        $result = app(AclConversion::class)->run();

        $this->assertSame(1, $result->changes['acl.granted to a group that is not there'] ?? null);
    }

    /**
     * Právo ke kategorii souborů je dnes jediné, co o přístupu k souborům
     * rozhoduje (N5) — a úprava v něm znamená i mazání
     * (`controllers/files.php:880`).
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
     * Jiná instalace má v `axo` něco, co katalog nezná. Zahodit takové
     * udělení potichu je u práv k osobním údajům a k financím horší než
     * převod, po kterém je co začistit.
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

    /** Uživatele, kterého rozhodnutí z převodu vyřadilo, nemá co dostat roli. */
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
     * Katalog oprávnění je předpoklad převodu, ne něco, co si doplní sám.
     *
     * Nad nenaplněným cílem si převod založí každé udělené jméno a spočítá
     * ho jako „mimo katalog" — tedy ohlásí nález o staré instalaci za to,
     * že v nové neproběhl seed. Na kopii produkce to vypadalo na 868
     * oprávnění mimo katalog, který je přitom zná všechna.
     */
    public function test_a_target_without_the_permission_catalogue_is_refused(): void
    {
        $this->legacyAcl();
        DB::table('permissions')->delete();

        $this->expectException(ImportFailure::class);
        $this->expectExceptionMessage('katalog oprávnění');

        app(AclConversion::class)->run();
    }

    /** Instalace bez ACL tabulek není chyba — nemá jen co převádět. */
    public function test_an_installation_without_the_old_permissions_has_nothing_to_convert(): void
    {
        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertNotContains(AclConversion::STEP, $steps);
    }

    /**
     * Strom: `all` → `engineers` → `admins`. Každá skupina dostane jedno
     * pravidlo, aby bylo poznat, co se kam zdědilo.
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
