<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\Affiliation;
use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\Operator;
use App\Models\User;
use App\Support\Modules\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/membership-interrupts`.
 */
class MemberInterruptControllerTest extends TestCase
{
    use ListingCases;
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enable(Module::MembershipInterrupt);
    }

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith())->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->read('/app/v1/members/9999/membership-interrupts')->assertNotFound();
    }

    public function test_a_reader_with_the_right_is_told_there_is_no_such_thing_while_the_module_is_off(): void
    {
        $uri = $this->listingWith(1);
        $this->disable(Module::MembershipInterrupt);

        $this->read($uri, 'lang=cs')->assertNotFound()->assertExactJson(['message' => 'Záznam neexistuje.']);
    }

    /** The right comes before the module, so a reader without it does not learn which modules the installation runs. */
    public function test_a_reader_without_the_right_is_not_told_about_the_module(): void
    {
        $uri = $this->listingWith(1);
        $this->disable(Module::MembershipInterrupt);

        $this->read($uri, 'lang=cs', $this->userWith())
            ->assertForbidden()
            ->assertExactJson(['message' => 'K tomuhle nemáte oprávnění.']);
    }

    /** An applicant has no membership to interrupt, so the part does not exist for them. */
    public function test_an_applicant_has_no_such_part(): void
    {
        $reader = $this->listingReader();
        $applicant = $this->member(['type' => Affiliation::APPLICANT]);

        $this->read('/app/v1/members/'.$applicant->id.'/membership-interrupts', reader: $reader)->assertNotFound();
        $this->read('/app/v1/members/'.$applicant->id.'/membership-interrupts', reader: $this->userWith())
            ->assertForbidden();
    }

    public function test_it_lists_the_interrupts_of_that_member_only_oldest_first(): void
    {
        $member = $this->member();
        $first = $this->interruptOf($member);
        $this->interruptOf($this->member());
        $second = $this->interruptOf($member);

        $answer = $this->read('/app/v1/members/'.$member->id.'/membership-interrupts')
            ->assertJsonPath('meta.default_sort', ['id']);

        $this->assertSame([$first->id, $second->id], $this->column($answer, 'id'));
    }

    /** The page has one listing for the member; with several operators each row says whose membership it interrupts. */
    public function test_with_several_operators_each_interrupt_names_its_own(): void
    {
        $member = $this->member();
        $this->interruptOf($member);
        $firm = Operator::factory()->createOne(['member_id' => Member::factory()->createOne(['name' => 'Vlára Net s.r.o.'])->id]);
        $this->interruptOf($this->affiliate($member, [], $firm));

        $answer = $this->read('/app/v1/members/'.$member->id.'/membership-interrupts');

        $this->assertSame([$this->association()->name, 'Vlára Net s.r.o.'], $this->column($answer, 'operator'));
        ContractSchema::assertMatches('app/memberInterrupts', $answer->getContent());
    }

    /** @param  list<string>  $expected  the notes in the order the sort gives */
    #[DataProvider('sorts')]
    public function test_it_sorts_by_every_column_that_says_it_may_be_sorted(string $sort, array $expected): void
    {
        $member = $this->member();
        $this->interruptOf($member, ['comment' => 'ends', 'end_after_interrupt_end' => true]);
        $this->interruptOf($member, ['comment' => 'goes on', 'end_after_interrupt_end' => false]);
        $this->interruptOf($member, ['comment' => 'ends too', 'end_after_interrupt_end' => true]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/membership-interrupts', 'sort='.$sort);

        $this->assertSame($expected, $this->column($answer, 'comment'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function sorts(): array
    {
        return [
            'id' => ['id', ['ends', 'goes on', 'ends too']],
            'id descending' => ['-id', ['ends too', 'goes on', 'ends']],
            'whether it ends the membership' => ['end_after_interrupt_end,id', ['goes on', 'ends', 'ends too']],
            'the same, descending' => ['-end_after_interrupt_end,id', ['ends', 'ends too', 'goes on']],
        ];
    }

    /** The dates live on the fee the interrupt is kept as, so the listing shows them and does not sort by them. */
    #[DataProvider('columnsNotSorted')]
    public function test_the_dates_and_the_note_are_not_sorted_by(string $column): void
    {
        $this->read($this->listingWith(1), 'sort='.$column)->assertStatus(400);
    }

    /** @return array<string, array{string}> */
    public static function columnsNotSorted(): array
    {
        return ['from' => ['from'], 'to' => ['to'], 'comment' => ['comment']];
    }

    public function test_it_searches_the_note(): void
    {
        $member = $this->member();
        $this->interruptOf($member, ['comment' => 'Odjezd do zahraničí']);
        $this->interruptOf($member, ['comment' => 'Nemoc']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/membership-interrupts', 'filter[search]=ZAHRANIČÍ');

        $this->assertSame(['Odjezd do zahraničí'], $this->column($answer, 'comment'));
    }

    public function test_it_describes_its_columns(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=cs')
            ->assertJsonPath('meta.key', 'members.membership_interrupts')
            ->assertJsonPath('meta.filters', [])
            ->assertJsonPath('meta.summary', [])
            ->assertJsonPath('meta.mobile', [
                'title' => 'from', 'identifier' => 'id', 'badges' => [], 'lines' => ['to', 'comment'],
            ]);

        $this->assertSame([
            ['name' => 'id', 'label' => 'ID', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'from', 'label' => 'Od', 'type' => 'date', 'sortable' => false, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'to', 'label' => 'Do', 'type' => 'date', 'sortable' => false, 'searchable' => false, 'visible' => true, 'hideable' => true],
            [
                'name' => 'end_after_interrupt_end', 'label' => 'Ukončí členství', 'type' => 'boolean',
                'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true,
            ],
            ['name' => 'comment', 'label' => 'Poznámka', 'type' => 'text', 'sortable' => false, 'searchable' => true, 'visible' => true, 'hideable' => true],
        ], $answer->json('meta.columns'));
    }

    public function test_it_labels_its_columns_in_english_too(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=en');

        $this->assertSame(
            ['ID', 'From', 'To', 'Ends the membership', 'Note'],
            array_column((array) $answer->json('meta.columns'), 'label'),
        );
    }

    /** An interrupt lasts as long as the fee period it hangs on, so the dates come from that fee. */
    public function test_an_interrupt_shows_the_period_of_its_fee(): void
    {
        $member = $this->member();
        $this->interruptOf(
            $member,
            ['comment' => 'Odjezd', 'end_after_interrupt_end' => true],
            ['activation_date' => '2025-01-01', 'deactivation_date' => '2025-06-30'],
        );

        $this->read('/app/v1/members/'.$member->id.'/membership-interrupts')
            ->assertJsonPath('data.0.from', '2025-01-01')
            ->assertJsonPath('data.0.to', '2025-06-30')
            ->assertJsonPath('data.0.comment', 'Odjezd')
            ->assertJsonPath('data.0.end_after_interrupt_end', true);
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $member = $this->member();
        $this->interruptOf(
            $member,
            ['comment' => 'Odjezd', 'end_after_interrupt_end' => true],
            ['activation_date' => '2025-01-01', 'deactivation_date' => '2025-06-30'],
        );
        $this->interruptOf($member, ['comment' => null], ['deactivation_date' => null]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/membership-interrupts')->assertJsonCount(2, 'data');

        ContractSchema::assertMatches('app/memberInterrupts', $answer->getContent());
    }

    protected function listingWith(int $rows): string
    {
        $member = $this->member();

        foreach (range(1, $rows) as $index) {
            $this->interruptOf($member, ['comment' => 'Přerušení '.$index]);
        }

        return '/app/v1/members/'.$member->id.'/membership-interrupts';
    }

    protected function listingReader(): User
    {
        return $this->userWith('members.view');
    }

    protected function queryCeiling(): int
    {
        return 9;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $period
     */
    private function interruptOf(Member|Affiliation $holder, array $attributes = [], array $period = []): MembershipInterrupt
    {
        $affiliation = $holder instanceof Affiliation ? $holder : $this->affiliationOf($holder);

        return MembershipInterrupt::factory()->createOne([
            'affiliation_id' => $affiliation->id,
            'members_fee_id' => MembersFee::factory()->createOne([
                'affiliation_id' => $affiliation->id,
                'fee_id' => Fee::factory()->createOne(['operator_id' => $affiliation->operator_id])->id,
                ...$period,
            ])->id,
            'end_after_interrupt_end' => false,
            ...$attributes,
        ]);
    }
}
