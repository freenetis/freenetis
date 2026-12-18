<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/users`, the users of one member.
 */
class MemberUserControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith())->assertForbidden();
    }

    public function test_a_reader_with_the_own_right_reads_only_their_own_member(): void
    {
        $reader = $this->userWith('members.view.own');

        $this->read('/app/v1/members/'.$reader->member_id.'/users', reader: $reader)->assertOk();
        $this->read($this->listingWith(1), reader: $reader)->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->read('/app/v1/members/9999/users')->assertNotFound();
    }

    public function test_it_lists_the_users_of_that_member_and_nobody_else(): void
    {
        $uri = $this->listingWith(3);
        User::factory()->createOne(['surname' => 'Cizí']);

        $answer = $this->read($uri)->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 3);

        $this->assertSame(['Uživatel01', 'Uživatel02', 'Uživatel03'], $this->column($answer, 'surname'));
    }

    /** The surname first, and the id tells apart two users of one surname. */
    public function test_it_orders_by_the_surname_and_then_the_id(): void
    {
        $member = Member::factory()->createOne();
        $second = User::factory()->createOne(['member_id' => $member->id, 'surname' => 'Novák']);
        $third = User::factory()->createOne(['member_id' => $member->id, 'surname' => 'Novák']);
        $first = User::factory()->createOne(['member_id' => $member->id, 'surname' => 'Adámek']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.default_sort', ['surname', 'id']);

        $this->assertSame([$first->id, $second->id, $third->id], $this->column($answer, 'id'));
    }

    /** @param  list<string>  $expected  the logins in the order the sort gives */
    #[DataProvider('sorts')]
    public function test_it_sorts_by_every_column_that_says_it_may_be_sorted(string $sort, array $expected): void
    {
        $member = Member::factory()->createOne();

        foreach ([
            ['name' => 'Cyril', 'surname' => 'Adámek', 'login' => 'bob', 'type' => UserKind::Other],
            ['name' => 'Adam', 'surname' => 'Cibulka', 'login' => 'cecil', 'type' => UserKind::MainUser],
            ['name' => 'Boris', 'surname' => 'Bureš', 'login' => 'adam', 'type' => UserKind::Other],
        ] as $user) {
            User::factory()->createOne(['member_id' => $member->id, ...$user]);
        }

        $answer = $this->read('/app/v1/members/'.$member->id.'/users', 'sort='.$sort);

        $this->assertSame($expected, $this->column($answer, 'login'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function sorts(): array
    {
        return [
            'id' => ['id', ['bob', 'cecil', 'adam']],
            'id descending' => ['-id', ['adam', 'cecil', 'bob']],
            'name' => ['name', ['cecil', 'adam', 'bob']],
            'surname' => ['surname', ['bob', 'adam', 'cecil']],
            'surname descending' => ['-surname', ['cecil', 'adam', 'bob']],
            'login' => ['login', ['adam', 'bob', 'cecil']],
            'type and then login' => ['type,login', ['cecil', 'adam', 'bob']],
        ];
    }

    public function test_the_middle_name_is_searched_but_not_sorted(): void
    {
        $this->read($this->listingWith(1), 'sort=middle_name')->assertStatus(400);
    }

    #[DataProvider('searches')]
    public function test_it_searches_every_column_that_says_it_may_be_searched(string $term, string $login): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'name' => 'Jan', 'middle_name' => 'Amos', 'surname' => 'Komenský', 'login' => 'jak']);
        User::factory()->createOne(['member_id' => $member->id, 'name' => 'Božena', 'middle_name' => null, 'surname' => 'Němcová', 'login' => 'bn']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/users', 'filter[search]='.$term)
            ->assertJsonCount(1, 'data');

        $this->assertSame([$login], $this->column($answer, 'login'));
    }

    /** @return array<string, array{string, string}> */
    public static function searches(): array
    {
        return [
            'the name' => ['bože', 'bn'],
            'the middle name' => ['amo', 'jak'],
            'the surname, whatever the case' => ['KOMEN', 'jak'],
            'the login' => ['bn', 'bn'],
        ];
    }

    /** A column that is searched is not a filter of its own unless the table declares one. */
    public function test_a_searched_column_is_not_a_filter_by_itself(): void
    {
        $this->read($this->listingWith(1), 'filter[surname][contains][0]=el')->assertStatus(400);
    }

    public function test_it_describes_its_columns(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=cs')
            ->assertJsonPath('meta.key', 'members.users')
            ->assertJsonPath('meta.filters', [])
            ->assertJsonPath('meta.summary', [])
            ->assertJsonPath('meta.mobile', [
                'title' => 'surname', 'identifier' => 'id', 'badges' => ['type'], 'lines' => ['name', 'login'],
            ]);

        $this->assertSame([
            ['name' => 'id', 'label' => 'ID', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'name', 'label' => 'Jméno', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => true],
            ['name' => 'middle_name', 'label' => 'Prostřední jméno', 'type' => 'text', 'sortable' => false, 'searchable' => true, 'visible' => true, 'hideable' => true],
            ['name' => 'surname', 'label' => 'Příjmení', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false],
            ['name' => 'login', 'label' => 'Uživatelské jméno', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => true],
            [
                'name' => 'type', 'label' => 'Typ', 'type' => 'badge', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true,
                'options' => [['value' => 1, 'label' => 'hlavní'], ['value' => 2, 'label' => 'další']],
            ],
        ], $answer->json('meta.columns'));
    }

    public function test_it_labels_its_columns_in_english_too(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=en');

        $this->assertSame('Surname', $this->described($answer, 'columns', 'surname')['label']);
        $this->assertSame(
            [['value' => 1, 'label' => 'main'], ['value' => 2, 'label' => 'other']],
            $this->described($answer, 'columns', 'type')['options'],
        );
    }

    public function test_a_row_names_the_kind_of_user_beside_its_value(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::Other]);

        $this->read('/app/v1/members/'.$member->id.'/users', 'lang=cs')
            ->assertJsonPath('data.0.type', 2)
            ->assertJsonPath('data.0.type_name', 'další');
    }

    /** The application password belongs to the member's own page, where the right to it is asked with the member. */
    public function test_it_carries_neither_password(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'application_password' => 'tajne']);

        $this->read(
            '/app/v1/members/'.$member->id.'/users',
            reader: $this->userWith('members.view', 'users.application_password.view'),
        )
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.application_password')
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne([
            'member_id' => $member->id, 'name' => 'Jan', 'middle_name' => 'Amos', 'surname' => 'Komenský', 'login' => 'jak',
        ]);
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::Other, 'middle_name' => null]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/users')->assertJsonCount(2, 'data');

        ContractSchema::assertMatches('app/memberUsers', $answer->getContent());
    }

    protected function listingWith(int $rows): string
    {
        $member = Member::factory()->createOne();

        foreach (range(1, $rows) as $index) {
            User::factory()->createOne([
                'member_id' => $member->id,
                'surname' => sprintf('Uživatel%02d', $index),
                'login' => 'u'.$member->id.'x'.$index,
            ]);
        }

        return '/app/v1/members/'.$member->id.'/users';
    }

    protected function listingReader(): User
    {
        return $this->userWith('members.view');
    }

    protected function queryCeiling(): int
    {
        return 6;
    }
}
