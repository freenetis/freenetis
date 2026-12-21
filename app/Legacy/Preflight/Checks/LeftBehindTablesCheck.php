<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Tables the target has no place for: dropped modules and local
 * extensions. They are listed, not skipped silently: whoever wants the
 * data exports them before the switch-over.
 */
final class LeftBehindTablesCheck implements Check
{
    /** Tables not carried row by row but converted into something else. */
    private const array CONVERTED_ELSEWHERE = [
        'config' => 'do typovaného nastavení (F2b.8)',
        'logs' => 'do auditního záznamu `activity_log` (F4.17)',
        'filter_queries' => 'do uložených pohledů `table_views`; mapování polí vzniká po doménách, takže ten krok je ještě před námi (5.2.4, K3)',
        'acl' => 'do rolí a oprávnění (5.5)',
        'aco' => 'do rolí a oprávnění (5.5)',
        'aco_map' => 'do rolí a oprávnění (5.5)',
        'aro_groups' => 'do rolí a oprávnění (5.5)',
        'aro_groups_map' => 'do rolí a oprávnění (5.5)',
        'axo' => 'do rolí a oprávnění (5.5)',
        'axo_map' => 'do rolí a oprávnění (5.5)',
        'axo_sections' => 'do rolí a oprávnění (5.5)',
        'groups_aro_map' => 'do rolí a oprávnění (5.5)',
        'files_permissions' => 'do globálních oprávnění k souborům (N5)',
        'file_categories_permissions' => 'do globálních oprávnění k souborům (N5)',
    ];

    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->leftBehind() as $table) {
            $rows = $map->legacy->rowCount($table);

            if ($rows === 0) {
                continue;
            }

            $elsewhere = self::CONVERTED_ELSEWHERE[$table] ?? null;

            if (in_array($table, SchemaMap::FRAMEWORK, true)) {
                yield new Finding('table.framework', Severity::Info, 'Nepřenáší se — stejné jméno má tabulka nové aplikace s jiným obsahem. Přihlášení ze staré verze neplatí, uživatelé se přihlásí znovu.', $table, count: $rows);

                continue;
            }

            yield $elsewhere === null
                ? new Finding(
                    'table.left_behind',
                    Severity::Info,
                    'Nepřenáší se — zrušený modul nebo místní rozšíření. Kdo data chce, vyexportuje si je před přepnutím.',
                    $table,
                    count: $rows,
                )
                : new Finding('table.converted_elsewhere', Severity::Info, 'Převádí se zvlášť, '.$elsewhere.'.', $table, count: $rows);
        }
    }
}
