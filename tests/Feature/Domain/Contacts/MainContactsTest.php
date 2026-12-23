<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Contacts;

use App\Domain\Contacts\Queries\MainContacts;
use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What a member is reached by: the oldest contact of the main user, else of the others. */
class MainContactsTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::factory()->createOne();
    }

    public function test_the_oldest_of_the_main_user_is_shown_and_the_rest_counted(): void
    {
        $other = $this->user(UserKind::Other);
        $this->contact($other, Contact::PHONE, '600000000');
        $main = $this->user(UserKind::MainUser);
        $this->contact($main, Contact::PHONE, '');
        $phone = $this->contact($main, Contact::PHONE, '777123456');
        $email = $this->contact($main, Contact::EMAIL, 'jan@example.cz');
        $this->contact($main, Contact::PHONE, '777000000');
        $this->contact($main, Contact::ICQ, '12345');

        $reached = app(MainContacts::class)->of($this->member);

        $this->assertSame([$phone->id, $email->id, 2], [$reached->phone?->id, $reached->email?->id, $reached->others]);
    }

    public function test_another_user_steps_in_for_what_the_main_one_has_not(): void
    {
        $email = $this->contact($this->user(UserKind::MainUser), Contact::EMAIL, 'jan@example.cz');
        $phone = $this->contact($this->user(UserKind::Other), Contact::PHONE, '600000000');

        $reached = app(MainContacts::class)->of($this->member);

        $this->assertSame([$phone->id, $email->id, 0], [$reached->phone?->id, $reached->email?->id, $reached->others]);
    }

    public function test_an_archived_user_is_asked_only_of_an_archived_member(): void
    {
        $main = $this->user(UserKind::MainUser);
        $phone = $this->contact($main, Contact::PHONE, '777123456');
        $main->delete();

        $this->assertNotInstanceOf(Contact::class, app(MainContacts::class)->of($this->member)->phone);

        $this->member->delete();
        $reached = app(MainContacts::class)->of($this->member);
        $this->assertSame($phone->id, $reached->phone?->id);
    }

    private function user(UserKind $kind): User
    {
        return User::factory()->createOne(['member_id' => $this->member->id, 'type' => $kind]);
    }

    private function contact(User $user, int $type, string $value): Contact
    {
        $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);
        $user->contacts()->attach($contact);

        return $contact;
    }
}
