<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Cloud;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Device;
use App\Models\EnumType;
use App\Models\Fee;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembersWhitelist;
use App\Models\Message;
use App\Models\Subnet;
use App\Models\Translation;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * What a member's row says, after `Member_Model::get_all_members`.
 *
 * Everything that would multiply rows is aggregated beforehand; these
 * tests guard that no value got lost and that a filter sees all of them,
 * not the one the legacy app picked at random.
 */
class MemberListDataTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    public function test_the_type_of_a_member_is_the_name_from_the_catalogue(): void
    {
        $this->memberOfType('Regular member');

        $this->list()->assertJsonPath('data.table.data.datasource.0.type', 'Regular member');
    }

    /** The type name is translated from `translations`, not from language files. */
    public function test_the_type_is_translated_for_the_language_the_request_asks_for(): void
    {
        $this->memberOfType('Regular member');
        Translation::factory()->createOne([
            'original_term' => 'Regular member',
            'translated_term' => 'Řádný člen',
            'lang' => 'cs',
        ]);

        $this->list()->assertJsonPath('data.table.data.datasource.0.type', 'Regular member');

        $this->actingAs($this->reader())
            ->getJson('/app/v1/members/show_all', ['Accept-Language' => 'cs'])
            ->assertJsonPath('data.table.data.datasource.0.type', 'Řádný člen');
    }

    /**
     * Sorting by type means by its name: numbers in `enum_types` are not
     * alphabetical, so sorting by `type` would give an order nobody can see on
     * screen.
     */
    public function test_sorting_by_type_sorts_by_its_name_not_by_its_number(): void
    {
        $this->memberOfType('Zeta member', id: 10);
        $this->memberOfType('Alfa member', id: 20);

        $this->list('?g[members-show-all-grid][sort]=type&g[members-show-all-grid][dir]=asc')
            ->assertJsonPath('data.table.data.datasource.0.type', 'Alfa member');
    }

    /**
     * Every message type has its abbreviation and its sentence.
     *
     * The `CASE` branches and the labels are two halves of one thing joined by
     * position; if they slipped, a debtor would read "membership interrupt"
     * and nothing would fail.
     *
     * @param  int  $type  the legacy message type
     */
    #[DataProvider('redirections')]
    public function test_each_kind_of_redirection_is_named_as_the_old_version_names_it(
        int $type,
        string $shortcut,
        string $wording,
    ): void {
        $member = Member::factory()->createOne();
        $this->redirect($member, $type);

        $this->list()
            ->assertJsonPath('data.table.data.datasource.0.redirect', $shortcut)
            ->assertJsonPath('data.table.data.datasource.0.redirect_text', $wording);
    }

    /** @return list<array{int, string, string}> */
    public static function redirections(): array
    {
        return [
            [Message::INTERRUPTED_MEMBERSHIP, 'IM', 'Membership interrupt'],
            [Message::DEBTOR, 'DB', 'Debtor'],
            [Message::PAYMENT_NOTICE, 'PN', 'Payment notice'],
            [Message::UNALLOWED_CONNECTING_PLACE, 'UCP', 'Unallowed connecting place'],
            [Message::CONNECTION_TEST_EXPIRED, 'CE', 'Connection test expired'],
            [Message::FORMER_MEMBER, 'FM', 'Former member'],
            [Message::USER, 'UM', 'User message'],
        ];
    }

    public function test_several_redirections_of_one_member_arrive_in_one_cell(): void
    {
        $member = Member::factory()->createOne();
        $this->redirect($member, Message::DEBTOR);
        $this->redirect($member, Message::PAYMENT_NOTICE);

        $this->list()
            ->assertJsonPath('data.table.data.datasource.0.redirect', 'DB, PN')
            ->assertJsonPath('data.table.data.datasource.0.redirect_text', "Debtor, \nPayment notice");
    }

    /** A message hanging on a device's address belongs to the member of the device's user. */
    public function test_a_redirection_on_a_device_reaches_the_member_through_its_user(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne(['member_id' => $member->id]);
        $iface = Iface::factory()->createOne([
            'device_id' => Device::factory()->createOne(['user_id' => $user->id])->id,
        ]);
        $address = IpAddress::factory()->createOne(['iface_id' => $iface->id]);
        $this->message(Message::DEBTOR, $address);

        $this->list()->assertJsonPath('data.table.data.datasource.0.redirect', 'DB');
    }

    /**
     * The redirection filter asks for the type, not the aggregated text: a
     * substring of abbreviations depends on the label language and `5` would
     * find `15`, so the column is a list with the `has_any` operator.
     */
    public function test_filtering_by_the_kind_of_redirection_narrows_the_list(): void
    {
        $debtor = Member::factory()->createOne();
        $this->redirect($debtor, Message::DEBTOR);
        $this->redirect(Member::factory()->createOne(), Message::FORMER_MEMBER);

        $answer = $this->filtered('redirect_types', 'has_any', Message::DEBTOR);

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.id', $debtor->id);
    }

    /** A permanent whitelist is a stronger state than a temporary one, so it wins. */
    public function test_a_member_on_the_whitelist_twice_counts_as_permanent(): void
    {
        $member = Member::factory()->createOne();

        foreach ([false, true] as $permanent) {
            MembersWhitelist::factory()->createOne([
                'member_id' => $member->id,
                'permanent' => $permanent,
                'since' => now()->subDay(),
                'until' => now()->addDay(),
            ]);
        }

        $this->list()->assertJsonPath('data.table.data.datasource.0.whitelisted', 1);
    }

    public function test_a_whitelist_that_has_run_out_counts_as_none(): void
    {
        $member = Member::factory()->createOne();
        MembersWhitelist::factory()->createOne([
            'member_id' => $member->id,
            'permanent' => true,
            'since' => now()->subYear(),
            'until' => now()->subDay(),
        ]);

        $this->list()->assertJsonPath('data.table.data.datasource.0.whitelisted', 0);
    }

    /** A membership interrupt holds only for the time of the fee that carries it. */
    public function test_an_interrupt_shows_only_while_its_fee_is_running(): void
    {
        app(Settings::class)->set('membership_interrupt_enabled', true);
        $member = Member::factory()->createOne();
        $fee = MembersFee::factory()->createOne([
            'member_id' => $member->id,
            'fee_id' => Fee::factory(),
            'activation_date' => now()->subMonth(),
            'deactivation_date' => now()->addMonth(),
        ]);
        MembershipInterrupt::factory()->createOne(['member_id' => $member->id, 'members_fee_id' => $fee->id]);

        $this->filtered('membership_interrupt', 'eq', true)
            ->assertJsonCount(1, 'data.table.data.datasource');

        $fee->update(['deactivation_date' => now()->subWeek()]);

        $this->filtered('membership_interrupt', 'eq', true)
            ->assertJsonCount(0, 'data.table.data.datasource');
    }

    /** The legacy app picked one of several symbols at random and the filter found only that one. */
    public function test_the_filter_finds_the_second_variable_symbol_of_an_account(): void
    {
        $account = $this->creditAccount(Member::factory()->createOne());

        foreach (['111', '222'] as $symbol) {
            VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => $symbol]);
        }

        $this->filtered('variable_symbol', 'contains', '222')
            ->assertOk()
            ->assertJsonCount(1, 'data.table.data.datasource');
    }

    public function test_the_filter_finds_a_member_by_the_login_of_any_of_its_users(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'login' => 'prvni']);
        $second = User::factory()->createOne(['member_id' => $member->id, 'login' => 'druhy']);
        $reader = $this->userWith('members.view', 'users.view');

        $this->byLogin($reader, 'druhy')->assertJsonCount(1, 'data.table.data.datasource');

        $second->delete();

        $this->byLogin($reader, 'druhy')->assertJsonCount(0, 'data.table.data.datasource');
    }

    /**
     * Only who may view users may ask whose login X is: the login is not
     * visible in the listing, and a column the user has no right to is not
     * declared.
     */
    public function test_the_login_filter_is_refused_to_someone_who_may_not_see_users(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'login' => 'tajny']);

        $answer = $this->filtered('login', 'contains', 'tajny');

        $answer->assertOk()->assertJsonPath(
            'data.table.data.incomplete_filter.0.reason',
            'takový sloupec grid neposílá',
        );
    }

    /**
     * The balance bubble carries the account's comments, newest first, in the
     * legacy shape: "Příjmení Jméno (datum):\nText".
     */
    public function test_the_comments_of_the_account_arrive_in_the_shape_the_tooltip_expects(): void
    {
        $member = Member::factory()->createOne();
        $thread = CommentsThread::factory()->createOne();
        $this->creditAccount($member, $thread->id);
        $author = User::factory()->createOne(['member_id' => $member->id, 'name' => 'Jan', 'surname' => 'Novák']);

        Comment::factory()->createOne([
            'comments_thread_id' => $thread->id,
            'user_id' => $author->id,
            'text' => 'Starší',
            'datetime' => '2026-01-01 10:00:00',
        ]);
        Comment::factory()->createOne([
            'comments_thread_id' => $thread->id,
            'user_id' => $author->id,
            'text' => 'Novější',
            'datetime' => '2026-02-01 10:00:00',
        ]);

        $this->list()->assertJsonPath(
            'data.table.data.datasource.0.a_comment',
            "Novák Jan (2026-02-01):\nNovější\n\nNovák Jan (2026-01-01):\nStarší",
        );
    }

    /**
     * A translation stored twice does not double the member.
     *
     * `translations` has no unique index on term and language, and the
     * production copy has twelve pairs twice; a direct join would list such a
     * member twice. The legacy app hid it with `GROUP BY q.id`, which the
     * derived table lacks.
     */
    public function test_a_term_translated_twice_still_lists_the_member_once(): void
    {
        $this->memberOfType('Regular member');

        foreach (['Řádný člen', 'Řádný člen (jinak)'] as $translation) {
            Translation::factory()->createOne([
                'original_term' => 'Regular member',
                'translated_term' => $translation,
                'lang' => 'cs',
            ]);
        }

        $this->actingAs($this->reader())
            ->getJson('/app/v1/members/show_all', ['Accept-Language' => 'cs'])
            ->assertJsonCount(2, 'data.table.data.datasource');
    }

    /** A member's second credit account does not double them in the listing either. */
    public function test_a_second_credit_account_still_lists_the_member_once(): void
    {
        $member = Member::factory()->createOne();
        $credit = AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);

        foreach (['10.00', '20.00'] as $balance) {
            Account::factory()->createOne([
                'member_id' => $member->id,
                'account_attribute_id' => $credit->id,
                'balance' => $balance,
            ]);
        }

        $this->list()
            ->assertJsonCount(2, 'data.table.data.datasource')
            ->assertJsonPath('data.table.data.datasource.0.balance', '10.00');
    }

    /** The area is joined only when filtered by: it costs six tables. */
    public function test_filtering_by_the_cloud_narrows_the_list(): void
    {
        $member = Member::factory()->createOne();
        $cloud = Cloud::factory()->createOne(['name' => 'Sever']);
        $subnet = Subnet::factory()->createOne();
        DB::table('clouds_subnets')->insert(['cloud_id' => $cloud->id, 'subnet_id' => $subnet->id]);
        IpAddress::factory()->createOne([
            'subnet_id' => $subnet->id,
            'member_id' => $member->id,
            'iface_id' => Iface::factory(),
        ]);

        Member::factory()->createOne();

        $answer = $this->filtered('cloud', 'has_any', $cloud->id);

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.id', $member->id);
    }

    /**
     * The member listing has no "Delete member" action, as in the legacy app.
     *
     * There the action hangs on `is_former_for_more_than_limit_years`, which
     * calls `test::object_has_attributes($item, 'type', 'leaving_date')` with
     * two strings instead of an array and so is always `false`
     * (`helpers/test.php`). The action is never drawn and
     * `members/delete_former` refuses direct access on the same condition.
     * Until reviving it is decided, it is offered not even to a long-gone
     * former member.
     */
    public function test_the_list_offers_no_way_to_delete_a_member(): void
    {
        app(Settings::class)->set('member_former_limit_years', 5);
        Member::factory()->createOne(['type' => Member::FORMER, 'leaving_date' => now()->subYears(6)]);
        $admin = $this->userWith('members.view', 'members.delete');

        $rows = (array) $this->actingAs($admin)->getJson('/app/v1/members/show_all')
            ->json('data.table.data.datasource');

        $this->assertNotSame([], $rows);

        foreach ($rows as $row) {
            $id = is_array($row) && is_numeric($row['id'] ?? null) ? (int) $row['id'] : 0;

            $this->assertNotContains('members/delete_former', $this->targetsOf($rows, $id));
        }
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return list<string>
     */
    private function targetsOf(array $rows, int $id): array
    {
        foreach ($rows as $row) {
            if (! is_array($row) || ($row['id'] ?? null) !== $id) {
                continue;
            }

            return array_values(array_map(
                static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null)
                    ? dirname($action['url'])
                    : '',
                (array) ($row['actions'] ?? []),
            ));
        }

        return [];
    }

    private function memberOfType(string $value, ?int $id = null): Member
    {
        $type = EnumType::factory()->createOne(array_filter([
            'id' => $id,
            'value' => $value,
        ], static fn (mixed $one): bool => $one !== null));

        return Member::factory()->createOne(['type' => $type->id]);
    }

    private function creditAccount(Member $member, ?int $thread = null): Account
    {
        return Account::factory()->createOne([
            'member_id' => $member->id,
            'comments_thread_id' => $thread,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
        ]);
    }

    private function redirect(Member $member, int $type): void
    {
        $this->message($type, IpAddress::factory()->createOne([
            'member_id' => $member->id,
            'iface_id' => Iface::factory(),
        ]));
    }

    private function message(int $type, IpAddress $address): void
    {
        $message = Message::factory()->createOne(['type' => $type]);

        DB::table('messages_ip_addresses')->insert([
            'message_id' => $message->id,
            'ip_address_id' => $address->id,
        ]);
    }

    /** @return TestResponse<JsonResponse> */
    private function list(string $query = ''): TestResponse
    {
        return $this->actingAs($this->reader())->getJson('/app/v1/members/show_all'.$query);
    }

    /** @return TestResponse<JsonResponse> */
    private function byLogin(User $reader, string $login): TestResponse
    {
        return $this->actingAs($reader)->getJson('/app/v1/members/show_all?'.http_build_query([
            'g' => ['members-show-all-grid' => ['filter' => [
                'match' => 'all',
                'conditions' => [['field' => 'login', 'op' => 'contains', 'value' => $login]],
            ]]],
        ]));
    }

    /** @return TestResponse<JsonResponse> */
    private function filtered(string $field, string $operator, mixed $value): TestResponse
    {
        return $this->list('?'.http_build_query([
            'g' => ['members-show-all-grid' => ['filter' => [
                'match' => 'all',
                'conditions' => [['field' => $field, 'op' => $operator, 'value' => $value]],
            ]]],
        ]));
    }

    private function reader(): User
    {
        return $this->reader ??= $this->userWith('members.view');
    }
}
