<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Schema\LegacySchema;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Reads what the legacy ACL grants: `aro_groups` is a tree of groups, `acl`
 * ties a group (`aro_groups_map`) to a subject (`axo_map`) and an action
 * (`aco_map`); file category rights sit apart in
 * `file_categories_permissions`.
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
     * A group and everything below it.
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
     * Legacy knows only view and edit on a file and guards deletion with edit
     * (`controllers/files.php`), so the edit right becomes all three global
     * permissions.
     *
     * @return array{list<array{group: int, name: string}>, int} grants, and how many rows gave them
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

    /** @return list<array{group: int, user: int}> */
    public function assignments(): array
    {
        $assignments = [];

        foreach ($this->legacy()->table('groups_aro_map')->select(['group_id', 'aro_id'])->get() as $row) {
            $assignments[] = ['group' => $this->number($row->group_id), 'user' => $this->number($row->aro_id)];
        }

        return $assignments;
    }

    /**
     * A grant to a group holds for it and for every group below it.
     *
     * @param  list<array{group: int, name: string}>  $grants
     * @param  array<int, array{parent: int, value: string}>  $groups
     * @param  bool  $fromRoots  whether a root group's grant also holds for the tree below it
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
     * Legacy adds an ancestor to the user's group only when that ancestor has
     * a non-zero parent itself (`models/groups_aro_map.php`), so a root never
     * takes part in inheritance and its rule holds for its own members only;
     * without this exception the root's rights would spread to the whole tree.
     *
     * File category rights are asked differently, by the nested set
     * `lft`/`rgt` with no exception (`models/file_category.php`), and so go
     * down from the root as well.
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

    /** A legacy value the schema declares to be a number. */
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
