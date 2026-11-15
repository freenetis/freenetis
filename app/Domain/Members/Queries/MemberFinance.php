<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Enums\TransferKind;
use App\Models\Member;
use App\Support\Scalars;
use Illuminate\Support\Facades\DB;

/**
 * Finanční část detailu člena: jeho kreditní účet a co na něm stojí.
 *
 * Co se **nepočítá**, je pravidelný členský příspěvek a datum vypršení.
 * Obojí je výpočet nad poplatky a odečty (`ExpirationCalcService` má 264
 * řádků), ne čtení, a port financí patří do fáze 5. Detail je tím pádem
 * posílá prázdné — tak jako stará verze, když jsou finance vypnuté.
 */
final readonly class MemberFinance
{
    public function creditAccount(Member $member): ?Account
    {
        return Account::query()
            ->where('member_id', $member->id)
            ->where('account_attribute_id', AccountAttribute::CREDIT)
            ->orderBy('id')
            ->first();
    }

    /** @return list<array{id: int, variable_symbol: string}> */
    public function variableSymbols(Account $account): array
    {
        return array_values(DB::table('variable_symbols')
            ->where('account_id', $account->id)
            ->orderBy('id')
            ->get(['id', 'variable_symbol'])
            ->map(static fn (object $row): array => [
                'id' => Scalars::int($row->id),
                'variable_symbol' => Scalars::string($row->variable_symbol),
            ])
            ->all());
    }

    /**
     * Kolik už člen na vstupním příspěvku zaplatil.
     *
     * Stará verze sčítá odečty typu „vstupní příspěvek" z jeho účtu
     * (`Transfer_Model::get_entrance_fee_transfers_of_account`); nula,
     * když žádný není.
     */
    public function entranceFeePaid(Account $account): string
    {
        $paid = DB::table('transfers')
            ->where('origin_id', $account->id)
            ->where('type', TransferKind::EntranceFee)
            ->sum('amount');

        return number_format((float) $paid, 2, '.', '');
    }

    /**
     * Komentáře k účtu v jednom poli, nejnovější první — bublina
     * u zůstatku.
     *
     * Tvar je ze staré verze včetně toho, že komentář autora bez příjmení
     * zmizí: `CONCAT()` je v MySQL `NULL`, jakmile je `NULL` kterýkoli
     * díl, a `||` v Postgresu se chová stejně.
     */
    public function comments(Account $account): string
    {
        $row = DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->where('comments.comments_thread_id', $account->comments_thread_id)
            ->selectRaw(
                "string_agg(users.surname || ' ' || users.name || ' ('"
                ." || to_char(comments.datetime, 'YYYY-MM-DD') || '):' || chr(10) || comments.text,"
                ." ', ' || chr(10) || chr(10) ORDER BY comments.datetime DESC) AS text"
            )
            ->first();

        return Scalars::string($row?->text);
    }

    /** @return list<array{id: int, text: string, datetime: string, user_id: int, user_name: string}> */
    public function commentList(Account $account): array
    {
        return array_values(DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->where('comments.comments_thread_id', $account->comments_thread_id)
            ->orderByDesc('comments.datetime')
            ->orderByDesc('comments.id')
            ->get([
                'comments.id',
                'comments.text',
                'comments.datetime',
                'users.id as user_id',
                DB::raw("users.name || ' ' || users.surname AS user_name"),
            ])
            ->map(static fn (object $row): array => [
                'id' => Scalars::int($row->id),
                'text' => Scalars::string($row->text),
                'datetime' => Scalars::string($row->datetime),
                'user_id' => Scalars::int($row->user_id),
                'user_name' => Scalars::string($row->user_name),
            ])
            ->all());
    }
}
