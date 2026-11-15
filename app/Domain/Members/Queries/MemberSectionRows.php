<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\IpAddress;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Řádky pěti výpisů, které visí na detailu člena — tikety, uživatelé,
 * kontakty, přerušení členství a přesměrování.
 *
 * Každý z nich má v nové verzi vlastní endpoint, takže se dotaz položí
 * jen za ten výpis, na který se někdo dívá. Stará verze je všech pět
 * sestavila pokaždé, i kdyby uživatel otevřel jen první záložku
 * (`Members_Controller::show`, 986 řádků).
 */
final readonly class MemberSectionRows
{
    /**
     * Posledních pět tiketů člena, nejnovější první (`Ticket_Model:908`).
     *
     * Kolik jich je celkem, výpis neříká: stará verze to číslo posílá
     * jako `total_items` stránkovače, který u nestránkovaného výpisu
     * nová verze nemá. Kdo chce všechny, jde na ně tlačítkem.
     *
     * Jméno typu se bere spojením; stará verze se na ně ptá zvlášť pro
     * každý řádek v callbacku (`callback::ticket_type_field`).
     */
    public function tickets(Member $member, string $locale, int $limit = 5): QueryBuilder
    {
        return DB::table('tickets')
            ->leftJoin('enum_types', 'enum_types.id', '=', 'tickets.type')
            ->leftJoin('translations', static function (object $join) use ($locale): void {
                /** @var JoinClause $join */
                $join->on('translations.original_term', '=', 'enum_types.value')
                    ->where('translations.lang', $locale);
            })
            ->where('tickets.member_id', $member->id)
            ->orderByDesc('tickets.create_date')
            ->limit($limit)
            ->select([
                'tickets.id', 'tickets.state', 'tickets.type', 'tickets.title',
                'tickets.comment', 'tickets.create_date', 'tickets.priority',
            ])
            ->selectRaw('COALESCE(translations.translated_term, enum_types.value) AS type_name');
    }

    /** @return Builder<User> */
    public function users(Member $member): Builder
    {
        return User::query()->where('member_id', $member->id)->orderBy('id');
    }

    /**
     * Kontakty hlavního uživatele i s přeloženým jménem typu.
     *
     * Stará verze dohledává jméno typu zvlášť pro každý řádek
     * (`Enum_type_Model::get_value` v cyklu); spojením je to jeden dotaz.
     *
     * K hodnotě patří předvolba státu, má-li ji kontakt přiřazenou —
     * víc než polovina telefonních čísel v kopii produkce ji má a bez ní
     * míří i akce „Pošli SMS" na číslo bez předvolby
     * (`Contact_Model::find_all_users_contacts`).
     */
    public function contacts(?User $user, string $locale): QueryBuilder
    {
        return DB::table('contacts')
            ->join('users_contacts', 'users_contacts.contact_id', '=', 'contacts.id')
            ->leftJoin('contacts_countries', 'contacts_countries.contact_id', '=', 'contacts.id')
            ->leftJoin('countries', 'countries.id', '=', 'contacts_countries.country_id')
            ->leftJoin('enum_types', 'enum_types.id', '=', 'contacts.type')
            ->leftJoin('translations', static function (object $join) use ($locale): void {
                /** @var JoinClause $join */
                $join->on('translations.original_term', '=', 'enum_types.value')
                    ->where('translations.lang', $locale);
            })
            ->where('users_contacts.user_id', $user->id ?? 0)
            ->orderBy('contacts.type')
            ->orderBy('contacts.value')
            ->select(['contacts.id', 'contacts.type', 'contacts.verify'])
            ->selectRaw("COALESCE(countries.country_code, '') || contacts.value AS value")
            ->selectRaw('users_contacts.comment AS comment')
            ->selectRaw('users_contacts.user_id AS user_id')
            ->selectRaw('COALESCE(translations.translated_term, enum_types.value) AS type_name');
    }

    /**
     * Adresy člena s přesměrováním, které na nich visí
     * (`Ip_address_Model:556`).
     *
     * Adresa může nést víc zpráv a stará verze je srovnala `GROUP BY
     * ip.id`, takže z nich ukázala náhodnou; `DISTINCT ON` bere tu, kterou
     * její vlastní řazení jmenuje první — zprávu, která se ruší sama, a od
     * ní tu nejstarší. Řadit podle adresy je tady `inet`, ne počítání
     * s `inet_aton`.
     *
     * Typ zprávy jde pod jménem `type`, protože podle něj frontend pozná,
     * jestli na adrese vůbec nějaké přesměrování je
     * (`callbacks/mail.tsx`); pod jiným jménem by každý řádek hlásil, že
     * žádné není.
     *
     * @return Builder<IpAddress>
     */
    public function redirections(Member $member): Builder
    {
        return IpAddress::query()->fromSub($this->addressesOf($member), 'ip_addresses');
    }

    /** Kolik adres člen má — podle toho stará verze nabízí hromadnou aktivaci. */
    public function redirectionCount(Member $member): int
    {
        return $this->redirections($member)->toBase()->getCountForPagination();
    }

    private function addressesOf(Member $member): QueryBuilder
    {
        return DB::table('ip_addresses')
            ->leftJoin('ifaces', 'ifaces.id', '=', 'ip_addresses.iface_id')
            ->leftJoin('devices', 'devices.id', '=', 'ifaces.device_id')
            ->leftJoin('users', 'users.id', '=', 'devices.user_id')
            ->leftJoin('messages_ip_addresses', 'messages_ip_addresses.ip_address_id', '=', 'ip_addresses.id')
            ->leftJoin('messages', 'messages.id', '=', 'messages_ip_addresses.message_id')
            ->where(static function (QueryBuilder $one) use ($member): void {
                $one->where('users.member_id', $member->id)->orWhere('ip_addresses.member_id', $member->id);
            })
            ->selectRaw('DISTINCT ON (ip_addresses.id) ip_addresses.id')
            ->addSelect(['ip_addresses.ip_address'])
            // Člen, jehož stránka to je — ne vlastník adresy. Stará verze
            // ho sem dosazuje jako hodnotu (`? AS member_id`), protože
            // k adrese se často vede přes zařízení uživatele a `member_id`
            // na ní je prázdné: v kopii produkce u 6606 z 11336 adres.
            // Bez něj zmizí odkaz na zrušení přesměrování.
            ->selectRaw('? AS member_id', [$member->id])
            ->selectRaw('ip_addresses.id AS ip_address_id')
            ->selectRaw('messages.id AS message_id')
            ->selectRaw('messages.name AS message')
            ->selectRaw('messages.type AS type')
            ->selectRaw('messages_ip_addresses.datetime AS active_redir_datetime')
            ->selectRaw($this->whitelisted())
            ->orderBy('ip_addresses.id')
            ->orderByDesc('messages.self_cancel')
            ->orderBy('messages_ip_addresses.datetime');
    }

    /**
     * Bílá listina adresy: trvalá 1, dočasná 2, žádná 0.
     *
     * Stará verze ji připojuje a nechává `GROUP BY` vybrat náhodnou
     * z platných; tady vyhrává trvalá, protože je to silnější stav.
     * Člen se bere z obou stran, které k adrese vedou — z uživatele
     * zařízení i z vlastníka adresy —, stejně jako tam.
     *
     * @return literal-string
     */
    private function whitelisted(): string
    {
        return 'COALESCE((SELECT MIN(CASE WHEN mw.permanent THEN 1 ELSE 2 END)'
            .' FROM members_whitelists mw'
            .' WHERE mw.member_id IN (users.member_id, ip_addresses.member_id)'
            .' AND CURRENT_DATE BETWEEN mw.since AND mw.until), 0) AS whitelisted';
    }

    /**
     * Přerušení členství i s obdobím, které nese jeho poplatek
     * (`Membership_interrupt_Model:118`).
     */
    public function interrupts(Member $member): QueryBuilder
    {
        return DB::table('membership_interrupts')
            ->leftJoin('members_fees', 'members_fees.id', '=', 'membership_interrupts.members_fee_id')
            ->where('membership_interrupts.member_id', $member->id)
            ->orderBy('membership_interrupts.id')
            ->select([
                'membership_interrupts.id',
                'membership_interrupts.comment',
                'membership_interrupts.end_after_interrupt_end',
            ])
            ->selectRaw('members_fees.activation_date AS "from"')
            ->selectRaw('members_fees.deactivation_date AS "to"');
    }
}
