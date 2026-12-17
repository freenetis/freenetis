<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Member;
use App\Models\MembershipInterrupt;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class MembershipInterruptPolicyTest extends TestCase
{
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::MembershipInterrupt->setting(), true);
    }

    public function test_the_right_to_all_changes_the_interrupt_of_a_stranger(): void
    {
        $interrupt = $this->interrupt($this->member());

        $this->assertTrue($this->userWith('members.membership_interrupts.edit')->can('update', $interrupt));
        $this->assertFalse($this->userWith('members.view')->can('update', $interrupt));
    }

    /** An interrupt is the reader's own when it is one of their member's. */
    public function test_the_right_to_own_changes_the_interrupts_of_ones_own_member_only(): void
    {
        $own = $this->member();
        $owner = $this->grant(User::factory()->createOne(['member_id' => $own->id]), 'members.membership_interrupts.edit.own');

        $this->assertTrue($owner->can('update', $this->interrupt($own)));
        $this->assertFalse($owner->can('update', $this->interrupt($this->member())));
    }

    /** The old version asks without the member, so the right to one's own does not delete even one's own interrupt. */
    public function test_an_interrupt_is_deleted_by_the_plain_right_only(): void
    {
        $own = $this->member();
        $interrupt = $this->interrupt($own);
        $owner = $this->grant(
            User::factory()->createOne(['member_id' => $own->id]),
            'members.membership_interrupts.delete.own',
            'members.membership_interrupts.edit',
        );

        $this->assertTrue($this->userWith('members.membership_interrupts.delete')->can('delete', $interrupt));
        $this->assertFalse($owner->can('delete', $interrupt));
    }

    #[DataProvider('rights')]
    public function test_a_reader_with_the_right_is_told_there_are_no_interrupts_while_the_module_is_off(
        string $ability,
        string $permission,
    ): void {
        $interrupt = $this->interrupt($this->member());
        app(Settings::class)->set(Module::MembershipInterrupt->setting(), false);

        $answer = Gate::forUser($this->userWith($permission))->inspect($ability, $interrupt);
        $this->assertFalse($answer->allowed());
        $this->assertSame(404, $answer->status());

        $answer = Gate::forUser($this->userWith('members.view'))->inspect($ability, $interrupt);
        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** @return array<string, array{string, string}> */
    public static function rights(): array
    {
        return [
            'update' => ['update', 'members.membership_interrupts.edit'],
            'delete' => ['delete', 'members.membership_interrupts.delete'],
        ];
    }

    /** The policy reads the member from the row and asks the database nothing. */
    public function test_it_decides_from_the_row_alone(): void
    {
        $interrupt = new MembershipInterrupt(['member_id' => Member::ASSOCIATION + 1]);

        $this->assertTrue($this->userWith('members.membership_interrupts.edit')->can('update', $interrupt));
    }
}
