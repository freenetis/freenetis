<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use App\Ui\Callbacks\CallbackName;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\RowAction;

/**
 * Pět výpisů, které visí na detailu člena.
 *
 * Deklarace je tu jedna a čte ji dvojí volající: detail, který výpisy
 * zatím posílá v sobě, a endpoint, který načte jeden z nich. Kdyby je
 * každý popisoval po svém, lišily by se sloupce podle toho, odkud se
 * stránka zeptala.
 */
final readonly class MemberSections
{
    /**
     * Nad tolika adresami stará verze aktivaci přesměrování nenabízí
     * (`members.php:1984`) — hromadná akce nad tisícem adres je tam
     * rovnou zakázaná.
     */
    private const int TOO_MANY_TO_REDIRECT = 1000;

    public function __construct(
        private Settings $settings,
        private Modules $modules,
        private MemberRights $rights,
    ) {}

    public function showsTickets(User $viewer): bool
    {
        return $this->modules->enabled(Module::TicketSystem) && $viewer->can('ticket_system.ticket.view');
    }

    public function showsInterrupts(): bool
    {
        return $this->settings->bool('membership_interrupt_enabled');
    }

    public function showsRedirections(): bool
    {
        return $this->settings->bool('redirection_enabled');
    }

    /** Posledních pět tiketů člena; celý výpis je za tlačítkem. */
    public function tickets(User $viewer, Member $member): GridDefinition
    {
        $grid = GridDefinition::for('members-show-tickets-grid', 'members/show/'.$member->id.'/tickets')->unpaged();

        $grid->button('ticket_system/show_by_member/'.$member->id, __('members.tickets.show_all'))
            ->options(['title' => __('members.tickets.show_all'), 'target' => '_blank']);

        if ($viewer->can('ticket_system.ticket.new')) {
            $grid->button('ticket_system/add/'.$member->id.'/1', __('members.tickets.add'))
                ->options(['title' => __('members.tickets.add'), 'class' => 'popup_link']);
        }

        $grid->column('id', __('members.id'))->type(ColumnType::Number);
        $grid->column('state', __('members.tickets.state'))
            ->callback(CallbackName::TicketStateField)
            ->modal('ticket_system/change_ticket_state', 'id', __('members.tickets.change_state'));
        $grid->column('type', __('members.tickets.type'))
            ->callback(CallbackName::TicketTypeField)
            ->reads('type_name');
        $grid->column('comment', __('members.tickets.subject'))
            ->callback(CallbackName::TicketCommentTitle)
            ->reads('title');
        $grid->column('create_date', __('members.tickets.created'))
            ->callback(CallbackName::Datetime, 'user_friendly');
        $grid->column('priority', __('members.tickets.priority'))->callback(CallbackName::TicketPriorityField);

        $this->ticketActions($grid, $viewer);

        return $grid;
    }

    private function ticketActions(GridDefinition $grid, User $viewer): void
    {
        $actions = $grid->actions(__('members.actions'));

        $actions->add((new RowAction('id', __('members.tickets.show'), 'ticket_system/show'))->icon('show'));

        if (! $viewer->can('ticket_system.ticket.edit')) {
            return;
        }

        $actions->add((new RowAction('id', __('members.tickets.edit'), 'ticket_system/edit'))->icon('edit'));
        $actions->add((new RowAction('id', __('members.tickets.add_comment'), 'ticket_system/add_comment'))->icon('new'));
        $actions->add((new RowAction('id', __('members.tickets.change_state'), 'ticket_system/change_ticket_state'))
            ->icon('transfer'));
    }

    public function users(User $viewer, Member $member): GridDefinition
    {
        $grid = GridDefinition::for('members-show-users-grid', 'members/show/'.$member->id.'/users')->unpaged();

        if ($viewer->can('users.new') || ($this->isMainUserOf($viewer, $member) && $viewer->can('users.new.own'))) {
            $grid->button('users/add/'.$member->id, __('members.users.add'));
        }

        $grid->column('id', __('members.id'))->type(ColumnType::Number);
        $grid->column('name', __('users.name'));
        $grid->column('surname', __('users.surname'));
        $grid->column('login', __('users.login'));

        $this->userActions($grid, $viewer, $member);

        return $grid;
    }

    private function userActions(GridDefinition $grid, User $viewer, Member $member): void
    {
        $actions = $grid->actions(__('members.actions'));
        $own = $this->rights->isOwn($viewer, $member);

        if ($viewer->can('users.view') || ($own && $viewer->can('users.view.own'))) {
            $actions->add((new RowAction('id', __('users.show'), 'users/show'))->icon('show'));
        }

        if ($viewer->can('users.edit') || ($this->isMainUserOf($viewer, $member) && $viewer->can('users.edit.own'))) {
            $actions->add((new RowAction('id', __('members.users.edit'), 'users/edit'))->icon('edit'));
        }

        if ($viewer->can('users.delete') || ($own && $viewer->can('users.delete.own'))) {
            $actions->add((new RowAction('id', __('members.users.delete'), 'users/delete'))->icon('delete'));
        }

        if ($viewer->can('devices.view') || ($own && $viewer->can('devices.view.own'))) {
            $actions->add((new RowAction('id', __('users.show_devices'), 'devices/show_by_user'))->icon('devices'));
        }

        if ($this->modules->enabled(Module::Works)
            && ($viewer->can('works.work.edit') || ($own && $viewer->can('works.work.edit.own')))) {
            $actions->add((new RowAction('id', __('users.show_works'), 'works/show_by_user'))->icon('work'));
        }
    }

    public function contacts(User $viewer, Member $member, ?User $owner): GridDefinition
    {
        $grid = GridDefinition::for('members-show-contacts-grid', 'members/show/'.$member->id.'/contacts')->unpaged();

        $grid->column('id', __('members.id'))->type(ColumnType::Number);
        $grid->column('type_name', __('members.contacts.type'));
        $grid->column('value', __('members.contacts.value'));
        $grid->column('comment', __('members.comment'));

        $this->contactActions($grid, $viewer, $owner);

        return $grid;
    }

    private function contactActions(GridDefinition $grid, User $viewer, ?User $owner): void
    {
        $actions = $grid->actions(__('members.actions'));
        $of = $owner->id ?? 0;

        // Akci „upravit komentář" stará verze podmiňuje AXO
        // `User_contacts_Controller` × `comments`, které v katalogu není
        // ani jako dokumentované, ani jako udělené (`docs/permissions`),
        // takže ho nemá nikdo a akce se nevykreslí. Proto tu není.

        if ($this->modules->enabled(Module::Email) && $viewer->can('email_queues.email_queue.edit')) {
            $actions->add((new RowAction('id', __('members.contacts.write_email'), 'email/send'))
                ->icon('write_email')
                ->when(static fn (array $row): bool => ($row['type'] ?? null) === Contact::EMAIL));
        }

        if ($this->modules->enabled(Module::Sms) && $viewer->can('sms.edit')) {
            $actions->add((new RowAction('value', __('members.contacts.send_sms'), 'sms/send'))
                ->icon('send_sms')
                ->when(static fn (array $row): bool => ($row['type'] ?? null) === Contact::PHONE));
        }

        if ($viewer->can('users.additional_contacts.edit')) {
            $actions->add((new RowAction('id', __('members.contacts.edit'), 'contacts/edit/'.$of))->icon('edit'));
        }

        if ($viewer->can('users.additional_contacts.delete')) {
            $actions->add((new RowAction('id', __('members.contacts.delete'), 'contacts/delete/'.$of))->icon('delete'));
        }
    }

    public function interrupts(User $viewer, Member $member): GridDefinition
    {
        $target = 'members/show/'.$member->id.'/membership_interrupts';
        $grid = GridDefinition::for('members-show-interrupts-grid', $target)->unpaged();

        // `own` větev, kterou stará verze u přerušení členství má, je
        // mrtvá: v produkci je udělené jen `view_own`, `new_own` ani
        // `edit_own` nemá nikdo.
        if ($viewer->can('members.membership_interrupts.new')) {
            $grid->button('membership_interrupts/add/'.$member->id, __('members.interrupts.add'))
                ->options(['title' => __('members.interrupts.add'), 'class' => 'popup_link']);
        }

        $grid->column('id', __('members.id'))->type(ColumnType::Number);
        $grid->column('from', __('members.interrupts.from'))->type(ColumnType::Date);
        $grid->column('to', __('members.interrupts.to'))->type(ColumnType::Date);
        $grid->column('end_after_interrupt_end', __('members.interrupts.ends_membership'))
            ->css('center')
            ->type(ColumnType::Boolean)
            ->callback(CallbackName::Boolean);
        $grid->column('comment', __('members.comment'));

        $actions = $grid->actions(__('members.actions'));

        if ($viewer->can('members.membership_interrupts.edit')) {
            $actions->add((new RowAction('id', __('members.interrupts.edit'), 'membership_interrupts/edit'))->icon('edit'));
        }

        if ($viewer->can('members.membership_interrupts.delete')) {
            $actions->add((new RowAction('id', __('members.interrupts.delete'), 'membership_interrupts/delete'))
                ->icon('delete'));
        }

        return $grid;
    }

    public function redirections(User $viewer, Member $member, int $addresses = 0): GridDefinition
    {
        $target = 'members/show/'.$member->id.'/redirections';
        $grid = GridDefinition::for('members-show-redirections-grid', $target)->defaultSort('ip_address');

        if ($viewer->can('redirect.new') && $addresses < self::TOO_MANY_TO_REDIRECT) {
            $grid->button('redirect/activate_to_member/'.$member->id, __('members.redirections.activate'))
                ->help(__('members.redirections.activate_help'));
        }

        // `ip_address_field` z řádku skládá odkaz na adresu, takže
        // potřebuje její `id`; bez `reads()` by se do řádku dostalo jen
        // díky sloupci s náhledem, který je za jiným právem.
        $grid->column('ip_address', __('members.redirections.ip_address'))
            ->orderable()
            ->type(ColumnType::NetworkAddress)
            ->callback(CallbackName::IpAddressField)
            ->reads('ip_address_id');
        $grid->column('whitelisted', __('members.whitelist'))
            ->orderable()
            ->type(ColumnType::SelectNumber)
            ->help(__('members.redirections.whitelist_help'))
            ->callback(CallbackName::WhitelistedField);
        $grid->column('message', __('members.redirections.activated'))
            ->orderable()
            ->help(__('members.redirections.activated_help'))
            ->callback(CallbackName::MessageField)
            ->reads('type', 'message_id', 'active_redir_datetime');

        $this->redirectionColumns($grid, $viewer);

        return $grid;
    }

    private function redirectionColumns(GridDefinition $grid, User $viewer): void
    {
        if ($viewer->can('messages.member.view')) {
            $grid->column('ip_address_id', __('members.redirections.preview'))
                ->help(__('members.redirections.preview_help'))
                ->callback(CallbackName::RedirectionPreviewField);
        }

        if ($viewer->can('redirect.delete')) {
            $grid->column('member_id', __('members.redirections.cancel'))
                ->callback(CallbackName::CancelRedirectionOfMember)
                ->reads('message_id', 'ip_address_id');
        }
    }

    /**
     * Hlavní uživatel člena smí u svého člena víc než cizí čtenář.
     *
     * Stará verze chce obojí — právo `own` **a** aby ten, kdo se dívá, byl
     * hlavní uživatel (`session('user_type') == MAIN_USER`) — jen na
     * **dvou** místech: u tlačítka „přidat uživatele" (`members.php:1762`)
     * a u akce „upravit" (`:1851`). U zobrazení, smazání, zařízení a prací
     * se ptá jen právem s id člena (`:1838`, `:1857`, `:1864`, `:1877`),
     * takže tam stačí `MemberRights::isOwn()` — vedlejší uživatel
     * s právem `own` o ně přijít nesmí.
     */
    private function isMainUserOf(User $viewer, Member $member): bool
    {
        return $viewer->member_id === $member->id && $viewer->type === UserKind::MainUser;
    }
}
