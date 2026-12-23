<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\Contact;
use App\Models\Country;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Member;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/contacts`, the contacts of a member, which
 * are those of their main user.
 */
class MemberContactControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith())->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->read('/app/v1/members/9999/contacts')->assertNotFound();
    }

    public function test_a_member_with_no_main_user_has_no_contacts(): void
    {
        $member = Member::factory()->createOne();
        $this->contactOf(User::factory()->createOne(), Contact::PHONE, '777111222');

        $this->read('/app/v1/members/'.$member->id.'/contacts')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_contacts_of_another_user_of_the_member_are_not_listed(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $this->contactOf($owner, Contact::PHONE, '777111222');
        $this->contactOf(
            User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::Other]),
            Contact::PHONE,
            '608999888',
        );

        $answer = $this->read('/app/v1/members/'.$member->id.'/contacts');

        $this->assertSame(['777111222'], $this->column($answer, 'value'));
    }

    /** The kind first, then the value as stored: the prefix of a number is not what it sorts by. */
    public function test_it_orders_by_the_kind_and_then_the_stored_value(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $this->contactOf($owner, Contact::PHONE, '777222111', '+1');
        $this->contactOf($owner, Contact::EMAIL, 'b@example.com');
        $this->contactOf($owner, Contact::PHONE, '777111222', '+420');
        $this->contactOf($owner, Contact::EMAIL, 'a@example.com');

        $answer = $this->read('/app/v1/members/'.$member->id.'/contacts')
            ->assertJsonPath('meta.default_sort', ['type_name', 'value', 'id']);

        $this->assertSame(
            ['a@example.com', 'b@example.com', '777111222', '777222111'],
            $this->column($answer, 'value'),
        );
    }

    /** @param  list<string>  $expected */
    #[DataProvider('sorts')]
    public function test_it_sorts_by_every_column_that_says_it_may_be_sorted(string $sort, array $expected): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $this->contactOf($owner, Contact::PHONE, '608');
        $this->contactOf($owner, Contact::EMAIL, 'z@example.com');
        $this->contactOf($owner, Contact::JABBER, 'a@jabber.example');

        $answer = $this->read('/app/v1/members/'.$member->id.'/contacts', 'sort='.$sort);

        $this->assertSame($expected, $this->column($answer, 'value'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function sorts(): array
    {
        return [
            'id' => ['id', ['608', 'z@example.com', 'a@jabber.example']],
            'id descending' => ['-id', ['a@jabber.example', 'z@example.com', '608']],
            'value' => ['value', ['608', 'a@jabber.example', 'z@example.com']],
            'value descending' => ['-value', ['z@example.com', 'a@jabber.example', '608']],
            // The kind is a translated text, so it is ordered by the id of the kind it stands for.
            'kind' => ['type_name', ['a@jabber.example', 'z@example.com', '608']],
            'kind descending' => ['-type_name', ['608', 'z@example.com', 'a@jabber.example']],
        ];
    }

    public function test_the_note_is_shown_but_not_sorted_by(): void
    {
        $this->read($this->listingWith(1), 'sort=comment')->assertStatus(400);
    }

    public function test_it_searches_the_value(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $this->contactOf($owner, Contact::PHONE, '777111222');
        $this->contactOf($owner, Contact::PHONE, '608999888');
        $this->contactOf($owner, Contact::EMAIL, 'Jan@Example.com');

        $uri = '/app/v1/members/'.$member->id.'/contacts';

        $this->assertSame(['608999888'], $this->column($this->read($uri, 'filter[search]=608'), 'value'));
        $this->assertSame(['Jan@Example.com'], $this->column($this->read($uri, 'filter[search]=jan@example'), 'value'));
    }

    public function test_it_describes_its_columns(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=cs')
            ->assertJsonPath('meta.key', 'members.contacts')
            ->assertJsonPath('meta.filters', [])
            ->assertJsonPath('meta.summary', [])
            ->assertJsonPath('meta.mobile', [
                'title' => 'value', 'identifier' => 'id', 'badges' => [], 'lines' => ['type_name', 'verify', 'comment'],
            ]);

        $this->assertSame([
            ['name' => 'id', 'label' => 'ID', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'type_name', 'label' => 'Druh', 'type' => 'text', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true],
            ['name' => 'value', 'label' => 'Hodnota', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false],
            ['name' => 'verify', 'label' => 'Ověřený', 'type' => 'boolean', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true],
            ['name' => 'comment', 'label' => 'Poznámka', 'type' => 'text', 'sortable' => false, 'searchable' => false, 'visible' => true, 'hideable' => true],
        ], $answer->json('meta.columns'));
    }

    public function test_it_labels_its_columns_in_english_too(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=en');

        $this->assertSame(
            ['ID', 'Kind', 'Value', 'Verified', 'Note'],
            array_column((array) $answer->json('meta.columns'), 'label'),
        );
    }

    public function test_the_country_code_travels_beside_the_number(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $this->contactOf($owner, Contact::PHONE, '777111222', '+420');

        $this->read('/app/v1/members/'.$member->id.'/contacts')
            ->assertJsonPath('data.0.value', '777111222')
            ->assertJsonPath('data.0.country_code', '+420');
    }

    public function test_it_names_the_kind_of_contact_in_the_readers_language(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $type = EnumType::factory()->createOne(['value' => 'Phone']);
        Translation::factory()->createOne([
            'original_term' => 'Phone',
            'translated_term' => 'Telefon',
            'lang' => 'cs',
        ]);
        $this->contactOf($owner, (int) $type->id, '777111222');

        $this->read('/app/v1/members/'.$member->id.'/contacts', 'lang=cs')
            ->assertJsonPath('data.0.type', $type->id)
            ->assertJsonPath('data.0.type_name', 'Telefon');
    }

    public function test_the_note_beside_a_contact_comes_from_the_pivot(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $this->contactOf($owner, Contact::PHONE, '777111222', null, 'volat večer');

        $this->read('/app/v1/members/'.$member->id.'/contacts')->assertJsonPath('data.0.comment', 'volat večer');
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        [$member, $owner] = $this->memberWithOwner();
        $type = EnumType::factory()->createOne(['value' => 'Phone']);
        $this->contactOf($owner, (int) $type->id, '777111222', '+420', 'volat večer');
        $this->contactOf($owner, Contact::EMAIL, 'jan@example.com');

        $answer = $this->read('/app/v1/members/'.$member->id.'/contacts')->assertJsonCount(2, 'data');

        ContractSchema::assertMatches('app/memberContacts', $answer->getContent());
    }

    protected function listingWith(int $rows): string
    {
        [$member, $owner] = $this->memberWithOwner();

        foreach (range(1, $rows) as $index) {
            $this->contactOf($owner, $this->translatedType('Contact type '.$index), '777'.$index, '+420');
        }

        return '/app/v1/members/'.$member->id.'/contacts';
    }

    protected function listingReader(): User
    {
        return $this->userWith('members.view');
    }

    protected function queryCeiling(): int
    {
        return 11;
    }

    /** A type of its own for each row, so a translation read row by row would show in the number of queries. */
    private function translatedType(string $value): int
    {
        Translation::factory()->createOne(['original_term' => $value, 'translated_term' => $value.' česky', 'lang' => 'cs']);

        return (int) EnumType::factory()->createOne(['value' => $value])->id;
    }

    /** @return array{Member, User} */
    private function memberWithOwner(): array
    {
        $member = Member::factory()->createOne();

        return [$member, User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser])];
    }

    private function contactOf(
        User $user,
        int $type,
        string $value,
        ?string $countryCode = null,
        ?string $comment = null,
    ): void {
        $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);

        DB::table('users_contacts')->insert([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'mail_redirection' => false,
            'comment' => $comment,
        ]);

        if ($countryCode === null) {
            return;
        }

        DB::table('contacts_countries')->insert([
            'contact_id' => $contact->id,
            'country_id' => Country::factory()->createOne(['country_code' => $countryCode])->id,
        ]);
    }
}
