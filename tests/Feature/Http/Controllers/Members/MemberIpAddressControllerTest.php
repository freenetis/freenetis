<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\MembersWhitelist;
use App\Models\Message;
use App\Models\User;
use App\Support\Modules\Module;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/ip-addresses`, the addresses of a member
 * and the redirection standing on each.
 */
class MemberIpAddressControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enable(Module::Networks, Module::Notification, Module::Redirection);
    }

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith())->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->read('/app/v1/members/9999/ip-addresses')->assertNotFound();
    }

    /** Redirection stands on networks and notifications, so it is off while either of them is. */
    #[DataProvider('modulesItStandsOn')]
    public function test_a_reader_with_the_right_is_told_there_is_no_such_thing_while_the_module_is_off(Module $module): void
    {
        $uri = $this->listingWith(1);
        $this->disable($module);

        $this->read($uri, 'lang=cs')->assertNotFound()->assertExactJson(['message' => 'Záznam neexistuje.']);
    }

    /** @return array<string, array{Module}> */
    public static function modulesItStandsOn(): array
    {
        return [
            'redirection' => [Module::Redirection],
            'networks' => [Module::Networks],
            'notification' => [Module::Notification],
        ];
    }

    /** The right comes before the module, so a reader without it does not learn which modules the installation runs. */
    public function test_a_reader_without_the_right_is_not_told_about_the_module(): void
    {
        $uri = $this->listingWith(1);
        $this->disable(Module::Redirection);

        $this->read($uri, 'lang=cs', $this->userWith())
            ->assertForbidden()
            ->assertExactJson(['message' => 'K tomuhle nemáte oprávnění.']);
    }

    /** An address is a member's own, or it hangs on a device of one of their users. */
    public function test_it_lists_both_ways_an_address_belongs_to_the_member(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne(['member_id' => $member->id]);
        $iface = Iface::factory()->createOne([
            'device_id' => Device::factory()->createOne(['user_id' => $user->id])->id,
        ]);

        IpAddress::factory()->createOne(['iface_id' => $iface->id, 'ip_address' => '10.0.0.2']);
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        IpAddress::factory()->createOne(['ip_address' => '10.0.0.3']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.default_sort', ['ip_address', 'id']);

        $this->assertSame(['10.0.0.1', '10.0.0.2'], $this->column($answer, 'ip_address'));
    }

    /** @param  list<string>  $expected */
    #[DataProvider('sorts')]
    public function test_it_sorts_by_every_column_that_says_it_may_be_sorted(string $sort, array $expected): void
    {
        $member = Member::factory()->createOne();

        foreach (['10.0.0.10', '10.0.0.9', '192.168.1.1'] as $address) {
            IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => $address]);
        }

        $answer = $this->read('/app/v1/members/'.$member->id.'/ip-addresses', 'sort='.$sort);

        $this->assertSame($expected, $this->column($answer, 'ip_address'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function sorts(): array
    {
        return [
            'id' => ['id', ['10.0.0.10', '10.0.0.9', '192.168.1.1']],
            'id descending' => ['-id', ['192.168.1.1', '10.0.0.9', '10.0.0.10']],
            // An address is ordered as an address, not as the text it is written with.
            'address' => ['ip_address', ['10.0.0.9', '10.0.0.10', '192.168.1.1']],
            'address descending' => ['-ip_address', ['192.168.1.1', '10.0.0.10', '10.0.0.9']],
        ];
    }

    public function test_the_redirection_is_shown_but_not_sorted_by(): void
    {
        $this->read($this->listingWith(1), 'sort=redirection')->assertStatus(400);
    }

    /** The column is `inet`, which is searched as the text it is written with. */
    public function test_it_searches_the_address(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '192.168.1.1']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/ip-addresses', 'filter[search]=192.168');

        $this->assertSame(['192.168.1.1'], $this->column($answer, 'ip_address'));
    }

    public function test_it_describes_its_columns(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=cs')
            ->assertJsonPath('meta.key', 'members.ip_addresses')
            ->assertJsonPath('meta.filters', [])
            ->assertJsonPath('meta.mobile', [
                'title' => 'ip_address', 'identifier' => 'id', 'badges' => [], 'lines' => ['redirection'],
            ]);

        $this->assertSame([
            ['name' => 'id', 'label' => 'ID', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'ip_address', 'label' => 'IP adresa', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false],
            ['name' => 'redirection', 'label' => 'Přesměrování', 'type' => 'text', 'sortable' => false, 'searchable' => false, 'visible' => true, 'hideable' => true],
        ], $answer->json('meta.columns'));
    }

    public function test_it_labels_its_columns_in_english_too(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=en');

        $this->assertSame(
            ['ID', 'IP address', 'Redirection'],
            array_column((array) $answer->json('meta.columns'), 'label'),
        );
    }

    /**
     * Whether the member is on the whitelist is a state of the member, so one value answers for the listing.
     *
     * @param  list<array{permanent: bool, since: string, until: string}>  $entries
     * @param  array<string, string>  $cs
     */
    #[DataProvider('whitelists')]
    public function test_the_summary_says_whether_the_member_is_on_the_whitelist(array $entries, array $cs, string $en): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        foreach ($entries as $entry) {
            MembersWhitelist::factory()->createOne([
                'member_id' => $member->id,
                'permanent' => $entry['permanent'],
                'since' => Carbon::parse($entry['since']),
                'until' => Carbon::parse($entry['until']),
            ]);
        }

        $uri = '/app/v1/members/'.$member->id.'/ip-addresses';

        $this->read($uri, 'lang=cs')->assertJsonPath('meta.summary', [$cs]);
        $this->read($uri, 'lang=en')->assertJsonPath('meta.summary.0.value', $en);
    }

    /** @return array<string, array{list<array{permanent: bool, since: string, until: string}>, array<string, string>, string}> */
    public static function whitelists(): array
    {
        $off = ['name' => 'whitelisted', 'label' => 'Bílá listina', 'value' => 'není na bílé listině'];
        $permanent = ['name' => 'whitelisted', 'label' => 'Bílá listina', 'value' => 'trvale', 'tone' => 'success'];
        $temporary = ['name' => 'whitelisted', 'label' => 'Bílá listina', 'value' => 'dočasně', 'tone' => 'success'];

        return [
            'a member off the whitelist' => [[], $off, 'not on the whitelist'],
            'an entry that has run out does not count' => [
                [['permanent' => true, 'since' => '-1 year', 'until' => '-1 day']],
                $off,
                'not on the whitelist',
            ],
            'a temporary entry' => [
                [['permanent' => false, 'since' => '-1 day', 'until' => '+1 day']],
                $temporary,
                'temporary',
            ],
            'a permanent entry beats a temporary one' => [
                [
                    ['permanent' => false, 'since' => '-1 day', 'until' => '+1 day'],
                    ['permanent' => true, 'since' => '-1 day', 'until' => '+1 day'],
                ],
                $permanent,
                'permanent',
            ],
        ];
    }

    public function test_an_address_with_no_message_carries_no_redirection(): void
    {
        $this->read($this->listingWith(1))->assertJsonPath('data.0.redirection', null);
    }

    public function test_an_address_appears_once_however_many_messages_it_carries(): void
    {
        [$member, $address] = $this->memberWithAddress();
        $this->messageOn($address, 'Upomínka', selfCancel: 0);
        $this->messageOn($address, 'Zrušení', selfCancel: 1);

        $this->read('/app/v1/members/'.$member->id.'/ip-addresses')->assertJsonCount(1, 'data');
    }

    /** The message that cancels itself wins, and of those the oldest. */
    public function test_the_message_that_cancels_itself_is_the_one_that_shows(): void
    {
        [$member, $address] = $this->memberWithAddress();
        $this->messageOn($address, 'Upomínka', selfCancel: 0);
        $message = $this->messageOn($address, 'Zrušení', selfCancel: 1, type: Message::DEBTOR);

        $this->read('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('data.0.redirection.name', 'Zrušení')
            ->assertJsonPath('data.0.redirection.message_id', $message->id)
            ->assertJsonPath('data.0.redirection.type', Message::DEBTOR);
    }

    public function test_the_older_of_two_self_cancelling_messages_wins(): void
    {
        [$member, $address] = $this->memberWithAddress();
        $this->messageOn($address, 'Novější', selfCancel: 1, at: now());
        $this->messageOn($address, 'Starší', selfCancel: 1, at: now()->subYear());

        $this->read('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('data.0.redirection.name', 'Starší');
    }

    /** The moment lives on the pivot, which casts nothing unless its class says so. */
    public function test_the_moment_of_activation_is_written_with_its_offset(): void
    {
        [$member, $address] = $this->memberWithAddress();
        $this->messageOn($address, 'Upomínka', selfCancel: 1, at: Carbon::parse('2026-03-01 08:30:00', 'Europe/Prague'));

        $this->read('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('data.0.redirection.activated_at', '2026-03-01T08:30:00+01:00');
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        [$member, $address] = $this->memberWithAddress();
        $this->messageOn($address, 'Upomínka', selfCancel: 1, type: Message::DEBTOR);
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.2']);
        MembersWhitelist::factory()->createOne([
            'member_id' => $member->id, 'permanent' => true, 'since' => now()->subDay(), 'until' => now()->addDay(),
        ]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.summary.0.tone', 'success');

        ContractSchema::assertMatches('app/memberIpAddresses', $answer->getContent());

        // The summary of a member off the whitelist has no tone, which the schema has to take as well.
        ContractSchema::assertMatches('app/memberIpAddresses', $this->read($this->listingWith(1))->getContent());
    }

    /** @return list<int> */
    protected function pageSizes(): array
    {
        return [20, 40, 60, 80, 100];
    }

    protected function listingWith(int $rows): string
    {
        $member = Member::factory()->createOne();

        foreach (range(1, $rows) as $index) {
            $address = IpAddress::factory()->createOne([
                'member_id' => $member->id,
                'ip_address' => '10.'.($member->id % 250).'.0.'.$index,
            ]);

            // Every other address is redirected, so the messages are loaded for rows that have them.
            if ($index % 2 === 0) {
                $this->messageOn($address, 'Upomínka '.$index, selfCancel: 1);
            }
        }

        return '/app/v1/members/'.$member->id.'/ip-addresses';
    }

    protected function listingReader(): User
    {
        return $this->userWith('members.view');
    }

    protected function queryCeiling(): int
    {
        return 8;
    }

    /** @return array{Member, IpAddress} */
    private function memberWithAddress(): array
    {
        $member = Member::factory()->createOne();

        return [$member, IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1'])];
    }

    private function messageOn(
        IpAddress $address,
        string $name,
        int $selfCancel,
        ?CarbonInterface $at = null,
        int $type = Message::USER,
    ): Message {
        $message = Message::factory()->createOne([
            'name' => $name,
            'self_cancel' => $selfCancel,
            'type' => $type,
        ]);

        DB::table('messages_ip_addresses')->insert([
            'message_id' => $message->id,
            'ip_address_id' => $address->id,
            'datetime' => $at ?? now(),
        ]);

        return $message;
    }
}
