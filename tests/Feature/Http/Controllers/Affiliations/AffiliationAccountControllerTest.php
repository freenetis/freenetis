<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Affiliations;

use App\Models\Affiliation;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Enums\TransferKind;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Transfer;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/affiliations/{affiliation}/account`, the money between a member and one operator.
 */
class AffiliationAccountControllerTest extends TestCase
{
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Finance->setting(), true);
    }

    public function test_a_guest_is_asked_to_sign_in(): void
    {
        $this->getJson('/app/v1/affiliations/'.$this->affiliationOf($this->member())->id.'/account')->assertUnauthorized();
    }

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $this->account($this->member(), reader: $this->userWith())->assertForbidden();
    }

    public function test_it_answers_404_for_an_affiliation_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/affiliations/9999/account')->assertNotFound();
    }

    public function test_a_reader_with_the_own_right_reads_the_account_of_their_own_member_only(): void
    {
        $own = $this->member();
        $reader = $this->grant(User::factory()->createOne(['member_id' => $own->id]), 'members.view.own');

        $this->account($own, reader: $reader)->assertOk();
        $this->account($this->member(), reader: $reader)->assertForbidden();
    }

    public function test_the_own_right_reaches_every_affiliation_of_ones_own_and_no_other(): void
    {
        $own = $this->member();
        $firm = Operator::factory()->createOne();
        $second = $this->affiliate($own, [], $firm);
        $foreign = $this->affiliate($this->member(), [], $firm);
        $reader = $this->grant(User::factory()->createOne(['member_id' => $own->id]), 'members.view.own');

        $this->actingAs($reader)->getJson('/app/v1/affiliations/'.$second->id.'/account')->assertOk();
        $this->actingAs($reader)->getJson('/app/v1/affiliations/'.$foreign->id.'/account')->assertForbidden();
    }

    public function test_the_account_of_an_archived_member_is_not_there(): void
    {
        $member = $this->member();
        $this->creditAccountOf($member);
        $affiliation = $this->affiliationOf($member);
        $member->delete();

        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/affiliations/'.$affiliation->id.'/account')->assertNotFound();
    }

    /** The old version looks up no account with the finance module off. */
    public function test_a_reader_with_the_right_is_told_there_is_no_such_thing_while_finance_is_off(): void
    {
        $member = $this->member();
        $this->creditAccountOf($member);
        app(Settings::class)->set(Module::Finance->setting(), false);

        $this->account($member, 'lang=cs')->assertNotFound()->assertExactJson(['message' => 'Záznam neexistuje.']);
    }

    /** The right comes before the module, so a reader without it does not learn which modules the installation runs. */
    public function test_a_reader_without_the_right_is_not_told_about_the_module(): void
    {
        $member = $this->member();
        app(Settings::class)->set(Module::Finance->setting(), false);

        $this->account($member, 'lang=cs', $this->userWith())
            ->assertForbidden()
            ->assertExactJson(['message' => 'K tomuhle nemáte oprávnění.']);
    }

    /** Each operator has its own money with the member. */
    public function test_each_affiliation_of_a_member_has_its_own_account(): void
    {
        $member = $this->member(['entrance_fee' => '1000.00']);
        $first = $this->creditAccountOf($member, '100.00');
        $other = $this->affiliate($member, [], Operator::factory()->createOne());
        $second = $this->creditAccountOf($other, '-390.00');

        $this->account($member)->assertJsonPath('data.account.id', $first->id)->assertJsonPath('data.entrance_fee', '1000.00');
        $this->account($other)
            ->assertJsonPath('data.account.id', $second->id)
            ->assertJsonPath('data.account.balance', '-390.00')
            ->assertJsonPath('data.entrance_fee', null);
    }

    public function test_it_says_what_the_member_owes_on_entering(): void
    {
        $member = $this->member(['entrance_fee' => '1500.00', 'debt_payment_rate' => '250.50']);
        $account = $this->creditAccountOf($member, '1500.00');

        $this->account($member)
            ->assertOk()
            ->assertJsonPath('data.entrance_fee', '1500.00')
            ->assertJsonPath('data.debt_payment_rate', '250.50')
            ->assertJsonPath('data.account.id', $account->id)
            ->assertJsonPath('data.account.balance', '1500.00')
            ->assertJsonStructure(['data' => [
                'entrance_fee',
                'debt_payment_rate',
                'account' => ['id', 'name', 'balance', 'comments_thread_id', 'entrance_fee_paid', 'variable_symbols', 'comments'],
            ]]);
    }

    /** A member with no credit account still owes an entrance fee, so the fee stands beside a null. */
    public function test_a_member_without_a_credit_account_gets_the_fee_and_no_account(): void
    {
        $member = $this->member(['entrance_fee' => '500.00']);

        $this->account($member)
            ->assertOk()
            ->assertJsonPath('data.entrance_fee', '500.00')
            ->assertJsonPath('data.account', null);
    }

    public function test_what_was_paid_towards_the_entrance_fee_is_a_sum(): void
    {
        $member = $this->member();
        $account = $this->creditAccountOf($member);

        foreach (['100.00', '250.50'] as $amount) {
            Transfer::factory()->createOne([
                'origin_id' => $account->id,
                'type' => TransferKind::EntranceFee,
                'amount' => $amount,
            ]);
        }

        $this->account($member)->assertJsonPath('data.account.entrance_fee_paid', '350.50');
    }

    /** Nothing paid is zero, not a key that quietly disappears. */
    public function test_nothing_paid_towards_the_entrance_fee_is_zero(): void
    {
        $member = $this->member();
        $this->creditAccountOf($member);

        $this->account($member)->assertJsonPath('data.account.entrance_fee_paid', '0.00');
    }

    /** The old version takes the first by id, while an eager-loaded `hasOne` would keep the last row of the set. */
    public function test_a_member_with_two_credit_accounts_gets_the_first(): void
    {
        $member = $this->member();
        $first = $this->creditAccountOf($member, '100.00');
        $this->creditAccountOf($member, '900.00');

        $this->account($member)
            ->assertJsonPath('data.account.id', $first->id)
            ->assertJsonPath('data.account.balance', '100.00');
    }

    public function test_the_account_brings_its_variable_symbols(): void
    {
        $member = $this->member();
        $account = $this->creditAccountOf($member);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '9001']);

        $this->account($member)->assertJsonPath('data.account.variable_symbols.0.variable_symbol', '9001');
    }

    public function test_the_account_carries_the_notes_left_on_it_newest_first(): void
    {
        $member = $this->member();
        $thread = CommentsThread::factory()->createOne();
        $account = $this->creditAccountOf($member);
        $account->update(['comments_thread_id' => $thread->id]);
        $author = User::factory()->createOne(['name' => 'Jan', 'surname' => 'Novák']);

        foreach (['2025-01-01 10:00:00' => 'Starší', '2026-01-01 10:00:00' => 'Novější'] as $when => $text) {
            Comment::factory()->createOne([
                'comments_thread_id' => $thread->id,
                'user_id' => $author->id,
                'text' => $text,
                'datetime' => $when,
            ]);
        }

        $this->account($member)
            ->assertJsonPath('data.account.comments_thread_id', $thread->id)
            ->assertJsonPath('data.account.comments.0.text', 'Novější')
            ->assertJsonPath('data.account.comments.0.datetime', '2026-01-01T10:00:00+01:00')
            ->assertJsonPath('data.account.comments.0.user.name', 'Jan Novák')
            ->assertJsonPath('data.account.comments.1.text', 'Starší');
    }

    public function test_an_account_with_no_thread_has_no_notes(): void
    {
        $member = $this->member();
        $this->creditAccountOf($member);

        $this->account($member)->assertJsonPath('data.account.comments', []);
    }

    public function test_it_carries_neither_actions_nor_abilities_yet(): void
    {
        $member = $this->member();
        $this->creditAccountOf($member);

        $this->account($member, reader: $this->userWith('members.view', 'accounts.transfers.view', 'accounts.transfers.new'))
            ->assertJsonMissingPath('data.abilities')
            ->assertJsonMissingPath('data.account.abilities');
    }

    /** The notes come with their authors in one go, however many there are. */
    public function test_the_account_asks_the_database_a_bounded_number_of_times(): void
    {
        $reader = $this->userWith('members.view');
        $member = $this->member();
        $thread = CommentsThread::factory()->createOne();
        $account = $this->creditAccountOf($member);
        $account->update(['comments_thread_id' => $thread->id]);

        foreach (range(1, 6) as $index) {
            Comment::factory()->createOne([
                'comments_thread_id' => $thread->id,
                'user_id' => User::factory()->createOne()->id,
                'datetime' => now()->subDays($index),
            ]);
            VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '900'.$index]);
        }

        $this->account($member, reader: $reader)->assertOk();

        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $this->account($member, reader: $reader)->assertOk()->assertJsonCount(6, 'data.account.comments');

        $this->assertLessThanOrEqual(9, $queries, "The account asked {$queries} queries.");
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $member = $this->member(['entrance_fee' => '1500.00', 'debt_payment_rate' => '250.00']);
        $thread = CommentsThread::factory()->createOne();
        $account = $this->creditAccountOf($member, '320.50');
        $account->update(['comments_thread_id' => $thread->id, 'name' => 'Novákovi']);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '9001']);
        Transfer::factory()->createOne(['origin_id' => $account->id, 'type' => TransferKind::EntranceFee, 'amount' => '100.00']);
        Comment::factory()->createOne([
            'comments_thread_id' => $thread->id,
            'user_id' => User::factory()->createOne(['name' => 'Jan', 'surname' => 'Novák'])->id,
            'text' => 'Zaplatí příští měsíc',
            'datetime' => '2026-01-01 10:00:00',
        ]);

        $full = $this->account($member)
            ->assertJsonCount(1, 'data.account.variable_symbols')
            ->assertJsonCount(1, 'data.account.comments');

        ContractSchema::assertMatches('app/affiliationAccount', $full->getContent());

        // A member without a credit account, whose fee stands beside a null.
        ContractSchema::assertMatches('app/affiliationAccount', $this->account($this->member())->getContent());
    }

    /** @return TestResponse<JsonResponse> */
    private function account(Member|Affiliation $holder, string $query = '', ?User $reader = null): TestResponse
    {
        return $this->actingAs($reader ?? $this->userWith('members.view'))
            ->getJson('/app/v1/affiliations/'.($holder instanceof Affiliation ? $holder : $this->affiliationOf($holder))->id.'/account'.($query === '' ? '' : '?'.$query));
    }
}
