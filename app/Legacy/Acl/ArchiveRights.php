<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

/**
 * Who could delete a record in legacy may now archive it, so they also see the archive and bring a record back from
 * it. Deleting for good is granted by hand (`freenetis:permission:grant`), never derived.
 */
final class ArchiveRights
{
    /** @var array<string, list<string>> the legacy right => what its holder gets with it */
    public const array FOLLOW = [
        'members.delete' => ['members.view_archived', 'members.restore'],
        'users.delete' => ['users.view_archived', 'users.restore'],
        'vlans.vlan.delete' => ['vlans.vlan.view_archived', 'vlans.vlan.restore'],
    ];

    /**
     * @param  array<int, array<string, true>>  $wanted
     * @return array{array<int, array<string, true>>, int} the grants with the derived ones, and how many were added
     */
    public static function added(array $wanted): array
    {
        $added = 0;

        foreach ($wanted as $group => $granted) {
            foreach (self::FOLLOW as $legacy => $derived) {
                if (! isset($granted[$legacy])) {
                    continue;
                }

                foreach ($derived as $name) {
                    if (! isset($wanted[$group][$name])) {
                        $wanted[$group][$name] = true;
                        $added++;
                    }
                }
            }
        }

        return [$wanted, $added];
    }
}
