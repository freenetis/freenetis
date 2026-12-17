<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Contact;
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

    /** The catalogue has an `own` variant of each, and the old version never asks it for a contact. */
    #[DataProvider('rights')]
    public function test_a_contact_is_added_changed_and_deleted_by_the_plain_right(string $ability, string $permission): void
    {
        $subject = $ability === 'create' ? Contact::class : Contact::factory()->createOne(['type' => Contact::PHONE]);

        $this->assertTrue($this->userWith($permission)->can($ability, $subject));
        $this->assertFalse($this->userWith($permission.'.own')->can($ability, $subject));
        $this->assertFalse($this->userWith('members.view')->can($ability, $subject));
    }

    /** @return array<string, array{string, string}> */
    public static function rights(): array
    {
        return [
            'create' => ['create', 'users.additional_contacts.new'],
            'update' => ['update', 'users.additional_contacts.edit'],
            'delete' => ['delete', 'users.additional_contacts.delete'],
        ];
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
