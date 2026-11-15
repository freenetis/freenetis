<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\MembersWhitelist;
use App\Models\Message;
use App\Models\User;
use App\Support\Settings\Settings;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\AssertsTableFields;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/ip-addresses` — the addresses of a member
 * and the redirections standing on them.
 */
class MemberIpAddressControllerTest extends TestCase
{
    use AssertsTableFields;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set('redirection_enabled', true);
    }

    public function test_it_waits_for_the_setting_that_allows_redirections(): void
    {
        $member = Member::factory()->createOne();

        app(Settings::class)->set('redirection_enabled', false);

        // A setting that is off is not the same answer as "you may not see
        // this", so the reader is told which one it is.
        $this->listing($member, '?lang=cs')
            ->assertForbidden()
            ->assertJsonPath('message', 'Přesměrování tahle instalace nevede.');
    }

    /**
     * An address belongs to a member two ways: it is theirs, or it hangs
     * on a device of one of their users. In the production copy 6606 of
     * 11336 addresses are reached only the second way.
     */
    public function test_it_lists_both_ways_an_address_belongs_to_the_member(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne(['member_id' => $member->id]);
        $iface = Iface::factory()->createOne([
            'device_id' => Device::factory()->createOne(['user_id' => $user->id])->id,
        ]);

        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        IpAddress::factory()->createOne(['iface_id' => $iface->id, 'ip_address' => '10.0.0.2']);
        IpAddress::factory()->createOne(['ip_address' => '10.0.0.3']);

        $answer = $this->listing($member);

        $answer->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(['10.0.0.1', '10.0.0.2'], $this->addresses($answer));
    }

    public function test_an_address_appears_once_however_many_messages_it_carries(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->messageOn($address, 'Upomínka', selfCancel: 0);
        $this->messageOn($address, 'Zrušení', selfCancel: 1);

        $this->listing($member)->assertJsonCount(1, 'data');
    }

    /**
     * The message that cancels itself wins; of those, the oldest. The old
     * version grouped by the address and showed whichever one came back.
     */
    public function test_the_message_that_cancels_itself_is_the_one_that_shows(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->messageOn($address, 'Upomínka', selfCancel: 0);
        $this->messageOn($address, 'Zrušení', selfCancel: 1);

        $this->listing($member)->assertJsonPath('data.0.redirection.name', 'Zrušení');
    }

    /**
     * The moment a redirection was activated lives on the pivot, and a
     * pivot does not cast its attributes by itself — without a pivot class
     * it would travel as the driver returned it, microseconds and offset
     * and all.
     */
    public function test_the_moment_of_activation_arrives_as_a_plain_timestamp(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->messageOn($address, 'Upomínka', selfCancel: 1);

        $activatedAt = $this->listing($member)->json('data.0.redirection.activated_at');

        $this->assertIsString($activatedAt);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $activatedAt);
    }

    public function test_every_field_a_row_carries_is_one_the_page_may_offer(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->assertFieldsDescribeTheRows($this->listing($member));
    }

    /** Of two messages that both cancel themselves, the older one stands. */
    public function test_the_older_of_two_self_cancelling_messages_wins(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->messageOn($address, 'Novější', selfCancel: 1, at: now());
        $this->messageOn($address, 'Starší', selfCancel: 1, at: now()->subYear());

        $this->listing($member)->assertJsonPath('data.0.redirection.name', 'Starší');
    }

    /**
     * The kind of message is what says there is a redirection at all — the
     * page decides on `type` and shows nothing without it.
     */
    public function test_the_redirection_names_the_kind_of_message(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->messageOn($address, 'Upomínka', selfCancel: 1, type: 2);

        $this->listing($member)->assertJsonPath('data.0.redirection.type', 2);
    }

    /** A whitelist that has run out is not a whitelist. */
    public function test_a_whitelist_that_has_expired_does_not_count(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        MembersWhitelist::factory()->createOne([
            'member_id' => $member->id,
            'permanent' => true,
            'since' => now()->subYear(),
            'until' => now()->subDay(),
        ]);

        $this->listing($member)->assertJsonPath('meta.whitelisted', 0);
    }

    public function test_an_address_with_no_message_carries_no_redirection(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->listing($member)->assertJsonPath('data.0.redirection', null);
    }

    /** A permanent entry beats a temporary one; it is the stronger state. */
    public function test_a_permanent_whitelist_wins_over_a_temporary_one(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        foreach ([false, true] as $permanent) {
            MembersWhitelist::factory()->createOne([
                'member_id' => $member->id,
                'permanent' => $permanent,
                'since' => now()->subDay(),
                'until' => now()->addDay(),
            ]);
        }

        $this->listing($member)->assertJsonPath('meta.whitelisted', 1);
    }

    public function test_a_member_off_the_whitelist_is_a_zero(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->listing($member)->assertJsonPath('meta.whitelisted', 0);
    }

    /** Over a thousand addresses the old version refuses the bulk activation. */
    public function test_the_bulk_activation_stops_at_a_thousand_addresses(): void
    {
        $member = Member::factory()->createOne();
        $reader = $this->userWith('members.view', 'redirect.new');

        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $rows = [];
        foreach (range(2, 999) as $last) {
            $rows[] = [
                'member_id' => $member->id,
                'ip_address' => '10.'.intdiv($last, 256).'.'.($last % 256).'.1',
            ];
        }
        DB::table('ip_addresses')->insert($rows);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('meta.abilities.activate_redirection', true);

        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.9.9.9']);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('meta.abilities.activate_redirection', false);
    }

    /**
     * `meta.fields` offers the address for searching, so asking for it must
     * answer rather than fail. The column is `inet`, which a filter written
     * as `LOWER(column) LIKE …` cannot touch at all.
     */
    public function test_it_filters_by_the_address_itself(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '192.168.1.1']);

        $this->listing($member, '?filter[ip_address]=192.168')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ip_address', '192.168.1.1');
    }

    public function test_the_abilities_follow_the_readers_rights(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->listing($member)
            ->assertJsonPath('meta.abilities.activate_redirection', false)
            ->assertJsonPath('meta.abilities.cancel_redirection', false);

        $reader = $this->userWith('members.view', 'redirect.delete');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('meta.abilities.cancel_redirection', true);
    }

    public function test_it_pages_and_orders_by_the_address(): void
    {
        $member = Member::factory()->createOne();

        foreach ([3, 1, 2] as $last) {
            IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.'.$last]);
        }

        $answer = $this->listing($member, '?per_page=2');

        $answer->assertJsonPath('meta.total', 3);
        $this->assertSame(['10.0.0.1', '10.0.0.2'], $this->addresses($answer));
    }

    private function messageOn(
        IpAddress $address,
        string $name,
        int $selfCancel,
        ?CarbonInterface $at = null,
        int $type = 1,
    ): void {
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
    }

    /**
     * @param  TestResponse<JsonResponse>  $answer
     * @return list<mixed>
     */
    private function addresses(TestResponse $answer): array
    {
        return array_values(array_map(
            static fn (mixed $row): mixed => is_array($row) ? $row['ip_address'] : null,
            (array) $answer->json('data'),
        ));
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view', 'ticket_system.ticket.view'))
            ->getJson('/app/v1/members/9999/ip-addresses')
            ->assertNotFound();
    }

    /**
     * Looking at what a redirected address shows is a right of its own —
     * the old version hangs a whole column on it
     * (`members.php:2008`).
     */
    public function test_the_preview_of_a_redirection_has_a_right_of_its_own(): void
    {
        $member = Member::factory()->createOne();

        $this->listing($member)->assertJsonPath('meta.abilities.preview_redirection', false);

        $this->actingAs($this->userWith('members.view', 'messages.member.view'))
            ->getJson('/app/v1/members/'.$member->id.'/ip-addresses')
            ->assertJsonPath('meta.abilities.preview_redirection', true);
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(Member $member, string $query = ''): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'/ip-addresses'.$query);
    }
}
