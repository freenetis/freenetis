<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Contact;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class ContactPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Email->setting(), true);
        app(Settings::class)->set(Module::Sms->setting(), true);
    }

    /** `own` is a contact of a user of the reader's member. */
    #[DataProvider('rights')]
    public function test_a_contact_is_changed_by_the_right_to_any_or_to_ones_own(string $ability, string $permission): void
    {
        $email = Contact::factory()->createOne(['type' => Contact::EMAIL, 'verify' => false]);
        $own = $this->userWith($permission.'.own');
        $relative = User::factory()->createOne(['member_id' => $own->member_id]);
        $stranger = $this->userWith();

        $this->assertTrue($this->userWith($permission)->can($ability, [$email, $stranger]));
        $this->assertTrue($own->can($ability, [$email, $own]));
        $this->assertTrue($own->can($ability, [$email, $relative]));
        $this->assertFalse($own->can($ability, [$email, $stranger]));
        $this->assertFalse($this->userWith('members.view')->can($ability, [$email, $stranger]));

        $stranger->delete();
        $this->assertFalse($this->userWith($permission)->can($ability, [$email, $stranger]), 'An archived user keeps the contacts as they are.');
    }

    /** A forgotten password is sent to an e-mail, never to a phone. */
    #[DataProvider('rights')]
    public function test_the_email_of_who_may_more_is_not_changed(string $ability, string $permission): void
    {
        $administrator = $this->userWith('aro_groups.aro_group.edit');
        $phone = Contact::factory()->createOne(['type' => Contact::PHONE]);
        $email = Contact::factory()->createOne(['type' => Contact::EMAIL, 'verify' => false]);
        $reader = $this->userWith($permission);

        $this->assertFalse($reader->can($ability, [$email, $administrator]));
        $this->assertSame($ability !== 'verify', $reader->can($ability, [$phone, $administrator]));
    }

    /** @return array<string, array{string, string}> */
    public static function rights(): array
    {
        return [
            'update' => ['update', 'users.additional_contacts.edit'],
            'delete' => ['delete', 'users.additional_contacts.delete'],
        ];
    }

    public function test_only_an_email_that_is_not_confirmed_yet_is_confirmed(): void
    {
        $owner = $this->userWith();
        $reader = $this->userWith('users.additional_contacts.edit');

        foreach ([[Contact::EMAIL, false, true], [Contact::EMAIL, true, false], [Contact::PHONE, false, false]] as [$type, $verified, $may]) {
            $this->assertSame($may, $reader->can('verify', [Contact::factory()->createOne(['type' => $type, 'verify' => $verified]), $owner]));
        }

        $email = Contact::factory()->createOne(['type' => Contact::EMAIL, 'verify' => false]);
        $this->assertFalse($reader->can('verify', [$email, $reader]), 'Nobody confirms an e-mail of their own.');
        $relative = $this->userWith('users.additional_contacts.edit.own');
        $this->assertFalse($relative->can('verify', [$email, User::factory()->createOne(['member_id' => $relative->member_id])]));
        $this->assertFalse($reader->can('verify', [$email, $this->userWith('users.additional_contacts.edit', 'members.view')]), 'Who may more is left to those who may as much.');
    }

    public function test_the_last_contact_is_deleted_by_a_right_of_its_own(): void
    {
        $contact = Contact::factory()->createOne();

        $this->assertTrue($this->userWith('users.additional_contacts_admin_delete.delete')->can('deleteLast', $contact));
        $this->assertFalse($this->userWith('users.additional_contacts.delete')->can('deleteLast', $contact));
    }

    /** Writing to a contact is offered for the kind of contact that can be written to that way. */
    #[DataProvider('kinds')]
    public function test_a_message_is_sent_to_a_contact_of_the_right_kind(string $ability, string $permission, int $kind, Module $module): void
    {
        $sender = $this->userWith($permission);

        foreach ([Contact::EMAIL, Contact::PHONE, Contact::JABBER, Contact::ICQ] as $type) {
            $this->assertSame(
                $type === $kind,
                $sender->can($ability, Contact::factory()->createOne(['type' => $type])),
                "{$ability} to a contact of the kind {$type}",
            );
        }

        $this->assertFalse($this->userWith('members.view')->can($ability, Contact::factory()->createOne(['type' => $kind])));
    }

    /** A reader with the right is told there is no such thing while the module that sends is off. */
    #[DataProvider('kinds')]
    public function test_sending_waits_for_the_module_that_sends(string $ability, string $permission, int $kind, Module $module): void
    {
        $contact = Contact::factory()->createOne(['type' => $kind]);
        $sender = $this->userWith($permission);
        app(Settings::class)->set($module->setting(), false);

        $answer = Gate::forUser($sender)->inspect($ability, $contact);
        $this->assertFalse($answer->allowed());
        $this->assertSame(404, $answer->status());

        $answer = Gate::forUser($this->userWith('members.view'))->inspect($ability, $contact);
        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** A contact of another kind is a plain refusal, so it says nothing about the module. */
    #[DataProvider('kinds')]
    public function test_the_kind_is_answered_before_the_module(string $ability, string $permission, int $kind, Module $module): void
    {
        $other = Contact::factory()->createOne(['type' => Contact::JABBER]);
        app(Settings::class)->set($module->setting(), false);

        $answer = Gate::forUser($this->userWith($permission))->inspect($ability, $other);

        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** @return array<string, array{string, string, int, Module}> */
    public static function kinds(): array
    {
        return [
            'sendEmail' => ['sendEmail', 'email_queues.email_queue.edit', Contact::EMAIL, Module::Email],
            'sendSms' => ['sendSms', 'sms.edit', Contact::PHONE, Module::Sms],
        ];
    }
}
