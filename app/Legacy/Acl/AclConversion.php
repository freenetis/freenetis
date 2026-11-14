<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\StepResult;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Oprávnění staré verze do spatie (F2b.4, 5.5).
 *
 * Stará verze má vlastní ACL: `aro_groups` je strom skupin, `acl` váže
 * skupinu (`aro_groups_map`) na předmět (`axo_map`) a akci (`aco_map`).
 * Nová má `spatie/laravel-permission` jako úložiště pod Policies — role
 * s oprávněními, bez stromu.
 *
 * **Strom se zplošťuje.** Pravidlo rodiče ve staré verzi platí pro potomky
 * (`models/groups_aro_map.php:59` dopočítá uživatelově skupině všechny
 * předky), zatímco role spatie o sobě nevědí. Role proto dostane svá
 * oprávnění a navíc všechna oprávnění svých předků. Cena je, že se změna
 * u rodičovské role po převodu nepropíše potomkům — proto ji protokol
 * vypisuje, a ne aby se na ni přišlo až v provozu.
 *
 * **Jméno role je `aro_groups.value`** (`admins`), protože je v celé staré
 * databázi unikátní; lidský popisek (`Systémoví administrátoři`) spatie
 * uložit kam nemá a správce ho roli po převodu přepíše.
 *
 * **Udělení se nezahazuje.** Oprávnění, které katalog nezná (jiná
 * instalace má v `axo` něco navíc), se založí a spočítá; u systému, kde
 * oprávnění rozhodují o přístupu k osobním údajům a k financím, je tichá
 * ztráta pravidla horší než převod, po kterém je co začistit.
 */
final readonly class AclConversion
{
    public const string STEP = '@acl';

    /** Bez těchhle tabulek není co převádět — instalace bez ACL není chyba. */
    public const array TABLES = ['aro_groups', 'acl', 'aro_groups_map', 'axo_map', 'aco', 'aco_map', 'groups_aro_map'];

    private const int BATCH = 1000;

    public function __construct(private LegacyRules $rules) {}

    public function run(): StepResult
    {
        $started = microtime(true);
        $this->refuseIfRolesExist();
        $this->refuseWithoutCatalogue();

        $groups = $this->rules->groups();
        $grants = $this->rules->grants();
        [$files, $fileRows] = $this->rules->fileGrants();
        $assignments = $this->rules->assignments();

        $wanted = $this->both(
            $this->rules->spread($grants, $groups, fromRoots: false),
            $this->rules->spread($files, $groups, fromRoots: true),
        );

        $roles = $this->roles($groups);
        [$permissions, $added] = $this->permissions($wanted);
        [$granted, $withoutGroup] = $this->grant($wanted, $roles, $permissions);
        [$assigned, $withoutUser] = $this->assign($roles, $assignments);

        $changes = $this->protocol([
            'acl.roles (aro_groups)' => count($roles),
            'acl.granted (before flattening)' => count($grants),
            'acl.granted (flattened)' => $granted,
            'acl.users (groups_aro_map)' => $assigned,
        ], [
            'acl.files (file_categories_permissions)' => $fileRows,
            'acl.permissions beyond the catalogue' => $added,
            'acl.granted to a group that is not there' => $withoutGroup,
            'acl.assignments without a user' => $withoutUser,
        ]);

        $read = count($grants) + $fileRows + count($assignments);

        return new StepResult(self::STEP, $read, count($roles) + $granted + $assigned, $changes, microtime(true) - $started);
    }

    /**
     * Co převod udělal. Nula se vypisuje jen tam, kde je sama o sobě
     * zpráva — „žádné udělení se neztratilo" protokol neplní.
     *
     * @param  array<string, int>  $always
     * @param  array<string, int>  $whenAny
     * @return array<string, int>
     */
    private function protocol(array $always, array $whenAny): array
    {
        return [...$always, ...array_filter($whenAny, static fn (int $count): bool => $count > 0)];
    }

    private function refuseIfRolesExist(): void
    {
        if (DB::table('roles')->exists()) {
            throw new ImportFailure('Cílová databáze už má role. Převod oprávnění nahrává jen do databáze, kde žádné nejsou — jinak by se k nim přimíchaly ty staré.');
        }
    }

    /**
     * Katalog oprávnění musí v cíli stát, než se převádí.
     *
     * Bez něj si převod založí každé udělené jméno sám a spočítá je jako
     * „mimo katalog" — tedy ohlásí nález o staré instalaci za to, že
     * v nové neproběhl seed. Zkušební běh na kopii produkce takhle
     * vykázal 868 oprávnění mimo katalog, který je přitom zná všechna.
     */
    private function refuseWithoutCatalogue(): void
    {
        if (! DB::table('permissions')->where('guard_name', Config::string('auth.defaults.guard', 'web'))->exists()) {
            throw new ImportFailure('Cílová databáze nemá katalog oprávnění. Zmigrovaný cíl se nejdřív naplní (`php artisan db:seed`), jinak převod nepozná, co je ze staré instalace navíc.');
        }
    }

    /**
     * @param  array<int, array{parent: int, value: string}>  $groups
     * @return array<int, int> skupina staré verze => role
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
     * @return array{array<string, int>, int} jméno => oprávnění, a kolik jich katalog neznal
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
     * Udělení skupině, která v `aro_groups` není, nemá komu patřit — stará
     * verze ho taky ignoruje (joinuje přes `aro_groups`), ale spočítat se
     * musí, aby bylo z protokolu vidět, že tam něco takového je.
     *
     * @param  array<int, array<string, true>>  $wanted
     * @param  array<int, int>  $roles
     * @param  array<string, int>  $permissions
     * @return array{int, int} zapsaných a zahozených bez skupiny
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
     * Uživatel dostane roli své skupiny; předky už nese role sama.
     *
     * @param  array<int, int>  $roles
     * @param  list<array{group: int, user: int}>  $assignments
     * @return array{int, int} přiřazených a zahozených, protože uživatel nebo skupina v cíli není
     */
    private function assign(array $roles, array $assignments): array
    {
        $type = (new User)->getMorphClass();
        $exists = [];

        foreach (User::withTrashed()->select('id')->cursor() as $user) {
            $exists[$user->id] = true;
        }

        $rows = [];
        $withoutUser = 0;

        foreach ($assignments as $assignment) {
            ['group' => $group, 'user' => $user] = $assignment;

            if (! isset($exists[$user]) || ! isset($roles[$group])) {
                $withoutUser++;

                continue;
            }

            $rows[$roles[$group].'/'.$user] = ['role_id' => $roles[$group], 'model_type' => $type, 'model_id' => $user];
        }

        foreach (array_chunk(array_values($rows), self::BATCH) as $chunk) {
            DB::table('model_has_roles')->insert($chunk);
        }

        return [count($rows), $withoutUser];
    }

}
