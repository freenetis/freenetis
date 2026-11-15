<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\AddressDescription;
use App\Domain\Members\Queries\MemberDetail;
use App\Domain\Members\Queries\MemberFinance;
use App\Domain\Members\Queries\MemberSectionRows;
use App\Models\Account;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\StringKeys;
use App\Ui\Page\ModelInstance;
use App\Ui\Page\ModelList;
use Illuminate\Support\Arr;

/**
 * Detail člena bez vnořených výpisů — `Members_Controller::show`.
 *
 * Čtyři věci posílá prázdné a každá má svůj důvod:
 *
 * * **pravidelný příspěvek a datum vypršení** jsou výpočet nad poplatky
 *   a odečty, ne čtení; port financí je fáze 5 (`MemberFinance`),
 * * **provoz** (`traffic_*`) patří modulu `ulogd`, který se zahazuje
 *   (kapitola 8), takže `traffic_enabled` je nepravda — stejně jako ve
 *   staré verzi s vypnutým modulem,
 * * **samoregistrace** se zahazuje taky (O5), takže její přepínač
 *   v `settings` je nepravda,
 * * **záznam o poslední změně** (`action_logs`) čte doménu logů, která
 *   portovaná není.
 */
final readonly class MemberPage
{
    public function __construct(
        private MemberDetail $detail,
        private MemberFinance $finance,
        private MemberSectionRows $rows,
        private AddressDescription $addresses,
        private MemberPageLinks $links,
        private MemberRights $rights,
        private Modules $modules,
    ) {}

    /** @return array<string, mixed> */
    public function of(User $viewer, Member $member, string $locale, ?User $owner): array
    {
        // Kreditní účet se dohledá bez ohledu na modul financí: visí na něm
        // dvě různé otázky. Blok financí ho ukazuje, a ten se s vypnutým
        // modulem neptá vůbec — ale dluh bývalého člena, podle kterého se
        // nabízí převod členství, čte stará verze přímo z účtu
        // (`Member_Model::get_balance()`), na modul se neohlíží. Jedna
        // hodnota pro obojí by s vypnutým modulem nabídla převod i dlužníkovi.
        $credit = $member->id === Member::ASSOCIATION ? null : $this->finance->creditAccount($member);
        $account = $this->modules->enabled(Module::Finance) ? $credit : null;
        $flags = $this->detail->interrupts($member);
        $transferFrom = $this->detail->transferFrom($member);

        return [
            ...$this->heading($member, $flags, $locale, $viewer),
            ...$this->people($viewer, $member, $owner),
            'contacts' => new ModelList('Contact_Model_Iterator', $this->contactsOf($owner, $locale)),
            ...$this->money($member, $account),
            ...$this->places($member),
            'membership_transfer_from_member' => $this->wrapped($transferFrom),
            'membership_transfer_to_member' => $this->wrapped($this->detail->transferTo($member)),
            'member_links' => $this->links->forMember($viewer, $member, $credit, $flags, $transferFrom),
            'user_links' => $this->links->forUser($viewer, $member, $owner),
            'acl' => new ModelInstance('stdClass', $this->acl($viewer, $member)),
            'settings' => new ModelInstance('stdClass', ['self_registration_enabled' => false]),
            'traffic_enabled' => false,
            'total_traffic' => null,
            'today_traffic' => null,
            'month_traffic' => null,
            'action_logs' => null,
            'is_association' => $member->id === Member::ASSOCIATION,
        ];
    }

    /**
     * Nadpis: typ, jméno a hvězdičky za stav členství.
     *
     * `I` znamená přerušené členství, `E` že po přerušení má skončit;
     * žadatel, kterého jde přijmout, má v nadpisu ještě poznámku — stará
     * verze ji pro klienta, který čte JSON, přidává do titulku
     * (`members.php:1575`).
     *
     * @param  array{interrupted: bool, ending: bool}  $flags
     * @return array<string, mixed>
     */
    private function heading(Member $member, array $flags, string $locale, User $viewer): array
    {
        $type = $this->detail->typeName($member, $locale);
        $marks = array_values(array_filter([
            $flags['interrupted'] ? __('members.flag_interrupted') : null,
            $flags['ending'] ? __('members.flag_ending') : null,
        ], is_string(...)));

        $title = $marks === []
            ? $type.' '.$member->name
            : $type.' '.$member->name.' ('.implode(' + ', $marks).')';

        // Stará verze se ptá `condition::is_applicant_registration`, což je
        // „přihláška přišla, **nebo** to nastavení samoregistrace
        // nevyžaduje" (`helpers/condition.php:194`). To nastavení je
        // v produkci zapnuté, ale modul samoregistrace se zahazuje
        // (kapitola 8, O5) a s ním i ono, takže zbývá první polovina —
        // stejně jako ve výpisu žadatelů (F4.1).
        $approve = $member->type === Member::APPLICANT
            && (bool) $member->registration
            && $viewer->can('update', $member);

        return [
            'title' => $approve ? $title.' ('.__('members.applicants.approve').')' : $title,
            'type' => $type,
            'member_state_flags' => $marks,
            'can_approve_applicant' => $approve,
        ];
    }

    /** @return array<string, mixed> */
    private function people(User $viewer, Member $member, ?User $owner): array
    {
        $addedBy = $this->detail->addedBy($member);

        return [
            'member' => new ModelInstance('Member_Model', $this->memberFields($viewer, $member)),
            'user' => $owner instanceof User ? new ModelInstance('User_Model', $this->userFields($viewer, $member, $owner)) : null,
            'member_user' => $addedBy instanceof User && $this->mayReach($viewer, $addedBy)
                ? new ModelInstance('User_Model', $this->userFields($viewer, $member, $addedBy))
                : null,
        ];
    }

    /**
     * Na uživatele, který člena zavedl, se právo `own` váže **jeho**
     * členem, ne tím prohlíženým.
     *
     * Stará verze se ptá `acl_check_view('Users_Controller', 'users',
     * $member->user->member_id)` (`members.php:2396`) — tedy na člena toho,
     * kdo záznam zavedl, což je obvykle správce. V kopii produkce zavedl
     * 4544 z 4588 členů někdo od jiného člena, takže čtenář s pouhým
     * `users.view.own` tu podle staré verze nedostane nic; kdyby se ptalo
     * prohlíženým členem, dostal by na své vlastní stránce záznam správce
     * — a s právem `users.application_password.view.own` i jeho **aplikační
     * heslo v čitelné podobě**.
     */
    private function mayReach(User $viewer, User $addedBy): bool
    {
        if ($viewer->can('users.view')) {
            return true;
        }

        return $viewer->member_id === $addedBy->member_id && $viewer->can('users.view.own');
    }

    /**
     * Datum vstupu a odchodu se posílá jen tomu, kdo na ně má právo —
     * stará verze je jinak přepíše na `false` (`members.php:2405`).
     *
     * Pole se berou z `toArray()`, ne z `only()`: `only()` vrací hodnotu
     * po přetypování, tedy `Carbon`, a ten se do JSONu serializuje sám
     * v ISO-8601 — `serializeDate()` ani `date:Y-m-d` se k němu nedostane
     * a v detailu by stálo `2019-03-31T22:00:00.000000Z` místo data.
     *
     * @return array<string, mixed>
     */
    private function memberFields(User $viewer, Member $member): array
    {
        $serialized = StringKeys::of($member->toArray());
        $fields = StringKeys::of(Arr::only($serialized, [
            'id', 'user_id', 'sequence_id', 'sequence_number', 'registration', 'name',
            'address_point_id', 'type', 'external_type', 'organization_identifier',
            'vat_organization_identifier', 'entrance_fee', 'debt_payment_rate',
            'entrance_fee_left', 'entrance_fee_date', 'entrance_form_received',
            'entrance_form_accepted', 'applicant_registration_datetime',
            'applicant_connected_from', 'locked', 'comment',
            'notification_by_redirection', 'notification_by_email', 'notification_by_sms',
        ]));

        $fields['entrance_date'] = $this->rights->may(
            $viewer, $member, 'members.entrance_date.view', 'members.entrance_date.view.own'
        ) ? ($serialized['entrance_date'] ?? null) : false;
        $fields['leaving_date'] = $this->rights->may(
            $viewer, $member, 'members.leaving_date.view', 'members.leaving_date.view.own'
        ) ? ($serialized['leaving_date'] ?? null) : false;

        return $fields;
    }

    /**
     * Uživatel bez hesel, pokud na ně čtenář nemá právo.
     *
     * `password` v odpovědi není nikdy — to je díra, kterou zavřela F4.2.
     * `application_password` leží v databázi v otevřené podobě (nález
     * F1.2), takže ho vidí jen ten, kdo na něj má právo.
     *
     * @return array<string, mixed>
     */
    private function userFields(User $viewer, Member $member, User $user): array
    {
        $serialized = StringKeys::of($user->toArray());
        $fields = StringKeys::of(Arr::only($serialized, [
            'id', 'member_id', 'name', 'middle_name', 'surname', 'pre_title',
            'post_title', 'birthday', 'login', 'type',
        ]));

        if ($this->rights->may($viewer, $member, 'users.application_password.view', 'users.application_password.view.own')) {
            $fields['application_password'] = $user->application_password;
        }

        if ($this->rights->may($viewer, $member, 'users.comment.view', 'users.comment.view.own')) {
            $fields['comment'] = $serialized['comment'] ?? null;
        }

        return $fields;
    }

    /**
     * Kontakty hlavního uživatele jako seznam — stránka je deklaruje
     * vedle jejich výpisu (`interface.ts`), i když je dnes kreslí jen
     * z gridu.
     *
     * @return list<array<string, mixed>>
     */
    private function contactsOf(?User $owner, string $locale): array
    {
        return array_values(array_map(
            static fn (object $row): array => StringKeys::of((array) $row),
            $this->rows->contacts($owner, $locale)->get()->all(),
        ));
    }

    /** @return array<string, mixed> */
    private function money(Member $member, ?Account $account): array
    {
        if (! $account instanceof Account) {
            return [
                'account' => null, 'variable_symbols' => null, 'comments' => '',
                'account_comments' => [], 'entrance_fee_paid' => null,
                'entrance_fee_left' => null, 'fee' => null, 'expiration_info' => null,
            ];
        }

        $paid = $this->finance->entranceFeePaid($account);

        return [
            'account' => new ModelInstance('Account_Model', StringKeys::of(Arr::only($account->toArray(), [
                'id', 'member_id', 'name', 'account_attribute_id', 'balance', 'comments_thread_id',
            ]))),
            'variable_symbols' => $member->id === Member::ASSOCIATION
                ? null
                : new ModelList('Variable_Symbol_Model_Iterator', $this->finance->variableSymbols($account)),
            'comments' => $this->finance->comments($account),
            'account_comments' => $this->finance->commentList($account),
            'entrance_fee_paid' => $paid,
            'entrance_fee_left' => number_format((float) $member->entrance_fee - (float) $paid, 2, '.', ''),
            'fee' => null,
            'expiration_info' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function places(Member $member): array
    {
        $domicile = $this->detail->domicile($member);

        return [
            'address_point_data' => $this->addresses->of($member->addressPoint),
            'domicile_address_point_data' => $this->addresses->of($domicile?->addressPoint),
        ];
    }

    /**
     * Hodnota, kterou si stránka vyzvedává pod `data`.
     *
     * Stará verze posílá objekt zabalený do `_instance` a ručně psaná
     * stránka ho tak i čte (`members/show/[id]/interface.ts`); holé pole
     * by se na ní ztratilo beze slova.
     *
     * @param  array<string, mixed>|null  $value
     */
    private function wrapped(?array $value): ?ModelInstance
    {
        return $value === null ? null : new ModelInstance('stdClass', $value);
    }

    /**
     * Co čtenář na stránce smí.
     *
     * `can_manage_variable_symbols` je jediné místo, kde se nová verze
     * chová **jinak** než stará: ta porovnává `$member->id` se
     * `session('user_id')`, tedy id člena s id uživatele, takže jí větev
     * „na vlastního" vyjde jen náhodou shodou čísel
     * (`members.php:2383`). Tady se porovnává člen s členem, což je to,
     * co tam zjevně mělo stát.
     *
     * @return array<string, bool>
     */
    private function acl(User $viewer, Member $member): array
    {
        return [
            'can_manage_variable_symbols' => $this->rights->may(
                $viewer, $member, 'variable_symbols.view', 'variable_symbols.view.own'
            ),
            'can_view_entrance_date' => $this->rights->may(
                $viewer, $member, 'members.entrance_date.view', 'members.entrance_date.view.own'
            ),
            'can_view_leaving_date' => $this->rights->may(
                $viewer, $member, 'members.leaving_date.view', 'members.leaving_date.view.own'
            ),
            'can_view_membership_transfers' => $this->rights->may(
                $viewer, $member,
                'membership_transfers.membership_transfer.view',
                'membership_transfers.membership_transfer.view.own',
            ),
            'can_view_organization_identifier' => $viewer->can('members.organization_id.view'),
            'can_view_vat_organization_identifier' => $viewer->can('members.vat_organization_identifier.view'),
            'can_add_transfers' => $viewer->can('accounts.transfers.new'),
            'can_add_comment' => $this->rights->may(
                $viewer, $member, 'members.comment.view', 'members.comment.view.own'
            ),
            'can_view_users' => $viewer->can('users.view'),
            'can_view_application_password' => $this->rights->may(
                $viewer, $member, 'users.application_password.view', 'users.application_password.view.own'
            ),
            'can_view_user_comment' => $this->rights->may(
                $viewer, $member, 'users.comment.view', 'users.comment.view.own'
            ),
        ];
    }
}
