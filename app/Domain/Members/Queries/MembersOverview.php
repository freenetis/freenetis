<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Enums\AffiliationState;
use App\Models\Member;
use App\Models\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * A derived table named `members`: the grid filters and sorts by declared names such as `town` or `balance`,
 * which are not columns of `members`. Whatever would multiply rows is aggregated in a subquery first;
 * the legacy `Member_Model::get_all_members` joined directly and `GROUP BY q.id` kept one random value.
 *
 * A member affiliated with several operators has a row for each, so every condition a reader asks is asked of one
 * affiliation; `leading()` then keeps one row of the member.
 */
final readonly class MembersOverview
{
    /**
     * The branches must keep the order of `REDIRECTS`: the labels are bound to `?` in the order of the `WHEN`s.
     * Whatever falls under no branch is a user message, as in the legacy query.
     */
    private const string REDIRECT_CASE = 'CASE messages.type'
        .' WHEN '.Message::INTERRUPTED_MEMBERSHIP.' THEN ?'
        .' WHEN '.Message::DEBTOR.' THEN ?'
        .' WHEN '.Message::BIG_DEBTOR.' THEN ?'
        .' WHEN '.Message::PAYMENT_NOTICE.' THEN ?'
        .' WHEN '.Message::UNALLOWED_CONNECTING_PLACE.' THEN ?'
        .' WHEN '.Message::CONNECTION_TEST_EXPIRED.' THEN ?'
        .' WHEN '.Message::FORMER_MEMBER.' THEN ?'
        .' ELSE ? END';

    /** @var array<int, string> label keys in the order of the branches above */
    private const array REDIRECTS = [
        Message::INTERRUPTED_MEMBERSHIP => 'interrupted_membership',
        Message::DEBTOR => 'debtor',
        Message::BIG_DEBTOR => 'big_debtor',
        Message::PAYMENT_NOTICE => 'payment_notice',
        Message::UNALLOWED_CONNECTING_PLACE => 'unallowed_connecting_place',
        Message::CONNECTION_TEST_EXPIRED => 'connection_test_expired',
        Message::FORMER_MEMBER => 'former_member',
    ];

    public function __construct(private MemberParts $parts) {}

    /**
     * @param  bool  $withCloud  the cloud join costs six tables, so it is added only when the listing filters by it
     * @return Builder<Member>
     */
    public function query(string $locale, bool $withCloud = false): Builder
    {
        return Member::query()->fromSub($this->flattened($locale, $withCloud), 'members');
    }

    private function flattened(string $locale, bool $withCloud): QueryBuilder
    {
        $query = DB::table('members')
            ->leftJoin('affiliations', 'affiliations.member_id', '=', 'members.id')
            ->select($this->ownColumns())
            ->selectSub($this->operatorsOfMember(), 'operator')
            ->selectSub($this->balancesOfMember(), 'balances')
            ->selectRaw('COALESCE(affiliations.registration, FALSE) AS registration');

        $this->joinType($query, $locale);
        $this->joinAddress($query);
        $this->joinFinance($query);
        $this->joinPeople($query);
        $this->joinState($query, $locale);

        // The column is always declared, so the query must always select it.
        if ($withCloud) {
            $query->leftJoinSub($this->cloudsOfMember(), 'cloud', 'cloud.member_id', '=', 'members.id')
                ->selectRaw('cloud.clouds AS cloud');
        } else {
            $query->selectRaw('NULL::bigint[] AS cloud');
        }

        return $query;
    }

    /**
     * Of the rows that are left, one for each member: the affiliation that leads (`AffiliationState`), then the one
     * with the older operator.
     *
     * @param  Builder<covariant Model>  $rows
     * @return Builder<Member>
     */
    public function leading(Builder $rows): Builder
    {
        $leading = $rows->clone()->toBase()
            ->distinct('members.id')
            ->reorder('members.id')
            ->orderByRaw('CASE members.type WHEN ? THEN ?::int WHEN ? THEN ?::int ELSE ?::int END', [
                Affiliation::APPLICANT, AffiliationState::Applicant->rank(),
                Affiliation::FORMER, AffiliationState::Former->rank(),
                AffiliationState::Active->rank(),
            ])
            ->orderBy('members.operator_id');

        // Whether the archived are among them was decided on the rows that came.
        return Member::query()->withTrashed()->fromSub($leading, 'members');
    }

    /** The names of everyone the member is affiliated with; whose the row is comes first, then the older operator. */
    private function operatorsOfMember(): QueryBuilder
    {
        return DB::table('affiliations as every')
            ->join('operators', 'operators.id', '=', 'every.operator_id')
            ->join('members as subjects', 'subjects.id', '=', 'operators.member_id')
            ->whereColumn('every.member_id', 'members.id')
            ->selectRaw("string_agg(subjects.name, ', ' ORDER BY every.id <> affiliations.id, operators.id)");
    }

    /** What the member has with everyone they have a credit account with, in the order of the names above. */
    private function balancesOfMember(): QueryBuilder
    {
        return DB::table('affiliations as every')
            ->join('operators', 'operators.id', '=', 'every.operator_id')
            ->join('members as subjects', 'subjects.id', '=', 'operators.member_id')
            ->join('accounts as credit', 'credit.affiliation_id', '=', 'every.id')
            ->whereColumn('every.member_id', 'members.id')
            ->whereRaw(
                'credit.id = (SELECT MIN(older.id) FROM accounts AS older'
                .' WHERE older.affiliation_id = every.id AND older.account_attribute_id = ?)',
                [AccountAttribute::CREDIT],
            )
            ->selectRaw(
                "jsonb_agg(jsonb_build_object('operator', subjects.name, 'balance', credit.balance)"
                .' ORDER BY every.id <> affiliations.id, operators.id)'
            );
    }

    /** @return list<string> */
    private function ownColumns(): array
    {
        return [
            'members.id',
            // The `balance_field` callback tells by `member_id` that the row is a member before it offers a comment on the balance.
            'members.id AS member_id',
            ...array_map(static fn (string $column): string => 'members.'.$column, [
                'name', 'comment', 'organization_identifier', 'vat_organization_identifier',
                'notification_by_redirection', 'notification_by_email', 'notification_by_sms',
                'deleted_at', 'tenant_id',
            ]),
            'affiliations.id AS affiliation_id',
            ...array_map(static fn (string $column): string => 'affiliations.'.$column, [
                'operator_id', 'type', 'sequence_id', 'sequence_number',
                'entrance_date', 'leaving_date', 'entrance_fee', 'debt_payment_rate',
                'applicant_connected_from', 'applicant_registration_datetime',
            ]),
        ];
    }

    /** `enum_types` is a catalogue the administrator extends, so a type name is data translated through `translations`, not `lang/`. */
    private function joinType(QueryBuilder $query, string $locale): void
    {
        $query->leftJoin('enum_types', 'enum_types.id', '=', 'affiliations.type')
            ->leftJoinSub(
                $this->translationsIn($locale),
                'translations',
                'translations.original_term',
                '=',
                'enum_types.value',
            )
            ->selectRaw('COALESCE(translations.translated_term, enum_types.value) AS type_name');
    }

    /**
     * One translation per term: `translations` has no unique index on term and language and the production copy holds
     * twelve pairs twice, which would double the member; legacy hid that behind its `GROUP BY q.id`.
     */
    private function translationsIn(string $locale): QueryBuilder
    {
        return DB::table('translations')
            ->select('translations.original_term')
            ->selectRaw('MIN(translations.translated_term) AS translated_term')
            ->where('translations.lang', $locale)
            ->groupBy('translations.original_term');
    }

    private function joinAddress(QueryBuilder $query): void
    {
        $this->parts->address($query);

        $query->leftJoin('sequences', 'sequences.id', '=', 'affiliations.sequence_id')
            ->selectRaw('sequences.name AS sequence_name');
    }

    private function joinFinance(QueryBuilder $query): void
    {
        $query->leftJoinSub($this->creditAccounts(), 'accounts', 'accounts.affiliation_id', '=', 'affiliations.id')
            ->leftJoinSub($this->parts->symbolsOfAccount(), 'symbols', 'symbols.account_id', '=', 'accounts.id')
            ->leftJoinSub(
                $this->parts->commentsOfThread('chr(10) || chr(10)'),
                'thread',
                'thread.comments_thread_id',
                '=',
                'accounts.comments_thread_id',
            )
            ->selectRaw('accounts.id AS aid')
            ->addSelect([
                'accounts.balance',
                'accounts.comments_thread_id AS a_comments_thread_id',
                'symbols.variable_symbol',
                'thread.a_comment',
            ]);
    }

    /** A second credit account would double the member; the legacy query kept a random one, here the older one wins. */
    private function creditAccounts(): QueryBuilder
    {
        return DB::table('accounts')
            ->selectRaw('DISTINCT ON (accounts.affiliation_id) accounts.affiliation_id')
            ->addSelect(['accounts.id', 'accounts.balance', 'accounts.comments_thread_id'])
            ->where('accounts.account_attribute_id', AccountAttribute::CREDIT)
            ->whereNotNull('accounts.affiliation_id')
            ->orderBy('accounts.affiliation_id')
            ->orderBy('accounts.id');
    }

    private function joinPeople(QueryBuilder $query): void
    {
        $query->leftJoinSub($this->loginsOfMember(), 'own', 'own.member_id', '=', 'members.id')
            ->leftJoin('users as added_by', 'added_by.id', '=', 'members.user_id')
            ->addSelect(['own.login'])
            ->selectRaw('added_by.login AS added_by_login');
    }

    private function joinState(QueryBuilder $query, string $locale): void
    {
        $query->leftJoinSub($this->redirectsOfMember($locale), 'redirect', 'redirect.member_id', '=', 'members.id')
            ->leftJoinSub($this->whitelistsOfMember(), 'whitelist', 'whitelist.member_id', '=', 'members.id')
            ->addSelect(['redirect.redirect', 'redirect.redirect_text', 'redirect.redirect_types'])
            ->selectRaw('COALESCE(whitelist.whitelisted, 0) AS whitelisted')
            ->selectRaw(
                'EXISTS (SELECT 1 FROM membership_interrupts'
                .' JOIN members_fees ON members_fees.id = membership_interrupts.members_fee_id'
                .' WHERE membership_interrupts.affiliation_id = affiliations.id'
                .' AND members_fees.activation_date <= CURRENT_DATE'
                .' AND members_fees.deactivation_date >= CURRENT_DATE) AS membership_interrupt'
            );
    }

    /** A soft-deleted user does not make the member findable: the legacy app deleted users for good. */
    private function loginsOfMember(): QueryBuilder
    {
        return DB::table('users')
            ->select('users.member_id')
            ->selectRaw("string_agg(DISTINCT users.login::text, ', ' ORDER BY users.login::text) AS login")
            ->whereNull('users.deleted_at')
            ->groupBy('users.member_id');
    }

    /** A message reaches the member through its IP address: by the device's user, or by the address's own member. */
    private function redirectsOfMember(string $locale): QueryBuilder
    {
        return DB::query()->fromSub($this->redirectedAddresses($locale), 'redirect')
            ->select('redirect.member_id')
            ->selectRaw("string_agg(DISTINCT redirect.shortcut, ', ' ORDER BY redirect.shortcut) AS redirect")
            ->selectRaw(
                "string_agg(DISTINCT redirect.wording, ', ' || chr(10)"
                .' ORDER BY redirect.wording) AS redirect_text'
            )
            ->selectRaw('array_agg(DISTINCT redirect.type ORDER BY redirect.type) AS redirect_types')
            ->whereNotNull('redirect.member_id')
            ->groupBy('redirect.member_id');
    }

    private function redirectedAddresses(string $locale): QueryBuilder
    {
        return DB::table('messages')
            ->leftJoin('messages_ip_addresses', 'messages_ip_addresses.message_id', '=', 'messages.id')
            ->leftJoin('ip_addresses', 'ip_addresses.id', '=', 'messages_ip_addresses.ip_address_id')
            ->leftJoin('ifaces', 'ifaces.id', '=', 'ip_addresses.iface_id')
            ->leftJoin('devices', 'devices.id', '=', 'ifaces.device_id')
            ->leftJoin('users', 'users.id', '=', 'devices.user_id')
            ->selectRaw('messages.type AS type')
            ->selectRaw('COALESCE(users.member_id, ip_addresses.member_id) AS member_id')
            ->selectRaw(self::REDIRECT_CASE.' AS shortcut', $this->wordings('short', $locale))
            ->selectRaw(self::REDIRECT_CASE.' AS wording', $this->wordings('text', $locale));
    }

    /** @return list<string> */
    private function wordings(string $part, string $locale): array
    {
        $labels = [];

        foreach ([...array_values(self::REDIRECTS), 'user'] as $key) {
            $label = __('members.redirect.'.$key.'.'.$part, [], $locale);
            $labels[] = is_string($label) ? $label : $key;
        }

        return $labels;
    }

    /** Permanent is 1, temporary 2, none 0, as the frontend reads it; of several valid records the permanent one wins. */
    private function whitelistsOfMember(): QueryBuilder
    {
        return DB::table('members_whitelists')
            ->select('members_whitelists.member_id')
            ->selectRaw('MIN(CASE WHEN members_whitelists.permanent THEN 1 ELSE 2 END) AS whitelisted')
            ->whereRaw('members_whitelists.since <= CURRENT_DATE')
            ->whereRaw('members_whitelists.until >= CURRENT_DATE')
            ->groupBy('members_whitelists.member_id');
    }

    /** @return list<string> the names of the towns members live in */
    public function towns(): array
    {
        /** @var list<string> $names */
        $names = DB::table('towns')
            ->whereIn('id', DB::table('address_points')
                ->whereIn('id', Member::withTrashed()->select('address_point_id'))
                ->select('town_id'))
            ->distinct()
            ->orderBy('town')
            ->pluck('town')
            ->all();

        return $names;
    }

    /**
     * Narrows the overview to the members redirected by one of the types, or by none of them.
     *
     * @param  Builder<covariant Model>  $query
     * @param  list<int>  $types
     */
    public function redirectedBy(Builder $query, array $types, bool $not): void
    {
        $asked = '{'.implode(',', $types).'}';

        $not
            ? $query->whereRaw('(members.redirect_types IS NULL OR NOT (members.redirect_types && ?::smallint[]))', [$asked])
            : $query->whereRaw('members.redirect_types && ?::smallint[]', [$asked]);
    }

    /**
     * The addresses of the listed member that lie in one of the clouds, for `WHERE EXISTS`.
     *
     * @param  list<int>  $clouds
     */
    public function addressesInClouds(array $clouds): QueryBuilder
    {
        return DB::table('clouds_subnets')
            ->join('ip_addresses', 'ip_addresses.subnet_id', '=', 'clouds_subnets.subnet_id')
            ->join('ifaces', 'ifaces.id', '=', 'ip_addresses.iface_id')
            ->leftJoin('devices', 'devices.id', '=', 'ifaces.device_id')
            ->leftJoin('users', 'users.id', '=', 'devices.user_id')
            ->selectRaw('1')
            ->whereIntegerInRaw('clouds_subnets.cloud_id', $clouds)
            ->whereRaw('COALESCE(users.member_id, ip_addresses.member_id) = members.id');
    }

    private function cloudsOfMember(): QueryBuilder
    {
        return DB::table('clouds')
            ->join('clouds_subnets', 'clouds_subnets.cloud_id', '=', 'clouds.id')
            ->join('subnets', 'subnets.id', '=', 'clouds_subnets.subnet_id')
            ->join('ip_addresses', 'ip_addresses.subnet_id', '=', 'subnets.id')
            ->join('ifaces', 'ifaces.id', '=', 'ip_addresses.iface_id')
            ->leftJoin('devices', 'devices.id', '=', 'ifaces.device_id')
            ->leftJoin('users', 'users.id', '=', 'devices.user_id')
            ->selectRaw('COALESCE(users.member_id, ip_addresses.member_id) AS member_id')
            ->selectRaw('array_agg(DISTINCT clouds.id ORDER BY clouds.id) AS clouds')
            ->groupByRaw('COALESCE(users.member_id, ip_addresses.member_id)');
    }
}
