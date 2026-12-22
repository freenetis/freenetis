<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Fees;

use App\Domain\Fees\Actions\RecalculateFees;
use App\Domain\Fees\FeeImpact;
use App\Exceptions\Conflict;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Fee;
use App\Models\MembersFee;
use App\Models\Operator;
use App\Models\Transfer;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\MakesDeductions;
use Tests\TestCase;

class RecalculateFeesTest extends TestCase
{
    use MakesDeductions;
    use RefreshDatabase;

    private Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set('deduct_day', 15);
        $this->operator = $this->newOperator('Sdružení');
    }

    public function test_deductions_that_are_right_leave_nothing_to_write(): void
    {
        $this->assertNull($this->plan($this->affiliationOf($this->payingMember($this->operator))));
    }

    public function test_only_what_differs_is_written_and_the_rest_keeps_its_text_and_author(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));
        $regular = Fee::query()->where('operator_id', $this->operator->id)->firstOrFail();
        $half = Fee::factory()->createOne(['operator_id' => $this->operator->id, 'type_id' => $regular->type_id, 'fee' => 175, 'name' => 'Poloviční']);
        MembersFee::factory()->createOne(['affiliation_id' => $affiliation->id, 'fee_id' => $half->id, 'activation_date' => '2026-05-01', 'deactivation_date' => '2026-05-31']);
        $kept = Transfer::query()->where('type', TransferKind::MemberFee)->whereDate('datetime', '2026-04-15')->firstOrFail();
        $author = User::factory()->createOne();

        $impact = $this->plan($affiliation);
        $this->assertInstanceOf(FeeImpact::class, $impact);
        $this->assertSame(['-2750.00', '-2575.00'], [$impact->before, $impact->after]);
        app(RecalculateFees::class)->write([$impact], $author->id);

        $this->assertSame(
            ['2026-02-15 350.00', '2026-03-15 350.00', '2026-04-15 350.00', '2026-05-15 175.00', '2026-06-15 350.00'],
            $this->deductions($affiliation, TransferKind::MemberFee),
        );
        $this->assertSame(['Původní text', null], [$kept->refresh()->text, $kept->user_id]);
        $new = Transfer::query()->where('text', 'Poloviční')->firstOrFail();
        $this->assertSame([$author->id, null, $this->operator->id], [$new->user_id, $new->member_id, $new->operator_id]);
        $this->assertSame(['-2575.00', '1575.00', '1000.00'], [
            $impact->account->refresh()->balance,
            $this->accountOf($this->operator, AccountAttribute::OPERATING)->balance,
            $this->accountOf($this->operator, AccountAttribute::INFRASTRUCTURE)->balance,
        ]);
        $this->assertNull($this->plan($affiliation));
    }

    /** An insert holds a share of the account it names, which another writer's lock of that account waits for. */
    public function test_the_accounts_are_locked_before_the_first_deduction_is_written(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));
        $affiliation->update(['entrance_fee' => 500]);
        $impact = $this->plan($affiliation);
        $this->assertInstanceOf(FeeImpact::class, $impact);
        $statements = [];
        DB::listen(static function (QueryExecuted $query) use (&$statements): void {
            $statements[] = $query->sql;
        });

        app(RecalculateFees::class)->write([$impact], null);

        $this->assertStringContainsString('from "accounts"', $statements[0]);
        $this->assertStringEndsWith('order by "id" asc for update', $statements[0]);
        $this->assertStringStartsWith('delete from "transfers"', $statements[1]);
    }

    public function test_a_deduction_to_another_account_or_twice_on_a_day_goes(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));
        $credit = $affiliation->creditAccount()->firstOrFail();
        $this->deduct($credit, TransferKind::MemberFee, '2026-03-15', 350);
        Transfer::query()->where('type', TransferKind::EntranceFee)->update(['destination_id' => $this->accountOf($this->operator, AccountAttribute::OPERATING)->id]);

        $impact = $this->plan($affiliation);

        $this->assertInstanceOf(FeeImpact::class, $impact);
        $this->assertSame([[1, 1], [1, 0]], array_map(static fn ($change): array => [count($change->removed), count($change->added)], $impact->changes));
    }

    public function test_it_goes_up_to_the_last_day_of_the_same_operator_only(): void
    {
        $firm = $this->newOperator('Firma');
        $this->payingMember($firm);
        $affiliation = $this->affiliate($this->payingMember($this->operator), ['type' => 2, 'entrance_date' => '2026-05-01'], $firm);
        $this->creditAccountOf($affiliation);
        $this->deduct($this->affiliationOf($this->payingMember($this->operator))->creditAccount()->firstOrFail(), TransferKind::MemberFee, '2026-08-15', 350);

        $impact = $this->plan($affiliation);

        $this->assertInstanceOf(FeeImpact::class, $impact);
        $this->assertSame(['2026-05-15', '2026-06-15'], array_column($impact->changes[0]->added, 'day'));
        $this->assertSame($this->accountOf($firm, AccountAttribute::OPERATING)->id, $impact->changes[0]->destination);
    }

    public function test_an_applicant_is_deducted_nothing_and_a_former_member_until_leaving(): void
    {
        $applicant = $this->affiliationOf($this->payingMember($this->operator));
        $former = $this->affiliationOf($this->payingMember($this->operator));
        $applicant->update(['type' => Affiliation::APPLICANT]);
        $former->update(['type' => Affiliation::FORMER, 'leaving_date' => '2026-04-20']);

        $this->assertSame('0.00', $this->plan($applicant)?->after);
        $this->assertSame('-2050.00', $this->plan($former)?->after);
    }

    public function test_without_a_credit_account_there_is_nothing_to_deduct_from(): void
    {
        $this->payingMember($this->operator);

        $this->assertNull($this->plan($this->affiliationOf($this->member(['type' => 2, 'entrance_date' => '2026-01-20'], $this->operator))));
    }

    public function test_an_operator_without_the_account_is_told(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));
        $this->accountOf($this->operator, AccountAttribute::OPERATING)->update(['account_attribute_id' => 211000]);

        $this->expectException(Conflict::class);
        $this->plan($affiliation);
    }

    private function plan(Affiliation $affiliation): ?FeeImpact
    {
        return app(RecalculateFees::class)->plan($affiliation->refresh(), TransferKind::EntranceFee, TransferKind::MemberFee);
    }
}
