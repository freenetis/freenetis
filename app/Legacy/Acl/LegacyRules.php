<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Schema\LegacySchema;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Co stará verze komu povoluje (5.5).
 *
 * `aro_groups` je strom skupin, `acl` váže skupinu (`aro_groups_map`) na
 * předmět (`axo_map`) a akci (`aco_map`); práva ke kategoriím souborů visí
 * stranou v `file_categories_permissions` (N5). Čte se jen odtud — co se
 * s tím stane dál, řeší `AclConversion`.
 */
final readonly class LegacyRules
{
    private const string FILE_PERMISSIONS = 'file_categories_permissions';

    /** @return array<int, array{parent: int, value: string}> */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->legacy()->table('aro_groups')->select(['id', 'parent_id', 'value'])->orderBy('id')->get() as $row) {
            $groups[$this->number($row->id)] = ['parent' => $this->number($row->parent_id), 'value' => $this->text($row->value)];
        }

        return $groups;
    }

    /**
     * Skupina a všechno pod ní.
     *
     * @param  array<int, array{parent: int, value: string}>  $groups
     * @return array<int, list<int>>
     */
    private function subtrees(array $groups): array
    {
        $subtrees = [];

        foreach (array_keys($groups) as $group) {
            $subtrees[$group] = [$group];
        }

        foreach (array_keys($groups) as $group) {
            $seen = [$group => true];
            $parent = $groups[$group]['parent'];

            while ($parent !== 0 && isset($groups[$parent]) && ! isset($seen[$parent])) {
                $seen[$parent] = true;
                $subtrees[$parent][] = $group;
                $parent = $groups[$parent]['parent'];
            }
        }

        return $subtrees;
    }

    /** @return list<array{group: int, name: string}> */
    public function grants(): array
    {
        $rows = $this->legacy()->table('acl')
            ->join('aro_groups_map as g', 'g.acl_id', '=', 'acl.id')
            ->join('axo_map as x', 'x.acl_id', '=', 'acl.id')
            ->join('aco_map as c', 'c.acl_id', '=', 'acl.id')
            ->join('aco', 'aco.value', '=', 'c.value')
            ->select(['g.group_id', 'x.section_value', 'x.value', 'c.value as aco'])
            ->orderBy('acl.id')
            ->get();

        $grants = [];

        foreach ($rows as $row) {
            [$action, $own] = PermissionName::action($this->text($row->aco));
            $grants[] = [
                'group' => $this->number($row->group_id),
                'name' => PermissionName::of($this->text($row->section_value), $this->text($row->value), $action, $own),
            ];
        }

        return $grants;
    }

    /**
     * Práva ke kategoriím souborů (N5). Stará verze zná u souboru jen
     * prohlížení a úpravu a mazání hlídá úpravou (`controllers/files.php:880`),
     * takže právo úpravy přechází na všechna tři globální oprávnění.
     *
     * @return array{list<array{group: int, name: string}>, int} udělení a kolik řádků je udělilo
     */
    public function fileGrants(): array
    {
        if (! $this->legacy()->getSchemaBuilder()->hasTable(self::FILE_PERMISSIONS)) {
            return [[], 0];
        }

        $grants = [];
        $rows = 0;

        foreach ($this->legacy()->table(self::FILE_PERMISSIONS)->select(['aro_group_id', 'edit'])->orderBy('id')->get() as $row) {
            $group = $this->number($row->aro_group_id);
            $rows++;
            $grants[] = ['group' => $group, 'name' => 'files.view'];

            if ($this->number($row->edit) === 1) {
                $grants[] = ['group' => $group, 'name' => 'files.edit'];
                $grants[] = ['group' => $group, 'name' => 'files.delete'];
            }
        }

        return [$grants, $rows];
    }

    /**
     * Kdo je v které skupině.
     *
     * @return list<array{group: int, user: int}>
     */
    public function assignments(): array
    {
        $assignments = [];

        foreach ($this->legacy()->table('groups_aro_map')->select(['group_id', 'aro_id'])->get() as $row) {
            $assignments[] = ['group' => $this->number($row->group_id), 'user' => $this->number($row->aro_id)];
        }

        return $assignments;
    }

    /**
     * Co která skupina po zploštění má. Udělení skupině platí pro ni i pro
     * všechny pod ní.
     *
     * @param  list<array{group: int, name: string}>  $grants
     * @param  array<int, array{parent: int, value: string}>  $groups
     * @param  bool  $fromRoots  platí udělení kořenové skupiny i pro strom pod ní?
     * @return array<int, array<string, true>>
     */
    public function spread(array $grants, array $groups, bool $fromRoots): array
    {
        $subtrees = $this->subtrees($groups);
        $wanted = [];

        foreach ($grants as $grant) {
            $group = $grant['group'];
            $reaches = $fromRoots || $this->hasParent($groups, $group)
                ? $subtrees[$group] ?? [$group]
                : [$group];

            foreach ($reaches as $reached) {
                $wanted[$reached][$grant['name']] = true;
            }
        }

        return $wanted;
    }

    /**
     * Má skupina rodiče, a dědí se tedy od ní dolů?
     *
     * Stará verze počítá uživatelově skupině předky tak, že **předka
     * přidá, jen když sám má nenulového rodiče**
     * (`models/groups_aro_map.php:74`) — kořen se do dědičnosti nikdy
     * nezapočítá a jeho pravidlo platí jen pro jeho vlastní členy. Bez té
     * výjimky by převod rozdal práva kořene celému stromu.
     *
     * Práva ke kategoriím souborů se ptají jinak — vnořenou množinou
     * `lft`/`rgt` bez výjimky (`models/file_category.php:190`) — a jdou
     * proto dolů i z kořene.
     *
     * @param  array<int, array{parent: int, value: string}>  $groups
     */
    private function hasParent(array $groups, int $group): bool
    {
        $parent = $groups[$group]['parent'] ?? 0;

        return $parent !== 0 && isset($groups[$parent]);
    }

    private function legacy(): Connection
    {
        return DB::connection(LegacySchema::CONNECTION);
    }

    /** Hodnota ze staré databáze, o které schéma říká, že je číslo. */
    private function number(mixed $value): int
    {
        return is_numeric($value)
            ? (int) $value
            : throw new ImportFailure('Oprávnění staré verze mají v klíči něco, co není číslo: '.var_export($value, true).'.');
    }

    private function text(mixed $value): string
    {
        return is_scalar($value)
            ? (string) $value
            : throw new ImportFailure('Oprávnění staré verze mají v jméně něco, co není text: '.var_export($value, true).'.');
    }
}
