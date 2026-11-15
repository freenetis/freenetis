<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\AssertsTableFields;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/membership-interrupts`.
 */
class MemberInterruptControllerTest extends TestCase
{
    use AssertsTableFields;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set('membership_interrupt_enabled', true);
    }

    public function test_it_waits_for_the_setting_that_allows_interruptions(): void
    {
        $member = Member::factory()->createOne();

        app(Settings::class)->set('membership_interrupt_enabled', false);

        $this->listing($member, '?lang=cs')
            ->assertForbidden()
            ->assertJsonPath('message', 'Přerušení členství tahle instalace nevede.');
    }

    /**
     * The right is asked first, so a reader who may not see the member is
     * told that and nothing else — not which modules this installation
     * runs.
     */
    public function test_a_reader_without_the_right_is_not_told_about_the_module(): void
    {
        $member = Member::factory()->createOne();

        app(Settings::class)->set('membership_interrupt_enabled', false);

        $this->actingAs($this->userWith())
            ->getJson('/app/v1/members/'.$member->id.'/membership-interrupts?lang=cs')
            ->assertForbidden()
            ->assertJsonPath('message', 'This action is unauthorized.');
    }

    public function test_it_says_what_may_be_done_with_an_interruption(): void
    {
        $member = Member::factory()->createOne();
        $editor = $this->userWith(
            'members.view',
            'members.membership_interrupts.new',
            'members.membership_interrupts.edit',
        );

        $this->actingAs($editor)
            ->getJson('/app/v1/members/'.$member->id.'/membership-interrupts')
            ->assertJsonPath('meta.abilities.add', true)
            ->assertJsonPath('meta.abilities.edit', true)
            ->assertJsonPath('meta.abilities.delete', false);
    }

    public function test_a_reader_who_may_only_look_is_offered_nothing(): void
    {
        $member = Member::factory()->createOne();

        $this->listing($member)
            ->assertJsonPath('meta.abilities.add', false)
            ->assertJsonPath('meta.abilities.edit', false)
            ->assertJsonPath('meta.abilities.delete', false);
    }

    /**
     * An interruption lasts as long as the fee period it hangs on, so the
     * dates come from that fee and not from the interrupt itself.
     */
    public function test_an_interruption_shows_the_period_of_its_fee(): void
    {
        $member = Member::factory()->createOne();
        $fee = MembersFee::factory()->createOne([
            'member_id' => $member->id,
            'fee_id' => Fee::factory()->createOne()->id,
            'activation_date' => '2025-01-01',
            'deactivation_date' => '2025-06-30',
        ]);
        MembershipInterrupt::factory()->createOne([
            'member_id' => $member->id,
            'members_fee_id' => $fee->id,
            'comment' => 'Odjezd',
            'end_after_interrupt_end' => true,
        ]);

        $this->listing($member)
            ->assertOk()
            ->assertJsonPath('data.0.from', '2025-01-01')
            ->assertJsonPath('data.0.to', '2025-06-30')
            ->assertJsonPath('data.0.comment', 'Odjezd')
            ->assertJsonPath('data.0.end_after_interrupt_end', true);
    }

    public function test_every_field_a_row_carries_is_one_the_page_may_offer(): void
    {
        $member = Member::factory()->createOne();
        MembershipInterrupt::factory()->createOne([
            'member_id' => $member->id,
            'members_fee_id' => MembersFee::factory()->createOne([
                'member_id' => $member->id,
                'fee_id' => Fee::factory()->createOne()->id,
            ])->id,
        ]);

        $this->assertFieldsDescribeTheRows($this->listing($member));
    }

    public function test_it_lists_the_interruptions_of_that_member_only(): void
    {
        $member = Member::factory()->createOne();
        $other = Member::factory()->createOne();

        foreach ([$member, $other] as $owner) {
            MembershipInterrupt::factory()->createOne([
                'member_id' => $owner->id,
                'members_fee_id' => MembersFee::factory()->createOne([
                    'member_id' => $owner->id,
                    'fee_id' => Fee::factory()->createOne()->id,
                ])->id,
            ]);
        }

        $this->listing($member)->assertJsonCount(1, 'data');
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view', 'ticket_system.ticket.view'))
            ->getJson('/app/v1/members/9999/membership-interrupts')
            ->assertNotFound();
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(Member $member, string $query = ''): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'/membership-interrupts'.$query);
    }
}
