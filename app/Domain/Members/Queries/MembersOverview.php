<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\AccountAttribute;
use App\Models\Member;
use App\Models\Message;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Členové se vším, co o nich výpis ukazuje — `Member_Model::get_all_members`.
 *
 * Stojí na **odvozené tabulce pojmenované `members`**, stejně jako to dělá
 * stará verze se svým `q`: uvnitř se spojuje a slévá, venku grid filtruje,
 * řadí a stránkuje podle jmen, která deklaroval. `town` ani `balance` na
 * `members` nejsou, takže by `WHERE members.town` byla chyba, ne výsledek.
 *
 * Všechno, co by řádky znásobilo, je slité nebo zúžené předem
 * v podotázce — uživatelé člena, variabilní symboly účtu, komentáře,
 * přesměrování, bílá listina. Stará verze je připojovala přímo a výsledek
 * srovnávala až `GROUP BY q.id`, takže z několika hodnot vybrala jednu
 * náhodnou: filtr na druhý variabilní symbol člena nenašel.
 */
final readonly class MembersOverview
{
    /**
     * Typy zpráv, kterým výpis říká „přesměrování“.
     *
     * Větve a popisky jsou dvě poloviny jedné věci a musí jít ve stejném
     * pořadí: popisky se dosazují za `?` v tom pořadí, v jakém tu stojí
     * `WHEN`. Co pod žádnou větev nepadne, je zpráva uživatele — stejně
     * jako v `IF(ms.type = 4, …)` staré verze, kde je `UM` poslední
     * větev. Že se obě poloviny neminuly, drží `MemberListDataTest`.
     */
    private const string REDIRECT_CASE = 'CASE messages.type'
        .' WHEN '.Message::INTERRUPTED_MEMBERSHIP.' THEN ?'
        .' WHEN '.Message::DEBTOR.' THEN ?'
        .' WHEN '.Message::PAYMENT_NOTICE.' THEN ?'
        .' WHEN '.Message::UNALLOWED_CONNECTING_PLACE.' THEN ?'
        .' WHEN '.Message::CONNECTION_TEST_EXPIRED.' THEN ?'
        .' WHEN '.Message::FORMER_MEMBER.' THEN ?'
        .' ELSE ? END';

    /** @var array<int, string> popisky v témž pořadí jako větve výše */
    private const array REDIRECTS = [
        Message::INTERRUPTED_MEMBERSHIP => 'interrupted_membership',
        Message::DEBTOR => 'debtor',
        Message::PAYMENT_NOTICE => 'payment_notice',
        Message::UNALLOWED_CONNECTING_PLACE => 'unallowed_connecting_place',
        Message::CONNECTION_TEST_EXPIRED => 'connection_test_expired',
        Message::FORMER_MEMBER => 'former_member',
    ];

    public function __construct(private MemberParts $parts) {}

    /**
     * @param  bool  $withCloud  spojení na cloudy stojí šest tabulek, takže
     *                           se přidá, jen když se podle nich filtruje —
     *                           stará verze to dělá týmž „hackem“
     * @return Builder<Member>
     */
    public function query(string $locale, bool $withCloud = false): Builder
    {
        return Member::query()->fromSub($this->flattened($locale, $withCloud), 'members');
    }

    private function flattened(string $locale, bool $withCloud): QueryBuilder
    {
        $query = DB::table('members')->select($this->ownColumns());

        $this->joinType($query, $locale);
        $this->joinAddress($query);
        $this->joinFinance($query);
        $this->joinPeople($query);
        $this->joinState($query, $locale);

        // Sloupec je deklarovaný vždy, takže ho dotaz musí mít vždy —
        // jinak by výpis bez filtru na oblast skončil chybou SQL.
        if ($withCloud) {
            $query->leftJoinSub($this->cloudsOfMember(), 'cloud', 'cloud.member_id', '=', 'members.id')
                ->selectRaw('cloud.clouds AS cloud');
        } else {
            $query->selectRaw('NULL::bigint[] AS cloud');
        }

        return $query;
    }

    /** @return list<string> */
    private function ownColumns(): array
    {
        $columns = array_map(static fn (string $column): string => 'members.'.$column, [
            'id', 'name', 'registration', 'type', 'sequence_id', 'sequence_number',
            'entrance_date', 'leaving_date', 'entrance_fee', 'debt_payment_rate',
            'comment', 'organization_identifier', 'vat_organization_identifier',
            'applicant_connected_from', 'applicant_registration_datetime',
            'notification_by_redirection', 'notification_by_email',
            'notification_by_sms', 'deleted_at',
        ]);

        // `id` ještě jednou pod jménem `member_id`: callback `balance_field`
        // podle něj pozná, že řádek je člen a který, a teprve pak nabídne
        // přidání komentáře k jeho stavu — stará verze ho vybírá ze stejného
        // důvodu (`models/member.php:394`).
        $columns[] = 'members.id AS member_id';

        return $columns;
    }

    /**
     * Jméno typu člena z katalogu, přeložené, když překlad je.
     *
     * `enum_types` je katalog, do kterého správce přidává, takže jméno
     * typu je data, ne výčet (F3.2) — a přeložené je přes `translations`,
     * ne přes jazykové soubory.
     */
    private function joinType(QueryBuilder $query, string $locale): void
    {
        $query->leftJoin('enum_types', 'enum_types.id', '=', 'members.type')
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
     * Jeden překlad na termín.
     *
     * `translations` nemá na dvojici termín + jazyk unikátní index a v kopii
     * produkce je dvanáct dvojic dvakrát. Spojení přímo přes ni by člena
     * takového typu ve výpisu zdvojilo: stará verze to zametla až
     * `GROUP BY q.id`, odvozená tabulka žádné seskupení nemá.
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

        $query->leftJoin('sequences', 'sequences.id', '=', 'members.sequence_id')
            ->selectRaw('sequences.name AS sequence_name');
    }

    /**
     * Kreditní účet člena, jeho zůstatek, symboly a komentáře.
     *
     * Člen číslo 1 je spolek sám a svůj účet ve výpisu nemá — podmínka je
     * ve spojení, aby řádek člena zmizet nemohl.
     */
    private function joinFinance(QueryBuilder $query): void
    {
        $query->leftJoinSub($this->creditAccounts(), 'accounts', static function (JoinClause $join): void {
            $join->on('accounts.member_id', '=', 'members.id')->where('members.id', '<>', 1);
        })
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

    /** Přihlašovací jména uživatelů člena a toho, kdo ho zavedl. */
    /**
     * Kreditní účet člena, a to jeden.
     *
     * Druhý kreditní účet by člena ve výpisu zdvojil; stará verze je
     * srovnala `GROUP BY q.id` a nechala si náhodný, tady vyhrává ten
     * starší. V kopii produkce nemá dva kreditní účty nikdo.
     */
    private function creditAccounts(): QueryBuilder
    {
        return DB::table('accounts')
            ->selectRaw('DISTINCT ON (accounts.member_id) accounts.member_id')
            ->addSelect(['accounts.id', 'accounts.balance', 'accounts.comments_thread_id'])
            ->where('accounts.account_attribute_id', AccountAttribute::CREDIT)
            ->orderBy('accounts.member_id')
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
                .' WHERE membership_interrupts.member_id = members.id'
                .' AND members_fees.activation_date <= CURRENT_DATE'
                .' AND members_fees.deactivation_date >= CURRENT_DATE) AS membership_interrupt'
            );
    }

    /** Smazaný uživatel člena nedělá dohledatelným — stará verze mazala natvrdo. */
    private function loginsOfMember(): QueryBuilder
    {
        return DB::table('users')
            ->select('users.member_id')
            ->selectRaw("string_agg(DISTINCT users.login::text, ', ' ORDER BY users.login::text) AS login")
            ->whereNull('users.deleted_at')
            ->groupBy('users.member_id');
    }

    /**
     * Přesměrování člena: zkratky do buňky, celé věty do bubliny, typy do
     * filtru.
     *
     * Člen zprávy nenese sám — vede k němu adresa, na které zpráva visí:
     * buď přes rozhraní a zařízení k jeho uživateli, nebo rovnou
     * vlastníkem adresy.
     */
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

    /**
     * Bílá listina: trvalá je 1, dočasná 2, žádná 0 — tak je čte frontend
     * (`Ip_address.PERMANENT_WHITELIST`).
     *
     * Člen může mít platných záznamů víc a stará verze z nich vybrala
     * jeden náhodný; tady vyhrává trvalý, protože je to ten silnější stav.
     */
    private function whitelistsOfMember(): QueryBuilder
    {
        return DB::table('members_whitelists')
            ->select('members_whitelists.member_id')
            ->selectRaw('MIN(CASE WHEN members_whitelists.permanent THEN 1 ELSE 2 END) AS whitelisted')
            ->whereRaw('members_whitelists.since <= CURRENT_DATE')
            ->whereRaw('members_whitelists.until >= CURRENT_DATE')
            ->groupBy('members_whitelists.member_id');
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
