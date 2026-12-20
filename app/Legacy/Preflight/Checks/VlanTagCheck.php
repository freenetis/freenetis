<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * A VLAN tag 802.1Q has no room for. Legacy takes any number that is not negative; the new form takes 1–4094, so
 * such a VLAN converts but cannot be saved again until its tag is put right.
 */
final class VlanTagCheck implements Check
{
    public const string CODE = 'vlan.tag_out_of_range';

    public function findings(SchemaMap $map): iterable
    {
        if (! in_array('vlans', $map->convertedTables(), true)) {
            return;
        }

        $where = 'tag_802_1q IS NOT NULL AND (tag_802_1q < 1 OR tag_802_1q > 4094)';
        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM vlans WHERE {$where}");

        if ($count > 0) {
            yield new Finding(
                self::CODE,
                Severity::Warning,
                'Tag VLANu mimo 1–4094 — převede se, ale VLAN nepůjde uložit, dokud se tag neopraví.',
                'vlans',
                'tag_802_1q',
                $count,
                Sample::ids($map, 'vlans', $where),
            );
        }
    }
}
