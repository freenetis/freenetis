<?php

declare(strict_types=1);

namespace App\Http\History;

/** The history of each agenda whose records the audit log lists by field, by its morph alias. */
final class Histories
{
    /** @var array<string, class-string<History>> */
    private const array OF = [
        'affiliations' => AffiliationHistory::class,
        'members' => MemberHistory::class,
        'users' => UserHistory::class,
        'users_keys' => UsersKeyHistory::class,
        'vlans' => VlanHistory::class,
    ];

    public static function of(string $type): ?History
    {
        $class = self::OF[$type] ?? null;

        return $class === null ? null : app($class);
    }
}
