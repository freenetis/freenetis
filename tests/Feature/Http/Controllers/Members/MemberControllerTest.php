<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Http\Tables\Members\MemberTable;
use App\Models\Account;
use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\Cloud;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Device;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembersWhitelist;
use App\Models\Message;
use App\Models\Operator;
use App\Models\Subnet;
use App\Models\Town;
use App\Models\Translation;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Database\Factories\Support\AnyOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members`, the listing of all members.
 */
class MemberControllerTest extends TestCase
{
    use ListingCases;
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array EVERY_FIELD = [
        'members.view', 'members.entrance_date.view', 'members.leaving_date.view', 'members.comment.view',
        'members.organization_id.view', 'members.vat_organization_identifier.view', 'users.view', 'members.delete',
    ];

    private ?User $reader = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enable(Module::Finance, Module::Notification);
        $settings = app(Settings::class);

        foreach (['redirection_enabled', 'networks_enabled', 'membership_interrupt_enabled', 'member_sequence_numbers_enabled'] as $key) {
            $settings->set($key, true);
        }
    }

    /** @return list<int> */
    protected function pageSizes(): array
    {
        return MemberTable::PAGES;
    }

    public function test_it_forbids_a_reader_who_may_not_list_members(): void
    {
        $this->read('/app/v1/members', reader: $this->userWith('members.view.own'))->assertForbidden();
    }

    public function test_it_lists_the_members_by_their_id(): void
    {
        $uri = $this->listingWith(3);

        $ids = $this->column($this->read($uri), 'id');

        $this->assertSame(Member::query()->orderBy('id')->pluck('id')->all(), $ids);
    }

    public function test_every_row_says_which_actions_hold_for_it(): void
    {
        $answer = $this->read($this->listingWith(2))->assertJsonCount(2, 'data');

        $answer->assertJsonPath('data.0.actions', ['show'])
            ->assertJsonPath('meta.actions.0.name', 'show')
            ->assertJsonCount(1, 'meta.actions');
    }

    public function test_it_sorts_by_every_column_that_says_it_may_be_sorted(): void
    {
        $uri = $this->listingWith(3);
        $columns = (array) $this->read($uri, reader: $this->userWith(...self::EVERY_FIELD))->json('meta.columns');
        $sorted = 0;

        foreach ($columns as $column) {
            $this->assertIsArray($column);
            $this->assertIsString($column['name']);

            if ($column['sortable'] === true) {
                $this->read($uri, 'sort=-'.$column['name'], $this->userWith(...self::EVERY_FIELD))->assertOk();
                $sorted++;
            }
        }

        $this->assertGreaterThan(10, $sorted);
    }

    /** Numbers in `enum_types` are not alphabetical, so the order a reader sees is the order of the names. */
    public function test_sorting_by_type_sorts_by_its_translated_name(): void
    {
        $uri = $this->listingWith(1);
        $this->member(['type' => $this->type('Zebra')]);
        $second = $this->member(['type' => $this->type('Apple')]);

        $this->assertSame($second->id, $this->read($uri, 'sort=type_name')->json('data.0.id'));
    }

    public function test_the_type_is_named_in_the_readers_language(): void
    {
        $this->listingWith(1);
        $uri = '/app/v1/members?filter[id][eq][0]='.$this->member(['type' => $this->type('Regular member', 'Řádný člen')])->id;

        $this->read($uri.'&lang=en')->assertJsonPath('data.0.type_name', 'Regular member');
        $answer = $this->read($uri.'&lang=cs')->assertJsonPath('data.0.type_name', 'Řádný člen');

        $this->assertContains('Řádný člen', array_column((array) $this->described($answer, 'filters', 'type_name')['options'], 'label'));
    }

    public function test_it_searches_the_name_and_the_address(): void
    {
        $this->listingWith(1);
        $named = $this->member(['name' => 'Hledaný, s. r. o.']);
        $living = $this->member(['address_point_id' => AddressPoint::factory()->createOne([
            'town_id' => Town::factory()->createOne(['town' => 'Hledanov']),
        ])]);

        $this->assertEqualsCanonicalizing(
            [$named->id, $living->id],
            $this->column($this->read('/app/v1/members', 'filter[search]=hledan'), 'id'),
        );
        $this->assertSame([$named->id], $this->column($this->read('/app/v1/members', 'filter[search]=Hledaný, s.'), 'id'));
    }

    public function test_the_search_and_a_text_filter_ignore_the_accents_and_the_case(): void
    {
        $reader = $this->userWith(...self::EVERY_FIELD);
        // The operator comes with the first member, under a random name.
        $this->member();
        Member::query()->update(['name' => 'Ostatní', 'comment' => 'optika']);
        $novak = $this->member(['name' => 'Jan Novák']);
        $cerna = $this->member(['name' => 'Eva Černá', 'comment' => 'Wifi na střeše']);

        $this->assertSame([$novak->id], $this->column($this->read('/app/v1/members', 'filter[search]=nova', $reader), 'id'));
        $this->assertSame([$cerna->id], $this->column($this->read('/app/v1/members', 'filter[search]=CERNA', $reader), 'id'));
        $this->assertSame([$cerna->id], $this->column($this->read('/app/v1/members', 'filter[comment][contains][0]=strese', $reader), 'id'));
        $this->assertSame([$cerna->id], $this->column($this->read('/app/v1/members', 'filter[comment][is][0]=WIFI NA STRESE', $reader), 'id'));
        $this->assertNotContains($cerna->id, $this->column($this->read('/app/v1/members', 'filter[comment][not_contains][0]=strese', $reader), 'id'));
        $this->assertNotContains($cerna->id, $this->column($this->read('/app/v1/members', 'filter[comment][is_not][0]=wifi na strese', $reader), 'id'));
    }

    /** `unaccent` turns `％`, `＿` and `∖` into the wildcards and the escape of `LIKE`. */
    public function test_what_becomes_a_wildcard_without_its_accents_is_still_what_was_typed(): void
    {
        $reader = $this->userWith(...self::EVERY_FIELD);
        $this->member(['comment' => 'a\\']);

        $this->assertSame([], $this->column($this->read('/app/v1/members', 'filter[search]='.urlencode('％'), $reader), 'id'));
        $this->assertSame([], $this->column($this->read('/app/v1/members', 'filter[search]='.urlencode('＿'), $reader), 'id'));
        $this->assertCount(1, $this->column($this->read('/app/v1/members', 'filter[comment][is][0]='.urlencode('a∖'), $reader), 'id'));
    }

    public function test_a_text_filter_searches_a_part_its_negation_keeps_the_rest_and_empty_finds_the_blank(): void
    {
        $reader = $this->userWith(...self::EVERY_FIELD);
        $this->listingReader();
        Member::query()->update(['comment' => 'optika']);
        $wifi = $this->member(['comment' => 'Wifi na střeše']);
        $blank = $this->member(['comment' => '']);
        $none = $this->member(['comment' => null]);

        $this->assertSame([$wifi->id], $this->column($this->read('/app/v1/members', 'filter[comment][contains][0]=wifi', $reader), 'id'));

        $without = $this->column($this->read('/app/v1/members', 'filter[comment][not_contains][0]=wifi', $reader), 'id');
        $this->assertNotContains($wifi->id, $without);
        $this->assertContains($none->id, $without);

        $this->assertEqualsCanonicalizing(
            [$blank->id, $none->id],
            $this->column($this->read('/app/v1/members', 'filter[comment][empty][0]=1', $reader), 'id'),
        );
        $this->assertNotContains($blank->id, $this->column($this->read('/app/v1/members', 'filter[comment][not_empty][0]=1', $reader), 'id'));
    }

    public function test_it_filters_by_the_type_and_by_all_but_it(): void
    {
        $this->listingWith(1);
        $former = $this->member(['type' => $type = $this->type('Former member')]);

        $this->assertSame([$former->id], $this->column($this->read('/app/v1/members', 'filter[type_name][is][0]='.$type), 'id'));
        $this->assertNotContains($former->id, $this->column($this->read('/app/v1/members', 'filter[type_name][is_not][0]='.$type), 'id'));
        $this->read('/app/v1/members', 'filter[type_name][is][0]=999999')->assertStatus(400);
    }

    public function test_it_filters_by_the_name_of_the_town(): void
    {
        $this->listingWith(1);
        $town = Town::factory()->createOne(['town' => 'Testov', 'quarter' => 'Zzkvart']);
        $other = Town::factory()->createOne(['town' => 'Testov', 'quarter' => 'Divnice']);
        $first = $this->member(['address_point_id' => AddressPoint::factory()->createOne(['town_id' => $town])]);
        $second = $this->member(['address_point_id' => AddressPoint::factory()->createOne(['town_id' => $other])]);

        $answer = $this->read('/app/v1/members', 'filter[town][is][0]=Testov');

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $this->column($answer, 'id'));
        $this->assertSame(1, count(array_filter(
            (array) $this->described($answer, 'filters', 'town')['options'],
            static fn (mixed $option): bool => is_array($option) && $option['value'] === 'Testov',
        )));
        $this->assertSame([$first->id], $this->column($this->read('/app/v1/members', 'filter[quarter][contains][0]=zzkv'), 'id'));
    }

    public function test_it_filters_by_the_balance_and_shows_it_with_the_comments_of_the_account(): void
    {
        $this->listingWith(1);
        $debtor = $this->member();
        $thread = CommentsThread::factory()->createOne();
        Comment::factory()->createOne(['comments_thread_id' => $thread->id, 'text' => 'Zaplatí v lednu']);
        $account = $this->creditAccount($debtor, '-150.5', $thread->id);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '111']);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '222']);

        $answer = $this->read('/app/v1/members', 'filter[balance][lte][0]=-100');

        $this->assertSame([$debtor->id], $this->column($answer, 'id'));
        $answer->assertJsonPath('data.0.balance', '-150.50');
        $answer->assertJsonPath('data.0.account_comment', fn (mixed $said): bool => is_string($said) && str_contains($said, 'Zaplatí v lednu'));
        $this->assertSame([$debtor->id], $this->column($this->read('/app/v1/members', 'filter[variable_symbol][contains][0]=222'), 'id'));
        $this->assertSame([], $this->column($this->read('/app/v1/members', 'filter[balance][gte][0]=0&filter[balance][lte][0]=-100'), 'id'));
        $this->assertSame([$debtor->id], $this->column($this->read('/app/v1/members', 'filter[balance][eq][0]=-150,5'), 'id'));
        $this->assertSame([$debtor->id], $this->column($this->read('/app/v1/members', 'filter[id][eq][0]='.$debtor->id), 'id'));
        $this->read('/app/v1/members', 'filter[id][eq][0]=abc')->assertStatus(400);
    }

    public function test_a_second_credit_account_still_lists_the_member_once(): void
    {
        $uri = $this->listingWith(1);
        $member = $this->member();
        $this->creditAccount($member, '10');
        $this->creditAccountOf($member, '20');

        $this->read($uri)->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
    }

    /** The translation of the type is joined, so a term translated twice must not double the member. */
    public function test_a_term_translated_twice_still_lists_the_member_once(): void
    {
        $uri = $this->listingWith(1);
        $this->member(['type' => $this->type('Regular member', 'Řádný člen')]);
        Translation::factory()->createOne(['original_term' => 'Regular member', 'translated_term' => 'Řádný člen (jinak)', 'lang' => 'cs']);

        $this->read($uri, 'lang=cs')->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
    }

    public function test_a_member_with_nothing_attached_is_listed_and_a_deleted_one_is_not(): void
    {
        $reader = $this->userWith(...self::EVERY_FIELD);
        $bare = $this->member([
            'address_point_id' => AddressPoint::factory()->createOne(['street_id' => null, 'street_number' => null]),
        ]);
        $deleted = $this->member();
        $deleted->delete();

        $this->assertNotContains($deleted->id, $this->column($this->read('/app/v1/members', reader: $reader), 'id'));
        $this->read('/app/v1/members', 'filter[id][eq][0]='.$bare->id, $reader)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.street', null)
            ->assertJsonPath('data.0.street_number', null)
            ->assertJsonPath('data.0.balance', null);
    }

    public function test_it_filters_by_the_dates_of_the_membership(): void
    {
        $reader = $this->userWith(...self::EVERY_FIELD);
        Affiliation::query()->update(['entrance_date' => '2010-01-01', 'leaving_date' => null]);
        $recent = $this->member(['entrance_date' => '2025-03-10', 'leaving_date' => '2026-01-31']);

        $this->assertSame(
            [$recent->id],
            $this->column($this->read('/app/v1/members', 'filter[entrance_date][gte][0]=2025-01-01&filter[entrance_date][lte][0]=2025-12-31', $reader), 'id'),
        );
        $this->assertSame([$recent->id], $this->column($this->read('/app/v1/members', 'filter[leaving_date][gte][0]=2026-01-31', $reader), 'id'));
        $this->read('/app/v1/members', 'filter[entrance_date][gte][0]=2025-02-30', $reader)->assertStatus(400);
    }

    public function test_the_redirections_of_a_member_arrive_in_one_cell_and_are_filtered_by_their_kind(): void
    {
        $this->listingWith(1);
        $member = $this->member();
        $this->redirect($member, Message::DEBTOR);
        $this->redirect($member, Message::PAYMENT_NOTICE);
        $throughDevice = $this->member();
        $user = User::factory()->createOne(['member_id' => $throughDevice->id]);
        $this->message(Message::INTERRUPTED_MEMBERSHIP, IpAddress::factory()->createOne([
            'member_id' => null,
            'iface_id' => Iface::factory()->createOne(['device_id' => Device::factory()->createOne(['user_id' => $user->id])]),
        ]));

        $answer = $this->read('/app/v1/members', 'lang=cs&filter[redirect][is][0]='.Message::DEBTOR);

        $this->assertSame([$member->id], $this->column($answer, 'id'));
        $answer->assertJsonPath('data.0.redirect', 'DŽ, UP');
        $answer->assertJsonPath('data.0.redirect_text', fn (mixed $said): bool => is_string($said) && str_contains($said, 'Dlužník'));
        $this->assertSame(
            [$throughDevice->id],
            $this->column($this->read('/app/v1/members', 'filter[redirect][is][0]='.Message::INTERRUPTED_MEMBERSHIP.','.Message::FORMER_MEMBER), 'id'),
        );

        $without = $this->column($this->read('/app/v1/members', 'filter[redirect][is_not][0]='.Message::DEBTOR), 'id');
        $this->assertNotContains($member->id, $without);
        $this->assertContains($throughDevice->id, $without);
        $this->assertCount(Member::query()->count() - 1, $without);
        $this->read('/app/v1/members', 'filter[redirect][is][0]=1')->assertStatus(400);
    }

    public function test_a_big_debtor_is_among_the_kinds_of_redirection(): void
    {
        $this->listingWith(1);
        $member = $this->member();
        $this->redirect($member, Message::BIG_DEBTOR);
        $this->redirect($this->member(), Message::DEBTOR);

        $answer = $this->read('/app/v1/members', 'lang=cs&filter[redirect][is][0]='.Message::BIG_DEBTOR);
        $this->assertSame([$member->id], $this->column($answer, 'id'));
        $answer->assertJsonPath('data.0.redirect', 'VD');
    }

    public function test_the_names_and_the_places_are_suggested_and_picked(): void
    {
        $this->listingWith(1);
        $member = $this->member(['name' => 'Hledaný, s. r. o.']);
        $reader = $this->userWith('members.view');

        $this->read('/app/v1/members/filters/name/values', 'q=hledan', $reader)->assertJsonPath('data', [['value' => 'Hledaný, s. r. o.', 'count' => 1]]);
        $this->assertSame([$member->id], $this->column($this->read('/app/v1/members', 'filter[name][one_of][0]='.urlencode('Hledaný, s. r. o.')), 'id'));
        $this->read('/app/v1/members/filters/organization_identifier/values', reader: $reader)->assertNotFound();
        $this->read('/app/v1/members/filters/name/values', reader: $this->userWith('members.view.own'))->assertForbidden();
    }

    public function test_the_whitelist_counts_the_permanent_record_first_and_forgets_one_that_ran_out(): void
    {
        $this->listingWith(1);
        $both = $this->member();
        MembersWhitelist::factory()->createOne(['member_id' => $both->id, 'permanent' => false, 'since' => now()->subDay(), 'until' => now()->addDay()]);
        MembersWhitelist::factory()->createOne(['member_id' => $both->id, 'permanent' => true, 'since' => now()->subDay(), 'until' => now()->addYear()]);
        $expired = $this->member();
        MembersWhitelist::factory()->createOne(['member_id' => $expired->id, 'permanent' => true, 'since' => now()->subYear(), 'until' => now()->subDay()]);

        $answer = $this->read('/app/v1/members', 'filter[whitelisted][is][0]=1');

        $this->assertSame([$both->id], $this->column($answer, 'id'));
        $answer->assertJsonPath('data.0.whitelisted', 1);
        $this->assertContains($expired->id, $this->column($this->read('/app/v1/members', 'filter[whitelisted][is][0]=0'), 'id'));
    }

    public function test_an_interrupt_counts_only_while_its_fee_is_running(): void
    {
        $this->listingWith(1);
        $running = $this->member();
        $over = $this->member();
        $fee = Fee::factory()->createOne();
        $holder = $this->affiliationOf(...);

        foreach ([[$running, now()->subMonth(), now()->addMonth()], [$over, now()->subYear(), now()->subMonth()]] as [$member, $from, $to]) {
            MembershipInterrupt::factory()->createOne([
                'affiliation_id' => $holder($member)->id,
                'members_fee_id' => MembersFee::factory()->createOne([
                    'affiliation_id' => $holder($member)->id, 'fee_id' => $fee->id, 'activation_date' => $from, 'deactivation_date' => $to,
                ]),
            ]);
        }

        $this->assertSame([$running->id], $this->column($this->read('/app/v1/members', 'filter[membership_interrupt][is][0]=1'), 'id'));
        $this->assertContains($over->id, $this->column($this->read('/app/v1/members', 'filter[membership_interrupt][is][0]=0'), 'id'));
    }

    public function test_it_filters_by_the_cloud_the_members_addresses_lie_in(): void
    {
        $this->listingWith(1);
        $cloud = Cloud::factory()->createOne();
        $subnet = Subnet::factory()->createOne();
        DB::table('clouds_subnets')->insert(['cloud_id' => $cloud->id, 'subnet_id' => $subnet->id]);
        $inside = $this->member();
        IpAddress::factory()->createOne(['member_id' => $inside->id, 'subnet_id' => $subnet->id, 'iface_id' => Iface::factory()]);

        $this->assertSame([$inside->id], $this->column($this->read('/app/v1/members', 'filter[cloud][is][0]='.$cloud->id), 'id'));
        $this->assertNotContains($inside->id, $this->column($this->read('/app/v1/members', 'filter[cloud][is_not][0]='.$cloud->id), 'id'));
    }

    public function test_it_finds_a_member_by_the_login_of_any_of_its_users(): void
    {
        $reader = $this->userWith('members.view', 'users.view');
        $member = $this->member();
        User::factory()->createOne(['member_id' => $member->id, 'login' => 'prvni.uzivatel']);
        User::factory()->createOne(['member_id' => $member->id, 'login' => 'druhy.uzivatel']);

        $this->assertSame([$member->id], $this->column($this->read('/app/v1/members', 'filter[login][contains][0]=druhy', $reader), 'id'));
        $this->read('/app/v1/members', 'filter[added_by_login][contains][0]=x', $reader)->assertOk();
        $this->read('/app/v1/members', 'filter[added_by_login][contains][0]=x')->assertStatus(400);
        $this->read('/app/v1/members', 'filter[login][not_contains][0]=x')->assertStatus(400);
    }

    public function test_the_former_members_past_the_limit_are_those_the_menu_counts(): void
    {
        $reader = $this->userWith('members.view', 'members.delete');
        app(Settings::class)->set('member_former_limit_years', 5);
        $past = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => now()->subYears(6)]);
        $recent = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => now()->subYear()]);
        $this->member(['type' => Affiliation::FORMER, 'leaving_date' => null]);

        $this->assertSame([$past->id], $this->column($this->read('/app/v1/members', 'filter[former_past_limit][is][0]=1', $reader), 'id'));
        $this->assertContains($recent->id, $this->column($this->read('/app/v1/members', 'filter[former_past_limit][is][0]=0', $reader), 'id'));
        $this->actingAs($reader)->getJson('/app/v1/navigation/counts')
            ->assertJsonFragment(['name' => 'former_members', 'count' => 1]);
    }

    /** @return array<string, array{string, string, list<string>}> a right, and the column and the filters it opens */
    public static function fieldsBehindARight(): array
    {
        return [
            'entrance date' => ['members.entrance_date.view', 'entrance_date', ['filter[entrance_date][gte][0]=2025-01-01']],
            'leaving date' => ['members.leaving_date.view', 'leaving_date', ['filter[leaving_date][lte][0]=2025-01-01', 'filter[leaving_date][empty][0]=1']],
            'comment' => ['members.comment.view', 'comment', ['filter[comment][contains][0]=x', 'filter[comment][not_contains][0]=x', 'filter[comment][empty][0]=1']],
            'organization identifier' => ['members.organization_id.view', 'organization_identifier', ['filter[organization_identifier][contains][0]=x']],
            'VAT identifier' => ['members.vat_organization_identifier.view', 'vat_organization_identifier', ['filter[vat_organization_identifier][is][0]=x']],
        ];
    }

    /** @param  list<string>  $filters */
    #[DataProvider('fieldsBehindARight')]
    public function test_a_field_behind_a_right_is_neither_described_nor_sent_nor_filtered_without_it(
        string $permission,
        string $column,
        array $filters,
    ): void {
        $uri = $this->listingWith(1);
        $plain = $this->read($uri);

        $this->assertNotContains($column, $this->names($plain->json('meta.columns')));
        $this->assertNotContains($column, $this->names($plain->json('meta.filters')));
        $plain->assertJsonMissingPath('data.0.'.$column);
        $this->read($uri, 'sort='.$column)->assertStatus(400);

        $reader = $this->userWith('members.view', $permission);

        foreach ($filters as $filter) {
            $this->read($uri, $filter)->assertStatus(400);
            $this->read($uri, $filter, $reader)->assertOk();
        }

        $allowed = $this->read($uri, reader: $reader);

        $this->assertContains($column, $this->names($allowed->json('meta.columns')));
        $this->assertArrayHasKey($column, (array) $allowed->json('data.0'));
    }

    public function test_the_right_to_ones_own_field_does_not_open_it_for_everybody(): void
    {
        $reader = $this->userWith('members.view', 'members.entrance_date.view.own', 'members.leaving_date.view.own', 'members.comment.view.own');

        $answer = $this->read($this->listingWith(1), reader: $reader);

        $this->assertSame([], array_intersect(['entrance_date', 'leaving_date', 'comment'], $this->names($answer->json('meta.columns'))));
    }

    public function test_the_filters_behind_other_rights_are_refused_without_them(): void
    {
        $uri = $this->listingWith(1);

        $this->read($uri, 'filter[login][contains][0]=x')->assertStatus(400);
        $this->read($uri, 'filter[former_past_limit][is][0]=1')->assertStatus(400);
    }

    public function test_what_a_switched_off_part_of_the_system_shows_is_not_declared(): void
    {
        $this->disable(Module::Finance, Module::Notification);
        $settings = app(Settings::class);

        foreach (['redirection_enabled', 'networks_enabled', 'membership_interrupt_enabled', 'member_sequence_numbers_enabled'] as $key) {
            $settings->set($key, false);
        }

        $uri = $this->listingWith(1);
        $answer = $this->read($uri);
        $gone = ['balance', 'entrance_fee', 'variable_symbol', 'whitelisted', 'redirect', 'sequence_name', 'sequence_number'];

        $this->assertSame([], array_intersect($gone, $this->names($answer->json('meta.columns'))));
        $this->assertSame(
            [],
            array_intersect([...$gone, 'cloud', 'membership_interrupt'], $this->names($answer->json('meta.filters'))),
        );
        $this->assertSame([], array_intersect($gone, array_keys((array) $answer->json('data.0'))));
        $this->read($uri, 'filter[cloud][is][0]=1')->assertStatus(400);
        $this->assertTableAnswer($answer);
    }

    public function test_it_describes_its_columns_and_filters(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=cs', $this->userWith(...self::EVERY_FIELD))
            ->assertJsonPath('meta.key', 'members')
            ->assertJsonPath('meta.default_sort', ['id'])
            ->assertJsonPath('meta.mobile', [
                'title' => 'name', 'identifier' => 'id', 'badges' => ['type_name', 'redirect'],
                'lines' => ['sequence_number', 'town', 'balance', 'whitelisted'],
            ]);

        $this->assertSame([
            'id', 'sequence_name', 'sequence_number', 'registration', 'type_name', 'name', 'street', 'street_number', 'town',
            'quarter', 'balance', 'redirect', 'whitelisted', 'entrance_date', 'leaving_date', 'entrance_fee',
            'variable_symbol', 'comment', 'organization_identifier', 'vat_organization_identifier',
        ], $this->names($answer->json('meta.columns')));
        $this->assertSame([
            'id', 'sequence_name', 'sequence_number', 'registration', 'type_name', 'name', 'street', 'street_number', 'town',
            'quarter', 'balance', 'redirect', 'whitelisted', 'entrance_date', 'leaving_date', 'entrance_fee',
            'variable_symbol', 'comment', 'organization_identifier', 'vat_organization_identifier',
            'membership_interrupt', 'cloud', 'login', 'added_by_login', 'former_past_limit',
        ], $this->names($answer->json('meta.filters')));

        $this->assertSame(
            ['name' => 'name', 'label' => 'Jméno', 'type' => 'link', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false,
                'link' => ['resource' => 'members', 'key' => 'id']],
            $this->described($answer, 'columns', 'name'),
        );
        $this->assertFalse($this->described($answer, 'columns', 'comment')['visible']);
        $this->assertSame(
            ['name' => 'comment', 'label' => 'Komentář', 'type' => 'text',
                'operations' => ['contains', 'not_contains', 'is', 'is_not', 'one_of', 'not_one_of', 'empty', 'not_empty']],
            $this->described($answer, 'filters', 'comment'),
        );
        $this->assertSame(
            [['value' => 0, 'label' => 'Není'], ['value' => 1, 'label' => 'Trvale', 'tone' => 'success'], ['value' => 2, 'label' => 'Dočasně', 'tone' => 'warning']],
            $this->described($answer, 'filters', 'whitelisted')['options'],
        );
        $this->assertContains(
            ['value' => Message::DEBTOR, 'label' => 'Dlužník'],
            (array) $this->described($answer, 'filters', 'redirect')['options'],
        );
    }

    /** With one operator there is nothing to tell apart, and the listing is what it was. */
    public function test_the_operator_is_a_column_and_a_filter_only_where_there_are_several(): void
    {
        $answer = $this->read($this->listingWith(2));
        $this->assertNotContains('operator', $this->names($answer->json('meta.columns')));
        $answer->assertJsonMissingPath('data.0.operator')->assertJsonMissingPath('data.0.balances');
        $this->read('/app/v1/members', 'filter[operator][is][0]=1')->assertStatus(400);

        $firm = $this->firm();
        $answer = $this->read('/app/v1/members', 'lang=cs');
        $this->assertSame('Provozovatel', $this->described($answer, 'columns', 'operator')['label']);
        $this->assertContains(
            ['value' => $firm->id, 'label' => 'Vlára Net s.r.o.'],
            (array) $this->described($answer, 'filters', 'operator')['options'],
        );
    }

    /** One person is one row, whatever they are to how many operators. */
    public function test_a_member_of_two_operators_is_listed_once_with_the_affiliation_that_leads(): void
    {
        $firm = $this->firm();
        $member = $this->member(['type' => Affiliation::FORMER, 'entrance_date' => '2010-01-01']);
        $this->creditAccountOf($member, '15');
        $customer = $this->affiliate($member, ['type' => null, 'entrance_date' => '2025-01-01'], $firm);
        $this->creditAccountOf($customer, '-390');

        $answer = $this->read('/app/v1/members', 'filter[id][eq][0]='.$member->id, $this->userWith(...self::EVERY_FIELD))
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.entrance_date', '2025-01-01')
            ->assertJsonPath('data.0.balance', '-390.00');

        $association = (string) $this->association()->name;
        $answer->assertJsonPath('data.0.operator', 'Vlára Net s.r.o., '.$association)
            ->assertJsonPath('data.0.balances', [
                ['operator' => 'Vlára Net s.r.o.', 'balance' => '-390.00'],
                ['operator' => $association, 'balance' => '15.00'],
            ]);
        ContractSchema::assertMatches('app/members', $answer->getContent());
    }

    public function test_the_balances_name_the_older_account_of_each_operator_and_only_to_who_may_see_them(): void
    {
        $member = $this->member(['type' => null]);
        $this->creditAccountOf($member, '10');
        $this->creditAccountOf($member, '20');
        $this->affiliate($member, ['type' => null], $this->firm());

        $this->read('/app/v1/members', 'filter[id][eq][0]='.$member->id)
            ->assertJsonPath('data.0.balances', [['operator' => $this->association()->name, 'balance' => '10.00']]);

        $this->disable(Module::Finance);
        $this->read('/app/v1/members', 'filter[id][eq][0]='.$member->id)->assertJsonMissingPath('data.0.balances');
    }

    /** A filter is asked of every affiliation, and the row is the one that answered it. */
    public function test_the_filters_find_a_member_by_any_of_their_affiliations(): void
    {
        $firm = $this->firm();
        $member = $this->member(['type' => null]);
        $this->creditAccountOf($member, '15');
        $this->creditAccountOf($this->affiliate($member, ['type' => null], $firm), '-390');
        $this->member(['type' => null]);

        $owing = $this->read('/app/v1/members', 'filter[balance][lt][0]=0')->assertJsonPath('data.0.balance', '-390.00');
        $this->assertSame([$member->id], $this->column($owing, 'id'));

        $ofFirm = $this->read('/app/v1/members', 'filter[operator][is][0]='.$firm->id)->assertJsonPath('data.0.balance', '-390.00');
        $this->assertSame([$member->id], $this->column($ofFirm, 'id'));

        // Each condition holds for one and the same affiliation.
        $this->assertSame([], $this->column($this->read('/app/v1/members', 'filter[balance][gt][0]=0&filter[operator][is][0]='.$firm->id), 'id'));
    }

    /** Whoever is a customer of the firm besides being a member is not among those who are not its customers. */
    public function test_not_of_an_operator_is_asked_of_the_person(): void
    {
        $firm = $this->firm();
        $both = $this->member();
        $this->affiliate($both, [], $firm);
        $only = $this->member();

        $without = $this->column($this->read('/app/v1/members', 'filter[operator][is_not][0]='.$firm->id), 'id');

        $this->assertContains($only->id, $without);
        $this->assertContains($this->association()->id, $without);
        $this->assertNotContains($both->id, $without);
    }

    public function test_a_member_of_nobody_has_no_application(): void
    {
        $applied = $this->member(['registration' => true]);

        $answer = $this->read('/app/v1/members', 'filter[registration][is][0]=0');

        $this->assertContains($this->association()->id, $this->column($answer, 'id'));
        $this->assertNotContains($applied->id, $this->column($answer, 'id'));
        $this->assertNotContains(true, $this->column($answer, 'registration'));
    }

    public function test_the_pages_and_the_order_count_members_not_affiliations(): void
    {
        $firm = $this->firm();
        $reader = $this->listingReader();

        foreach (['Adam', 'Bára', 'Cyril', ...array_fill(0, 40, 'Aleš')] as $name) {
            $this->affiliate($this->member(['name' => $name]), [], $firm);
        }

        $first = $this->read('/app/v1/members', 'filter[operator][is][0]='.$firm->id.'&sort=-name&per_page=40', $reader)
            ->assertJsonPath('meta.total', 43)->assertJsonPath('meta.last_page', 2);
        $this->assertCount(40, $this->column($first, 'id'));
        $this->assertSame(['Cyril', 'Bára', 'Aleš'], array_slice($this->column($first, 'name'), 0, 3));

        $total = Member::query()->count();
        $all = $this->read('/app/v1/members', 'per_page=80', $reader)->assertJsonPath('meta.total', $total);
        $this->assertCount($total, collect($this->column($all, 'id'))->unique());
    }

    private function firm(): Operator
    {
        $this->listingReader();
        AnyOperator::id();

        return Operator::factory()->createOne(['member_id' => Member::factory()->createOne(['name' => 'Vlára Net s.r.o.'])->id]);
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $uri = $this->listingWith(2);
        $this->creditAccount($this->member(), '12.5');

        ContractSchema::assertMatches('app/members', $this->read($uri)->getContent());
        ContractSchema::assertMatches('app/members', $this->read($uri, reader: $this->userWith(...self::EVERY_FIELD))->getContent());
    }

    protected function listingWith(int $rows): string
    {
        $this->listingReader();

        while (Member::query()->count() < $rows) {
            $this->member(['type' => $this->type('Type '.Member::query()->count())]);
        }

        return '/app/v1/members';
    }

    protected function listingReader(): User
    {
        if (! $this->reader instanceof User) {
            $this->reader = $this->userWith('members.view');
            // The reader is of the association, so the members affiliated with it bring no other member along.
            Operator::factory()->createOne(['member_id' => $this->reader->member_id]);
        }

        return $this->reader;
    }

    protected function queryCeiling(): int
    {
        return 13;
    }

    /** A type of the members' group, translated, so a name read row by row would show in the number of queries. */
    private function type(string $value, ?string $czech = null): int
    {
        if (! EnumTypeName::query()->whereKey(EnumTypeName::MEMBER_TYPES)->exists()) {
            EnumTypeName::factory()->createOne(['id' => EnumTypeName::MEMBER_TYPES]);
        }

        Translation::factory()->createOne(['original_term' => $value, 'translated_term' => $czech ?? $value.' česky', 'lang' => 'cs']);

        return (int) EnumType::factory()->createOne(['value' => $value, 'type_id' => EnumTypeName::MEMBER_TYPES])->id;
    }

    private function creditAccount(Member $member, string $balance, ?int $thread = null): Account
    {
        return tap($this->creditAccountOf($member, $balance))->update(['comments_thread_id' => $thread]);
    }

    private function redirect(Member $member, int $type): void
    {
        $this->message($type, IpAddress::factory()->createOne(['member_id' => $member->id, 'iface_id' => Iface::factory()]));
    }

    private function message(int $type, IpAddress $address): void
    {
        DB::table('messages_ip_addresses')->insert([
            'message_id' => Message::factory()->createOne(['type' => $type])->id,
            'ip_address_id' => $address->id,
        ]);
    }
}
