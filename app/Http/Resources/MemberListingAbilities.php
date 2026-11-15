<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;

/**
 * What a reader may do with the rows of a member's listings.
 *
 * The old version hangs these on the grid itself — a button above it and a
 * column of icons beside every row, each behind a permission and some
 * behind a module (`members.php:1600-2030`). A listing that answers with
 * rows cannot carry links, so what travels is the decision, in the
 * listing's own `meta.abilities`, and the page writes the addresses.
 *
 * Whether a row qualifies is not here: the old version asks that of the
 * row alone — a contact is a phone, a contact is an e-mail — and so the
 * page can ask it of the row it is drawing.
 *
 * Nothing here costs a query; the reader's permissions are loaded once per
 * request.
 */
final readonly class MemberListingAbilities
{
    public function __construct(private Modules $modules) {}

    /**
     * The users of a member.
     *
     * Adding and editing are asked twice by the old version: the plain
     * right, or the right over one's own member **and** the reader is a
     * main user (`members.php:1759`, `:1842`). The second half is why the
     * reader's own kind is part of the question.
     *
     * @return array<string, bool>
     */
    public function users(User $reader, Member $member): array
    {
        $isMainUser = $reader->type === UserKind::MainUser;

        return [
            'add' => $reader->can('users.new')
                || ($isMainUser && $reader->can('createUsers', $member)),
            'view' => $reader->can('viewUsers', $member),
            'edit' => $reader->can('users.edit')
                || ($isMainUser && $reader->can('editUsers', $member)),
            'delete' => $reader->can('deleteUsers', $member),
            // The old version's row action asks for no module here, while
            // the link to the same place above the page asks for networks
            // (`members.php:2287`). One destination, one answer.
            'view_devices' => $this->modules->enabled(Module::Networks)
                && $reader->can('viewDevices', $member),
            'view_works' => $this->modules->enabled(Module::Works)
                && $reader->can('editWorks', $member),
        ];
    }

    /**
     * The contacts of a member's main user.
     *
     * Editing the note a user wrote beside a contact is not here. The old
     * version offers it behind `User_contacts_Controller` × `comments`
     * (`members.php:1787`), and that pair is in neither `axo_doc.xml` nor
     * the production catalogue — no such object means no rule can grant
     * it, so the action never appears and there is nothing to port.
     *
     * @return array<string, bool>
     */
    public function contacts(User $reader): array
    {
        return [
            // Ungated in the old version, which hands every reader a link
            // that the form behind it then refuses
            // (`views/members/show.php:380`).
            'add' => $reader->can('users.additional_contacts.new'),
            'edit' => $reader->can('users.additional_contacts.edit'),
            'delete' => $reader->can('users.additional_contacts.delete'),
            'send_email' => $this->modules->enabled(Module::Email)
                && $reader->can('email_queues.email_queue.edit'),
            'send_sms' => $this->modules->enabled(Module::Sms) && $reader->can('sms.edit'),
        ];
    }

    /**
     * The tickets of a member.
     *
     * One right stands behind editing a ticket, adding a comment to it and
     * changing its state, because that is the one the old version asks
     * (`members.php:1650-1670`).
     *
     * @return array<string, bool>
     */
    public function tickets(User $reader): array
    {
        return [
            'add' => $reader->can('ticket_system.ticket.new'),
            'edit' => $reader->can('ticket_system.ticket.edit'),
        ];
    }

    /** @return array<string, bool> */
    public function interrupts(User $reader, Member $member): array
    {
        return [
            'add' => $reader->can('newMembershipInterrupt', $member),
            'edit' => $reader->can('editMembershipInterrupt', $member),
            // Asked without the member by the old version
            // (`members.php:1927`), so an `own` right does not unlock it.
            'delete' => $reader->can('members.membership_interrupts.delete'),
        ];
    }

    /**
     * The addresses of a member and the redirections on them.
     *
     * Over the limit the old version does not offer the bulk activation at
     * all (`members.php:1984`), which is a statement about how many
     * addresses the member has — the listing answers it, not this.
     *
     * @return array<string, bool>
     */
    public function ipAddresses(User $reader, bool $belowRedirectLimit): array
    {
        return [
            'activate_redirection' => $belowRedirectLimit && $reader->can('redirect.new'),
            'cancel_redirection' => $reader->can('redirect.delete'),
            'preview_redirection' => $reader->can('messages.member.view'),
        ];
    }
}
