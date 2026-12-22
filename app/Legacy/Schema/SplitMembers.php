<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/**
 * The one place that says how legacy `members` became subjects, the operator and the affiliations with it.
 *
 * Legacy kept the association itself as the member with id 1, and its fees as the fees of whoever has none of
 * their own. An affiliation takes over the id of its member, so whatever referred to a member of the association
 * refers to the affiliation by the same number.
 */
final class SplitMembers
{
    public const int ASSOCIATION = 1;

    /** The accounting code of a member's credit account. */
    public const int CREDIT = 221100;

    /** The sequence of keys, which belong to the tenant and to no operator. */
    public const int KEY_SEQUENCE = 3;

    /** @var array<string, string> target table => the legacy table it is read from, where the names differ */
    public const array SOURCES = [
        'affiliations' => 'members',
        'operator_default_fees' => 'members_fees',
    ];

    /** @var array<string, string> target table => which rows of its source it takes (`:t` is the table qualifier) */
    public const array ROWS = [
        'affiliations' => ':t`id` <> 1',
        'members_fees' => 'NOT (:t`member_id` <=> 1)',
        'operator_default_fees' => ':t`member_id` = 1',
    ];

    /** @var array<string, array<string, string>> target table => target column => the legacy column it is read from */
    public const array RENAMED = [
        'affiliations' => ['member_id' => 'id'],
        'members_fees' => ['affiliation_id' => 'member_id'],
        'membership_interrupts' => ['affiliation_id' => 'member_id'],
        'membership_transfers' => ['from_affiliation_id' => 'from_member_id', 'to_affiliation_id' => 'to_member_id'],
    ];

    /** @var array<string, list<string>> target table => columns worked out from the legacy row, not read from one of its columns */
    private const array DERIVED = [
        'accounts' => ['operator_id', 'affiliation_id'],
        'affiliations' => ['operator_id'],
        'bank_accounts' => ['operator_id'],
        'fees' => ['operator_id'],
        'invoices' => ['operator_id'],
        'members_fees' => ['operator_id'],
        'membership_transfers' => ['operator_id'],
        'operator_default_fees' => ['operator_id'],
        'sequences' => ['operator_id'],
        'transfers' => ['operator_id'],
        'variable_symbols' => ['operator_id'],
    ];

    /** @return list<string> */
    public static function derivedColumns(string $table): array
    {
        return self::DERIVED[$table] ?? [];
    }

    /**
     * @param  array<string, mixed>  $row  the legacy row with the decisions already carried out
     */
    public static function derive(string $table, string $column, array $row, int $operator): ?int
    {
        return match ("{$table}.{$column}") {
            'accounts.affiliation_id' => self::number($row, 'account_attribute_id') === self::CREDIT ? self::affiliation($row) : null,
            'bank_accounts.operator_id' => self::number($row, 'member_id') === self::ASSOCIATION ? $operator : null,
            'sequences.operator_id' => self::number($row, 'type') === self::KEY_SEQUENCE ? null : $operator,
            default => $operator,
        };
    }

    /** @param  array<string, mixed>  $row */
    private static function affiliation(array $row): ?int
    {
        $member = self::number($row, 'member_id');

        return $member === self::ASSOCIATION ? null : $member;
    }

    /** @param  array<string, mixed>  $row */
    private static function number(array $row, string $column): ?int
    {
        return is_numeric($row[$column] ?? null) ? (int) $row[$column] : null;
    }
}
