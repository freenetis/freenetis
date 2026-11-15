<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Models\Account;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use App\Ui\Page\PageLinks;

/**
 * Odkazy u detailu člena — zvlášť pro člena a zvlášť pro jeho hlavního
 * uživatele, jak je stará verze staví v `Members_Controller::show`.
 *
 * Co tu není, a proč: **odeslání do zařízení** patří modulu `mobile_app`,
 * který se zahazuje (kapitola 8), a **mazání bývalého člena** se
 * nenabízí, protože podmínka staré verze je nedosažitelná — totéž
 * zjištění jako u výpisu členů (F4.1).
 */
final readonly class MemberPageLinks
{
    public function __construct(
        private Settings $settings,
        private Modules $modules,
        private MemberRights $rights,
    ) {}

    /**
     * @param  array{interrupted: bool, ending: bool}  $flags
     * @param  array{id: int, member_id: int, member_name: string}|null  $transferFrom
     * @return list<array{title: string, url: string, attributes: array{class: string}|null}>
     */
    public function forMember(
        User $viewer,
        Member $member,
        ?Account $credit,
        array $flags,
        ?array $transferFrom,
    ): array {
        $links = PageLinks::start();
        $former = $member->type === Member::FORMER;

        if (! $former) {
            $links->link(__('members.links.edit'), 'members/edit/'.$member->id, $viewer->can('update', $member));
        }

        $this->financeLinks($links, $viewer, $member, $credit);

        if ($member->id !== Member::ASSOCIATION) {
            $this->memberOnlyLinks($links, $viewer, $member, $former);
            $this->membershipLinks($links, $viewer, $member, $credit, $flags, $transferFrom);
        }

        return $links->toList();
    }

    /** Účet se tu ukazuje, takže s vypnutým modulem financí se neukáže nic. */
    private function financeLinks(PageLinks $links, User $viewer, Member $member, ?Account $credit): void
    {
        if (! $this->modules->enabled(Module::Finance)) {
            return;
        }

        if ($credit instanceof Account && $member->id !== Member::ASSOCIATION) {
            $links->link(
                __('members.show_transfers'),
                'transfers/show_by_account/'.$credit->id,
                $this->rights->may($viewer, $member, 'accounts.transfers.view', 'accounts.transfers.view.own'),
            );
        }

        $links->link(
            __('members.links.tariffs'),
            'members_fees/show_by_member/'.$member->id,
            $this->rights->may($viewer, $member, 'members.fees.view', 'members.fees.view.own'),
        );
    }

    private function memberOnlyLinks(PageLinks $links, User $viewer, Member $member, bool $former): void
    {
        if (! $former) {
            $links->link(
                __('members.links.allowed_subnets'),
                'allowed_subnets/show_by_member/'.$member->id,
                $this->modules->enabled(Module::AllowedSubnets) && $this->rights->may(
                    $viewer, $member, 'allowed_subnets.allowed_subnet.view', 'allowed_subnets.allowed_subnet.view.own'
                ),
            );
        }

        // Tyhle dva odkazy se na `own` neptají: stará verze u nich id člena
        // nepředává (`acl_check_new('Notifications_Controller', 'member')`
        // a `acl_check_view('Members_whitelists_Controller', 'whitelist')`,
        // `members.php:2109` a `:2117`), takže `own` právo je neodemkne ani
        // na vlastní stránce. Jedna produkční skupina `whitelist_view_own`
        // udělené má, a odkaz přesto nevidí.
        if ($this->modules->enabled(Module::Notification)) {
            $links->link(
                __('members.notifications'),
                'notifications/member/'.$member->id,
                $viewer->can('notifications.member.new'),
            );
            $links->link(
                __('members.links.whitelists'),
                'members_whitelists/show_by_member/'.$member->id,
                $viewer->can('members_whitelists.whitelist.view'),
            );
        }

        $this->exportLinks($links, $viewer, $member);
    }

    private function exportLinks(PageLinks $links, User $viewer, Member $member): void
    {
        $links->link(__('members.export_contacts'), 'export/vcard/'.$member->id, $viewer->can('members.view'));
        $links->link(
            __('members.links.registration_export'),
            'members/registration_export/'.$member->id,
            $this->rights->may(
                $viewer, $member, 'members.registration_export.view', 'members.registration_export.view.own'
            ),
        );

        // `members.notification_settings.edit.own` v katalogu není, takže
        // se tu `own` větev nepíše — nemá ji komu dát.
        $links->link(
            __('members.links.settings'),
            'members/settings/'.$member->id,
            $viewer->can('members.notification_settings.edit'),
        );
    }

    /**
     * @param  array{interrupted: bool, ending: bool}  $flags
     * @param  array{id: int, member_id: int, member_name: string}|null  $transferFrom
     */
    private function membershipLinks(
        PageLinks $links,
        User $viewer,
        Member $member,
        ?Account $credit,
        array $flags,
        ?array $transferFrom,
    ): void {
        if ($member->type === Member::APPLICANT) {
            return;
        }

        if ($member->type !== Member::FORMER) {
            $links->link(
                __('members.links.end_membership'),
                'members/end_membership/'.$member->id,
                $viewer->can('members.edit') && ! $flags['ending'],
            );

            return;
        }

        $links->link(
            __('members.links.restore_membership'),
            'members/restore_membership/'.$member->id,
            $viewer->can('members.edit'),
        );

        if ($this->withoutDebt($credit)) {
            $this->transferLinks($links, $viewer, $member, $transferFrom);
        }
    }

    /**
     * Člen bez dluhu — a člen bez účtu je taky bez dluhu.
     *
     * `Member_Model::get_balance()` vrátí zůstatek kreditního účtu, a
     * když žádný není, **nulu** (`models/member.php:1546`); `0 >= 0`
     * projde, takže bývalý člen bez účtu převod členství nabídnout smí.
     *
     * Účet sem proto chodí dohledaný bez ohledu na modul financí: kdyby
     * ho vypnutý modul schoval, vypadal by dlužník jako člen bez účtu
     * a převod by se mu nabídl. Stará verze se na modul u téhle otázky
     * neptá.
     */
    private function withoutDebt(?Account $credit): bool
    {
        return ! $credit instanceof Account || (float) $credit->balance >= 0.0;
    }

    /**
     * Převod členství nabídne jen bývalý člen **bez dluhu** — stará verze
     * se ptá na zůstatek jeho kreditního účtu
     * (`$member->get_balance() >= 0`, `members.php:2200`).
     *
     * @param  array{id: int, member_id: int, member_name: string}|null  $transferFrom
     */
    private function transferLinks(PageLinks $links, User $viewer, Member $member, ?array $transferFrom): void
    {
        if ($transferFrom === null) {
            $links->link(
                __('members.links.add_transfer'),
                'membership_transfers/add/'.$member->id,
                $this->rights->may(
                    $viewer, $member,
                    'membership_transfers.membership_transfer.new',
                    'membership_transfers.membership_transfer.new.own',
                ),
            );

            return;
        }

        $links->link(
            __('members.links.edit_transfer'),
            'membership_transfers/edit/'.$transferFrom['id'],
            $this->rights->may(
                $viewer, $member,
                'membership_transfers.membership_transfer.edit',
                'membership_transfers.membership_transfer.edit.own',
            ),
        );
        $links->deleteLink(
            __('members.links.delete_transfer'),
            'membership_transfers/delete/'.$transferFrom['id'],
            $this->rights->may(
                $viewer, $member,
                'membership_transfers.membership_transfer.delete',
                'membership_transfers.membership_transfer.delete.own',
            ),
        );
    }

    /** @return list<array{title: string, url: string, attributes: array{class: string}|null}> */
    public function forUser(User $viewer, Member $member, ?User $owner): array
    {
        if (! $owner instanceof User) {
            return [];
        }

        $links = PageLinks::start();
        $former = $member->type === Member::FORMER;

        $links->link(
            __('members.links.show'),
            'users/show/'.$owner->id,
            $this->rights->may($viewer, $member, 'users.view', 'users.view.own'),
        );
        $links->link(
            __('members.links.edit'),
            'users/edit/'.$owner->id,
            ! $former && $this->rights->may($viewer, $member, 'users.edit', 'users.edit.own'),
        );

        if ($viewer->id === $owner->id) {
            $links->link(__('members.links.favourites'), 'user_favourite_pages/show_all');
        }

        $this->networkLinks($links, $viewer, $member, $owner);
        $this->workLinks($links, $viewer, $member, $owner);
        $this->passwordLinks($links, $viewer, $member, $owner, $former);

        return $links->toList();
    }

    private function networkLinks(PageLinks $links, User $viewer, Member $member, User $owner): void
    {
        $links->link(
            __('users.show_devices'),
            'devices/show_by_user/'.$owner->id,
            $this->settings->bool('networks_enabled')
                && $this->rights->may($viewer, $member, 'devices.view', 'devices.view.own'),
        );
        $links->link(
            __('members.links.connection_requests'),
            'connection_requests/show_by_member/'.$member->id,
            $this->modules->enabled(Module::ConnectionRequest) && $this->rights->may(
                $viewer, $member, 'connection_requests.request.view', 'connection_requests.request.view.own'
            ),
        );
    }

    private function workLinks(PageLinks $links, User $viewer, Member $member, User $owner): void
    {
        if ($member->id === Member::ASSOCIATION || ! $this->modules->enabled(Module::Approval)) {
            return;
        }

        $works = $this->modules->enabled(Module::Works)
            && $this->rights->may($viewer, $member, 'works.work.view', 'works.work.view.own');

        $links->link(__('users.show_works'), 'works/show_by_user/'.$owner->id, $works);
        $links->link(__('members.links.work_reports'), 'work_reports/show_by_user/'.$owner->id, $works);
        $links->link(
            __('members.links.requests'),
            'requests/show_by_user/'.$owner->id,
            $this->rights->may($viewer, $member, 'requests.request.view', 'requests.request.view.own'),
        );
    }

    /**
     * Změna hesla cizího správce tu zatím pojistku nemá.
     *
     * Stará verze odkaz skryje, když je cílový uživatel ve skupině
     * ADMINS a není to ten, kdo se dívá (`members.php:2322`); skupiny
     * ARO se převádějí na role spatie a `users/change_password` se
     * portuje v F4.6, takže se ta podmínka napíše tam, kde ji bude mít
     * i sama akce. Do té doby je to odkaz na nic.
     */
    private function passwordLinks(PageLinks $links, User $viewer, Member $member, User $owner, bool $former): void
    {
        if ($former) {
            return;
        }

        $links->link(
            __('members.links.change_password'),
            'users/change_password/'.$owner->id,
            $this->rights->may($viewer, $member, 'users.password.edit', 'users.password.edit.own'),
        );
        $links->link(
            __('members.links.change_application_password'),
            'users/change_application_password/'.$owner->id,
            $this->rights->may(
                $viewer, $member, 'users.application_password.edit', 'users.application_password.edit.own'
            ),
        );
    }
}
