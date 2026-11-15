<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\AssertsTableFields;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/users` — the users of one member.
 *
 * What the listing offers is declared once and read twice: the query is
 * held to it, and `meta.fields` tells the page what it may put in its
 * column menu, its sort arrows and its search box.
 */
class MemberUserControllerTest extends TestCase
{
    use AssertsTableFields;
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith())
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/9999/users')
            ->assertNotFound();
    }

    public function test_it_lists_the_users_of_that_member_and_nobody_else(): void
    {
        $member = $this->memberWithUsers();
        User::factory()->createOne(['surname' => 'Cizí']);

        $answer = $this->listing($member);

        $answer->assertOk()->assertJsonCount(3, 'data');
        $this->assertSame(['Uživatel1', 'Uživatel2', 'Uživatel3'], $this->column($answer, 'surname'));
    }

    public function test_it_pages_the_listing_and_says_how_many_there_are(): void
    {
        $member = $this->memberWithUsers(5);

        $answer = $this->listing($member, '?per_page=2&page=2');

        $answer->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2);

        $this->assertSame(['Uživatel3', 'Uživatel4'], $this->column($answer, 'surname'));
    }

    public function test_it_sorts_by_a_column_that_says_it_may_be_sorted(): void
    {
        $member = $this->memberWithUsers();

        $answer = $this->listing($member, '?sort=-surname');

        $this->assertSame(['Uživatel3', 'Uživatel2', 'Uživatel1'], $this->column($answer, 'surname'));
    }

    /** A column name is an identifier, so no binding protects it — only the list does. */
    public function test_it_returns_400_for_a_sort_on_a_column_that_is_not_offered(): void
    {
        $member = $this->memberWithUsers(1);

        $this->listing($member, '?sort=password')->assertStatus(400);
    }

    public function test_it_filters_by_one_column(): void
    {
        $member = $this->memberWithUsers();

        $this->listing($member, '?filter[surname]=el2')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.surname', 'Uživatel2');
    }

    public function test_it_searches_across_every_column_that_says_it_may_be_searched(): void
    {
        $member = $this->memberWithUsers();

        $this->listing($member, '?filter[search]=u3')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.login', 'u3');
    }

    public function test_it_returns_400_for_a_filter_on_a_column_that_is_not_offered(): void
    {
        $member = $this->memberWithUsers(1);

        $this->listing($member, '?filter[password]=x')->assertStatus(400);
    }

    public function test_it_names_the_columns_the_page_may_offer(): void
    {
        $member = $this->memberWithUsers(1);
        $answer = $this->listing($member);
        $fields = (array) $answer->json('meta.fields');

        $this->assertFieldsDescribeTheRows($answer);
        $this->assertSame(
            ['id', 'name', 'middle_name', 'surname', 'login', 'type'],
            array_map(static fn (mixed $field): mixed => is_array($field) ? $field['name'] : null, $fields),
        );
        $this->assertContains(['name' => 'surname', 'sortable' => true, 'searchable' => true], $fields);
        $this->assertContains(['name' => 'middle_name', 'sortable' => false, 'searchable' => true], $fields);
    }

    /**
     * The application password belongs to the member's own page, where the
     * right to it is asked with the member. A listing never carries it.
     */
    public function test_it_does_not_carry_the_application_password(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'application_password' => 'tajne',
        ]);

        $this->actingAs($this->userWith('members.view', 'users.application_password.view'))
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertJsonMissingPath('data.0.application_password');
    }

    private function memberWithUsers(int $count = 3): Member
    {
        $member = Member::factory()->createOne();

        foreach (range(1, $count) as $index) {
            User::factory()->createOne([
                'member_id' => $member->id,
                'surname' => 'Uživatel'.$index,
                'login' => 'u'.$index,
            ]);
        }

        return $member;
    }

    /**
     * Adding and editing a user are asked twice by the old version: the
     * plain right, or the right over one's own member **and** the reader
     * is a main user (`members.php:1759`).
     */
    public function test_a_main_user_may_add_a_user_to_their_own_member(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
        ]);
        $this->grant($owner, 'members.view.own', 'users.new.own');

        $this->actingAs($owner)
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.abilities.add', true);
    }

    public function test_another_user_of_the_member_may_not(): void
    {
        $member = Member::factory()->createOne();
        $other = User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::Other,
        ]);
        $this->grant($other, 'members.view.own', 'users.new.own');

        $this->actingAs($other)
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.abilities.add', false);
    }

    public function test_it_says_what_may_be_done_with_a_user(): void
    {
        $member = Member::factory()->createOne();
        $editor = $this->userWith('members.view', 'users.view', 'users.edit', 'users.delete');

        $this->actingAs($editor)
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.abilities.view', true)
            ->assertJsonPath('meta.abilities.edit', true)
            ->assertJsonPath('meta.abilities.delete', true)
            ->assertJsonPath('meta.abilities.add', false)
            ->assertJsonPath('meta.abilities.view_devices', false)
            ->assertJsonPath('meta.abilities.view_works', false);
    }

    /**
     * The link to a user's devices asks for the networks module, the way
     * the same link above the page does — the old version asks for it in
     * one place and not in the other.
     */
    public function test_the_devices_of_a_user_wait_for_the_networks_module(): void
    {
        $member = Member::factory()->createOne();
        $reader = $this->userWith('members.view', 'devices.view');

        app(Settings::class)->set('networks_enabled', false);

        $this->actingAs($reader)
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.abilities.view_devices', false);

        app(Settings::class)->set('networks_enabled', true);

        $this->actingAs($reader)
            ->getJson('/app/v1/members/'.$member->id.'/users')
            ->assertJsonPath('meta.abilities.view_devices', true);
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(Member $member, string $query = ''): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'/users'.$query);
    }

    /**
     * @param  TestResponse<JsonResponse>  $answer
     * @return list<mixed>
     */
    private function column(TestResponse $answer, string $name): array
    {
        return array_values(array_map(
            static fn (mixed $row): mixed => is_array($row) ? $row[$name] : null,
            (array) $answer->json('data'),
        ));
    }
}
