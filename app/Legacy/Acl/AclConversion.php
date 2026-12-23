<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\StepResult;
use App\Models\User;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Converts the legacy ACL into spatie roles and permissions.
 *
 * Legacy: `aro_groups` is a tree of groups; `acl` ties a group
 * (`aro_groups_map`) to a subject (`axo_map`) and an action (`aco_map`).
 *
 * The tree is flattened: a legacy parent's rule holds for its descendants
 * (`models/groups_aro_map.php` adds every ancestor to the user's group),
 * while spatie roles know nothing of each other. A role therefore gets its
 * own permissions plus those of all its ancestors; a later change to a
 * parent role no longer reaches the descendants, so the protocol lists it.
 *
 * The role name is `aro_groups.value` (`admins`), unique across the legacy
 * database; spatie has no place for the human label
 * (`Systémoví administrátoři`), the admin renames the role afterwards.
 *
 * A grant the catalogue does not know (another installation has extra
 * rows in `axo`) is created and counted, not dropped: where permissions
 * guard personal data and finance, silently losing a rule is worse than
 * a conversion that needs tidying.
 *
 * The roles are given in the first tenant, where the data go.
 */
final readonly class AclConversion
{
    public const string STEP = '@acl';

    /** An installation without these tables has no ACL to convert; that is not an error. */
    public const array TABLES = ['aro_groups', 'acl', 'aro_groups_map', 'axo_map', 'aco', 'aco_map', 'groups_aro_map'];

    private const int BATCH = 1000;

    /** @var array<string, int> setting => the group the legacy code gives by its number (`Aro_group_Model`) */
    private const array GIVEN_GROUPS = ['member_role_id' => 22, 'applicant_role_id' => 23];

    public function __construct(
        private LegacyRules $rules,
        private Tenancy $tenancy,
        private InstallationAdmins $installationAdmins,
        private Settings $settings,
    ) {}

    public function run(): StepResult
    {
        $started = microtime(true);
        $this->refuseIfRolesExist();
        $this->refuseWithoutCatalogue();

        $groups = $this->rules->groups();
        $grants = $this->rules->grants();
        [$files, $fileRows] = $this->rules->fileGrants();
        $assignments = $this->rules->assignments();

        [$wanted, $archive] = ArchiveRights::added($this->both(
            $this->rules->spread($grants, $groups, fromRoots: false),
            $this->rules->spread($files, $groups, fromRoots: true),
        ));

        $roles = $this->roles($groups);
        [$permissions, $added] = $this->permissions($wanted);
        [$granted, $withoutGroup] = $this->grant($wanted, $roles, $permissions);
        [$assigned, $withoutUser, $users] = $this->assign($roles, $assignments);
        $this->keepGivenRoles($roles);
        $installation = $this->installationAdmins->grant($wanted, $roles, $users, $permissions);

        $changes = $this->protocol([
            'acl.roles (aro_groups)' => count($roles),
            'acl.granted (before flattening)' => count($grants),
            'acl.granted (flattened)' => $granted,
            'acl.users (groups_aro_map)' => $assigned,
        ], [
            'acl.installation administrators ('.InstallationAdmins::EDITS_GROUPS.')' => $installation,
            'acl.files (file_categories_permissions)' => $fileRows,
            'acl.permissions beyond the catalogue' => $added,
            'acl.archive rights (derived from delete)' => $archive,
            'acl.granted to a group that is not there' => $withoutGroup,
            'acl.assignments without a user' => $withoutUser,
        ]);

        return new StepResult(self::STEP, count($grants) + $fileRows + count($assignments), count($roles) + $granted + $assigned, $changes, microtime(true) - $started);
    }

    /**
     * A zero is listed only where it is news in itself.
     *
     * @param  array<string, int>  $always
     * @param  array<string, int>  $whenAny
     * @return array<string, int>
     */
    private function protocol(array $always, array $whenAny): array
    {
        return [...$always, ...array_filter($whenAny, static fn (int $count): bool => $count > 0)];
    }

    /** @param  array<int, int>  $roles  group => role */
    private function keepGivenRoles(array $roles): void
    {
        foreach (self::GIVEN_GROUPS as $setting => $group) {
            if (isset($roles[$group])) {
                $this->settings->set($setting, $roles[$group]);
            }
        }
    }

    private function refuseIfRolesExist(): void
    {
        if (DB::table('roles')->exists()) {
            throw new ImportFailure('Cílová databáze už má role. Převod oprávnění nahrává jen do databáze, kde žádné nejsou — jinak by se k nim přimíchaly ty staré.');
        }
    }

    /**
     * Without the seeded catalogue every granted name would be created here
     * and counted as "outside the catalogue": a trial run on a production
     * copy reported 868 such permissions, all of them known to the catalogue.
     */
    private function refuseWithoutCatalogue(): void
    {
        if (! DB::table('permissions')->where('guard_name', Config::string('auth.defaults.guard', 'web'))->exists()) {
            throw new ImportFailure('Cílová databáze nemá katalog oprávnění. Zmigrovaný cíl se nejdřív naplní (`php artisan db:seed`), jinak převod nepozná, co je ze staré instalace navíc.');
        }
    }

    /**
     * @param  array<int, array{parent: int, value: string}>  $groups
     * @return array<int, int> legacy group => role
     */
    private function roles(array $groups): array
    {
        $guard = Config::string('auth.defaults.guard', 'web');
        $now = now();

        $roles = [];

        foreach ($groups as $group => $attributes) {
            $roles[$group] = DB::table('roles')->insertGetId([
                'name' => $attributes['value'],
                'guard_name' => $guard,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $roles;
    }

    /**
     * @param  array<int, array<string, true>>  $wanted
     * @return array{array<string, int>, int} name => permission, and how many the catalogue did not know
     */
    private function permissions(array $wanted): array
    {
        $guard = Config::string('auth.defaults.guard', 'web');
        $names = [];

        foreach ($wanted as $granted) {
            foreach (array_keys($granted) as $name) {
                $names[$name] = true;
            }
        }

        /** @var array<string, int> $known */
        $known = DB::table('permissions')->where('guard_name', $guard)->pluck('id', 'name')->all();
        $missing = array_values(array_diff(array_keys($names), array_keys($known)));
        $now = now();

        foreach (array_chunk($missing, self::BATCH) as $chunk) {
            DB::table('permissions')->insert(array_map(static fn (string $name): array => [
                'name' => $name,
                'guard_name' => $guard,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        /** @var array<string, int> $permissions */
        $permissions = DB::table('permissions')->where('guard_name', $guard)->pluck('id', 'name')->all();

        return [$permissions, count($missing)];
    }

    /**
     * A grant to a group missing from `aro_groups` belongs to nobody; legacy
     * ignores it too (it joins through `aro_groups`), but it is counted so
     * the protocol shows it exists.
     *
     * @param  array<int, array<string, true>>  $wanted
     * @param  array<int, int>  $roles
     * @param  array<string, int>  $permissions
     * @return array{int, int} written, and dropped for lack of a group
     */
    private function grant(array $wanted, array $roles, array $permissions): array
    {
        $rows = [];
        $withoutGroup = 0;

        foreach ($wanted as $group => $granted) {
            foreach (array_keys($granted) as $name) {
                if (isset($roles[$group])) {
                    $rows[] = ['role_id' => $roles[$group], 'permission_id' => $permissions[$name]];

                    continue;
                }

                $withoutGroup++;
            }
        }

        foreach (array_chunk($rows, self::BATCH) as $chunk) {
            DB::table('role_has_permissions')->insert($chunk);
        }

        return [count($rows), $withoutGroup];
    }

    /**
     * @param  array<int, array<string, true>>  $acl
     * @param  array<int, array<string, true>>  $files
     * @return array<int, array<string, true>>
     */
    private function both(array $acl, array $files): array
    {
        foreach ($files as $group => $granted) {
            $acl[$group] = ($acl[$group] ?? []) + $granted;
        }

        return $acl;
    }

    /**
     * The user gets the role of their group; the role already carries the ancestors.
     *
     * @param  array<int, int>  $roles
     * @param  list<array{group: int, user: int}>  $assignments
     * @return array{int, int, array<int, list<int>>} assigned, dropped because the user or the group is not in the
     *                                             target, and the users of each role
     */
    private function assign(array $roles, array $assignments): array
    {
        $type = (new User)->getMorphClass();
        $tenant = $this->tenancy->writing() ?? throw new ImportFailure('Převod oprávnění neví, do kterého tenanta role přidělit.');
        $exists = [];

        foreach (User::withTrashed()->select('id')->cursor() as $user) {
            $exists[$user->id] = true;
        }

        $rows = [];
        $users = [];
        $withoutUser = 0;

        foreach ($assignments as $assignment) {
            ['group' => $group, 'user' => $user] = $assignment;

            if (! isset($exists[$user]) || ! isset($roles[$group])) {
                $withoutUser++;

                continue;
            }

            $rows[$roles[$group].'/'.$user] = ['tenant_id' => $tenant, 'role_id' => $roles[$group], 'model_type' => $type, 'model_id' => $user];
            $users[$roles[$group]][$user] = $user;
        }

        foreach (array_chunk(array_values($rows), self::BATCH) as $chunk) {
            DB::table('model_has_roles')->insert($chunk);
        }

        return [count($rows), $withoutUser, array_map(array_values(...), $users)];
    }

}
