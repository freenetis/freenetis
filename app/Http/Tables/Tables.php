<?php

declare(strict_types=1);

namespace App\Http\Tables;

use App\Http\Tables\Members\MemberContactTable;
use App\Http\Tables\Members\MemberInterruptTable;
use App\Http\Tables\Members\MemberIpAddressTable;
use App\Http\Tables\Members\MemberTable;
use App\Http\Tables\Members\MemberTicketTable;
use App\Http\Tables\Members\MemberUserTable;
use App\Http\Tables\Schema\Table;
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
        MemberContactTable::class,
        MemberInterruptTable::class,
        MemberIpAddressTable::class,
        MemberTicketTable::class,
        MemberUserTable::class,
    ];

    /** @return list<string> the `meta.key` of each */
    public static function keys(): array
    {
        return array_map(static function (string $table): string {
            $key = (new ReflectionProperty($table, 'key'))->getDefaultValue();

            return is_string($key) ? $key : throw new LogicException($table.' declares no key.');
        }, self::ALL);
    }

    /** The route pattern matching exactly these keys, their dots taken literally. */
    public static function pattern(): string
    {
        return implode('|', array_map(static fn (string $key): string => preg_quote($key, '#'), self::keys()));
    }
}
