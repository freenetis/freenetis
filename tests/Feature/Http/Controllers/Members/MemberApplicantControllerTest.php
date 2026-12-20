<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\Town;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/applicants`, the applicants for membership.
 */
class MemberApplicantControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    public function test_it_forbids_a_reader_who_may_not_list_members(): void
    {
        $this->read('/app/v1/members/applicants', reader: $this->userWith('members.view.own'))->assertForbidden();
    }

    public function test_only_applicants_are_listed(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT, 'name' => 'Zájemce']);
        Member::factory()->createOne(['type' => 2, 'name' => 'Řádný člen']);

        $this->assertSame([$applicant->id], $this->column($this->read('/app/v1/members/applicants'), 'id'));
    }

    /** The narrowing sits inside the derived table, so neither a negated filter nor the search widens it. */
    public function test_no_filter_widens_the_listing_to_every_member(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT, 'name' => 'Zájemce']);
        Member::factory()->createOne(['type' => 2, 'name' => 'Řádný člen']);

        $this->assertSame([$applicant->id], $this->column($this->read('/app/v1/members/applicants', 'filter[name][not_contains][0]=xyz'), 'id'));
        $this->assertSame([], $this->column($this->read('/app/v1/members/applicants', 'filter[search]=řádný'), 'id'));
    }

    /** The moment of the registration leaves in ISO 8601, the day of the connection as a day. */
    public function test_the_row_carries_the_address_the_dates_and_the_comment(): void
    {
        $point = AddressPoint::factory()->createOne([
            'town_id' => Town::factory()->createOne(['town' => 'Luhačovice']),
            'street_number' => '7',
        ]);
        Member::factory()->createOne([
            'type' => Member::APPLICANT,
            'address_point_id' => $point->id,
            'applicant_registration_datetime' => '2026-03-01 08:30:00',
            'applicant_connected_from' => '2026-03-15',
            'comment' => 'Chce připojit chalupu',
            'registration' => true,
        ]);

        $this->read('/app/v1/members/applicants')
            ->assertJsonPath('data.0.town', 'Luhačovice')
            ->assertJsonPath('data.0.street_number', '7')
            ->assertJsonPath('data.0.applicant_connected_from', '2026-03-15')
            ->assertJsonPath('data.0.applicant_registration_datetime', '2026-03-01T08:30:00+01:00')
            ->assertJsonPath('data.0.comment', 'Chce připojit chalupu')
            ->assertJsonPath('data.0.registration', true);
    }

    /** The legacy query joins the account and its symbols, for which its grid has no column. */
    public function test_the_row_carries_nothing_the_listing_does_not_show(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT]);
        Account::factory()->createOne([
            'member_id' => $applicant->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
            'balance' => '40.00',
        ]);

        $row = $this->read('/app/v1/members/applicants')->json('data.0');

        $this->assertIsArray($row);
        $this->assertSame([
            'id', 'name', 'street', 'street_number', 'town', 'applicant_registration_datetime',
            'applicant_connected_from', 'registration', 'comment', 'actions',
        ], array_keys($row));
    }

    public function test_a_reader_who_may_open_the_applicant_gets_the_way_to_them(): void
    {
        $uri = $this->listingWith(1);

        $this->read($uri, reader: $this->userWith('members.view'))
            ->assertJsonPath('data.0.actions', ['show'])
            ->assertJsonPath('meta.actions.0.name', 'show')
            ->assertJsonCount(1, 'meta.actions');
    }

    public function test_it_filters_by_the_town_the_registration_and_the_day_of_registering(): void
    {
        $town = Town::factory()->createOne(['town' => 'Horní Testov']);
        $here = Member::factory()->createOne([
            'type' => Member::APPLICANT,
            'address_point_id' => AddressPoint::factory()->createOne(['town_id' => $town->id]),
            'registration' => true,
            'applicant_registration_datetime' => '2026-03-01 23:30:00',
        ]);
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => false, 'applicant_registration_datetime' => '2026-04-01 10:00:00']);
        Member::factory()->createOne([
            'type' => Member::APPLICANT,
            'address_point_id' => AddressPoint::factory()->createOne(['town_id' => Town::factory()->createOne(['town' => 'Archivov'])]),
        ])->delete();

        $answer = $this->read('/app/v1/members/applicants', 'filter[town][is][0]=Horní Testov');
        $this->assertSame([$here->id], $this->column($answer, 'id'));
        $towns = array_column((array) $this->described($answer, 'filters', 'town')['options'], 'label');
        $this->assertContains('Horní Testov', $towns);
        $this->assertNotContains('Archivov', $towns);

        $this->assertSame([$here->id], $this->column($this->read('/app/v1/members/applicants', 'filter[registration][is][0]=1'), 'id'));
        $this->assertSame([$here->id], $this->column($this->read('/app/v1/members/applicants', 'filter[applicant_registration_datetime][eq][0]=2026-03-01'), 'id'));
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $uri = $this->listingWith(2);

        ContractSchema::assertMatches('app/applicants', $this->read($uri)->getContent());
    }

    /** Every applicant may be shown, so unlike the other listings each row offers its one action. */
    public function test_every_row_says_which_actions_hold_for_it(): void
    {
        $answer = $this->read($this->listingWith(2))->assertJsonCount(2, 'data');

        $answer->assertJsonPath('data.0.actions', ['show'])
            ->assertJsonPath('data.1.actions', ['show'])
            ->assertJsonMissingPath('meta.abilities');
    }

    protected function listingWith(int $rows): string
    {
        $this->listingReader();

        while (Member::query()->where('type', Member::APPLICANT)->count() < $rows) {
            Member::factory()->createOne(['type' => Member::APPLICANT]);
        }

        return '/app/v1/members/applicants';
    }

    protected function listingReader(): User
    {
        return $this->reader ??= $this->userWith('members.view');
    }

    protected function queryCeiling(): int
    {
        return 10;
    }
}
