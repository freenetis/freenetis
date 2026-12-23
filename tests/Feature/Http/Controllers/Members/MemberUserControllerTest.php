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

    /** Nor a deleted one. */
    public function test_it_lists_the_users_of_that_member_and_nobody_else(): void
    {
        $uri = $this->listingWith(3);
        User::factory()->createOne(['surname' => 'Cizí']);

        User::factory()->createOne(['member_id' => (int) explode('/', $uri)[4], 'surname' => 'Archivovaný'])->delete();

        $answer = $this->read($uri)->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 3);

        $this->assertSame(['Jan Uživatel01', 'Jan Uživatel02', 'Jan Uživatel03'], $this->column($answer, 'full_name'));
    }

    /** The surname first, then the name, and the id tells apart two users of one name. */
    public function test_it_orders_by_the_surname_the_name_and_then_the_id(): void
    {
        $member = Member::factory()->createOne();
        $second = User::factory()->createOne(['member_id' => $member->id, 'name' => 'Jan', 'middle_name' => null, 'surname' => 'Novák']);
        $third = User::factory()->createOne(['member_id' => $member->id, 'name' => 'Jan', 'middle_name' => null, 'surname' => 'Novák']);
        $first = User::factory()->createOne(['member_id' => $member->id, 'pre_title' => 'Mgr.', 'name' => 'Zdeněk', 'surname' => 'Adámek']);
        $fourth = User::factory()->createOne(['member_id' => $member->id, 'name' => 'Petr', 'middle_name' => null, 'surname' => 'Novák']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.default_sort', ['full_name', 'id']);

        $this->assertSame([$first->id, $second->id, $third->id, $fourth->id], $this->column($answer, 'id'));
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
            'full name by the surname' => ['full_name', ['bob', 'adam', 'cecil']],
            'full name descending' => ['-full_name', ['cecil', 'adam', 'bob']],
            'login' => ['login', ['adam', 'bob', 'cecil']],
            'type and then login' => ['type,login', ['cecil', 'adam', 'bob']],
        ];
    }

    /** The parts of the name are searched within the full name and are no sort of their own. */
    public function test_the_parts_of_the_name_are_no_sort_of_their_own(): void
    {
        $uri = $this->listingWith(1);

        $this->read($uri, 'sort=surname')->assertStatus(400);
        $this->read($uri, 'sort=middle_name')->assertStatus(400);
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
            'the full name' => ['jan amos komen', 'jak'],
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
                'title' => 'full_name', 'identifier' => 'id', 'badges' => ['type'], 'lines' => ['login'],
            ]);

        $this->assertSame([
            ['name' => 'id', 'label' => 'ID', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'full_name', 'label' => 'Celé jméno', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false],
            ['name' => 'login', 'label' => 'Přihlašovací jméno', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => true],
            [
                'name' => 'type', 'label' => 'Typ', 'type' => 'badge', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true,
                'options' => [['value' => 1, 'label' => 'Hlavní'], ['value' => 2, 'label' => 'Vedlejší']],
            ],
        ], $answer->json('meta.columns'));
    }

    public function test_it_labels_its_columns_in_english_too(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=en');

        $this->assertSame('Full name', $this->described($answer, 'columns', 'full_name')['label']);
        $this->assertSame(
            [['value' => 1, 'label' => 'Main'], ['value' => 2, 'label' => 'Collateral']],
            $this->described($answer, 'columns', 'type')['options'],
        );
    }

    public function test_a_row_names_the_kind_of_user_beside_its_value(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::Other]);

        $this->read('/app/v1/members/'.$member->id.'/users', 'lang=cs')
            ->assertJsonPath('data.0.type', 2)
            ->assertJsonPath('data.0.type_name', 'Vedlejší');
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

    /** @return list<int> */
    protected function pageSizes(): array
    {
        return [200, 400, 600, 800, 1000];
    }

    protected function listingWith(int $rows): string
    {
        $member = Member::factory()->createOne();

        foreach (range(1, $rows) as $index) {
            User::factory()->createOne([
                'member_id' => $member->id,
                'pre_title' => null,
                'name' => 'Jan',
                'middle_name' => null,
                'surname' => sprintf('Uživatel%02d', $index),
                'post_title' => null,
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
