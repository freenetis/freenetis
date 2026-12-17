<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\Town;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** `members/applicants`: applicants for membership. */
class ApplicantGridTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    public function test_without_the_permission_the_list_is_refused(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/members/applicants')->assertForbidden();
    }

    /** The listing is narrowed to the applicant type, so it shows no members. */
    public function test_only_applicants_are_listed(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT, 'name' => 'Zájemce']);
        Member::factory()->createOne(['type' => 2, 'name' => 'Řádný člen']);

        $this->list()
            ->assertOk()
            ->assertJsonPath('data.table.data.id', 'members-applicants-grid')
            ->assertJsonCount(1, 'data.table.data.datasource')
            ->assertJsonPath('data.table.data.datasource.0.id', $applicant->id)
            ->assertJsonPath('data.table.data.datasource.0.name', 'Zájemce');
    }

    /**
     * The narrowing sits inside the derived table, so no filter widens it: a
     * saved view or an address must not turn applicants into all members.
     */
    public function test_a_filter_cannot_widen_the_list_to_every_member(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT]);
        Member::factory()->createOne(['type' => 2]);

        $this->list('?'.http_build_query([
            'g' => ['members-applicants-grid' => ['filter' => [
                'match' => 'any',
                'conditions' => [['field' => 'id', 'op' => 'gte', 'value' => 1]],
            ]]],
        ]))->assertJsonCount(1, 'data.table.data.datasource');
    }

    /**
     * Date and time leave in the legacy shape and hour.
     *
     * A cell without a callback prints the value as is, so Eloquent's
     * `2026-03-01T08:30:00.000000Z` would show with its microseconds. The hour
     * is Prague's: storage is UTC, but `app.timezone` and the Postgres session
     * are `Europe/Prague`, so 8:30 is written as 7:30 UTC and read back as
     * 8:30. Reading does not lean on the session zone; `serializeDate()`
     * converts explicitly.
     */
    public function test_the_list_carries_the_dates_and_the_comment_the_old_version_shows(): void
    {
        $town = Town::factory()->createOne(['town' => 'Luhačovice']);
        $point = AddressPoint::factory()->createOne(['town_id' => $town->id, 'street_number' => '7']);

        Member::factory()->createOne([
            'type' => Member::APPLICANT,
            'address_point_id' => $point->id,
            'applicant_registration_datetime' => '2026-03-01 08:30:00',
            'applicant_connected_from' => '2026-03-15',
            'comment' => 'Chce připojit chalupu',
            'registration' => true,
        ]);

        $this->list()
            ->assertJsonPath('data.table.data.datasource.0.town', 'Luhačovice')
            ->assertJsonPath('data.table.data.datasource.0.street_number', '7')
            ->assertJsonPath('data.table.data.datasource.0.applicant_connected_from', '2026-03-15')
            ->assertJsonPath(
                'data.table.data.datasource.0.applicant_registration_datetime',
                '2026-03-01 08:30:00',
            )
            ->assertJsonPath('data.table.data.datasource.0.comment', 'Chce připojit chalupu')
            ->assertJsonPath('data.table.data.datasource.0.registration', true);
    }

    /**
     * A row carries only declared columns: the legacy query also selects the
     * account, its variable symbols and comments, four joins for values its
     * grid has no column for.
     */
    public function test_the_row_carries_nothing_the_list_does_not_show(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT]);
        Account::factory()->createOne([
            'member_id' => $applicant->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => 311000]),
            'balance' => '40.00',
        ]);

        $row = $this->list()->json('data.table.data.datasource.0');

        $this->assertIsArray($row);
        $this->assertSame([
            'id', 'name', 'street', 'street_number', 'town',
            'applicant_registration_datetime', 'applicant_connected_from',
            'registration', 'comment', 'actions',
        ], array_keys($row));
    }

    public function test_the_page_says_what_the_actions_in_it_do(): void
    {
        $this->list()->assertJsonPath('data.description', [
            'Registered applicants can be approved using action button (placed in each line).',
            'Delete applicants for refusing of their request.',
        ]);
    }

    public function test_a_reader_gets_only_the_action_that_shows_the_applicant(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);

        $this->assertSame(['members/show'], $this->actionTargets($this->list()));
    }

    /** Only an applicant who submitted a registration can be approved. */
    public function test_approving_is_offered_only_where_the_application_arrived(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => false]);
        $admin = $this->userWith('members.view', 'members.edit', 'members.delete');

        $rows = (array) $this->actingAs($admin)->getJson('/app/v1/members/applicants')
            ->json('data.table.data.datasource');

        $this->assertSame(
            ['members/show', 'members/approve_applicant', 'members/delete_applicant'],
            $this->targetsOfRow($rows[0] ?? null),
        );
        $this->assertSame(
            ['members/show', 'members/delete_applicant'],
            $this->targetsOfRow($rows[1] ?? null),
        );
    }

    public function test_the_page_has_the_shape_the_frontend_has_frozen(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT]);

        ContractSchema::assertMatches('page', (string) $this->list()->getContent());
    }

    /**
     * @param  TestResponse<JsonResponse>  $answer
     * @return list<string>
     */
    private function actionTargets(TestResponse $answer): array
    {
        return $this->targetsOfRow($answer->json('data.table.data.datasource.0'));
    }

    /** @return list<string> */
    private function targetsOfRow(mixed $row): array
    {
        return array_values(array_map(
            static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null)
                ? dirname($action['url'])
                : '',
            is_array($row) ? (array) ($row['actions'] ?? []) : [],
        ));
    }

    /** @return TestResponse<JsonResponse> */
    private function list(string $query = ''): TestResponse
    {
        return $this->actingAs($this->reader())->getJson('/app/v1/members/applicants'.$query);
    }

    private function reader(): User
    {
        return $this->reader ??= $this->userWith('members.view');
    }
}
