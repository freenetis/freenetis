<?php

declare(strict_types=1);

namespace App\Http\Tables;

use App\Http\Tables\Activity\ActivityTable;
use App\Http\Tables\Members\MemberActivityTable;
use App\Http\Tables\Members\MemberApplicantTable;
use App\Http\Tables\Members\MemberContactTable;
use App\Http\Tables\Members\MemberInterruptTable;
use App\Http\Tables\Members\MemberIpAddressTable;
use App\Http\Tables\Members\MemberTable;
use App\Http\Tables\Members\MemberTicketTable;
use App\Http\Tables\Members\MemberUserTable;
use App\Http\Tables\Network\VlanActivityTable;
use App\Http\Tables\Network\VlanDeviceTable;
use App\Http\Tables\Network\VlanTable;
use App\Http\Tables\Schema\Table;
use App\Http\Tables\Users\UserActivityTable;
use App\Http\Tables\Users\UserCommentTable;
use App\Http\Tables\Users\UserContactTable;
use App\Http\Tables\Users\UserDeviceTable;
use App\Http\Tables\Users\UserPrivateContactTable;
use App\Http\Tables\Users\UserSshKeyTable;
use App\Http\Tables\Users\UserTable;
use LogicException;
use ReflectionProperty;

/**
 * Every listing of the application, so what is kept for a listing names one that exists.
 */
final class Tables
{
    /** @var list<class-string<Table<*>>> */
    public const array ALL = [
        MemberTable::class,
        MemberActivityTable::class,
        MemberApplicantTable::class,
        MemberContactTable::class,
        MemberInterruptTable::class,
        MemberIpAddressTable::class,
        MemberTicketTable::class,
        MemberUserTable::class,
        UserTable::class,
        UserActivityTable::class,
        UserCommentTable::class,
        UserContactTable::class,
        UserDeviceTable::class,
        UserPrivateContactTable::class,
        UserSshKeyTable::class,
        VlanTable::class,
        VlanDeviceTable::class,
        VlanActivityTable::class,
        ActivityTable::class,
    ];

    /** @return list<string> the `meta.key` of each */
    public static function keys(): array
    {
        return array_map(static function (string $table): string {
            $key = new ReflectionProperty($table, 'key')->getDefaultValue();

            return is_string($key) ? $key : throw new LogicException($table.' declares no key.');
        }, self::ALL);
    }

    /** The route pattern matching exactly these keys, their dots taken literally. */
    public static function pattern(): string
    {
        return self::patternOf(self::keys());
    }

    /** The route pattern matching the keys of the listings that keep saved views. */
    public static function viewsPattern(): string
    {
        return self::patternOf(array_keys(self::withViews()));
    }

    /** @return class-string<Table<*>>|null the listing that keeps saved views under the key */
    public static function withViewsOf(string $key): ?string
    {
        return self::withViews()[$key] ?? null;
    }

    /** @return array<string, class-string<Table<*>>> */
    private static function withViews(): array
    {
        $tables = [];

        foreach (self::ALL as $index => $table) {
            if ($table::listing() !== null) {
                $tables[self::keys()[$index]] = $table;
            }
        }

        return $tables;
    }

    /** @param  list<string>  $keys */
    private static function patternOf(array $keys): string
    {
        return implode('|', array_map(static fn (string $key): string => preg_quote($key, '#'), $keys));
    }
}
