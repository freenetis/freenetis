<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Ticket;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class TicketPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::TicketSystem->setting(), true);
    }

    /** The catalogue has an `own` variant of both, and the old version asks neither for a member's tickets. */
    #[DataProvider('rights')]
    public function test_a_ticket_is_added_and_changed_by_the_plain_right(string $ability, string $permission): void
    {
        $subject = $this->subjectOf($ability);

        $this->assertTrue($this->userWith($permission)->can($ability, $subject));
        $this->assertFalse($this->userWith($permission.'.own')->can($ability, $subject));
        $this->assertFalse($this->userWith('ticket_system.ticket.view')->can($ability, $subject));
    }

    #[DataProvider('rights')]
    public function test_a_reader_with_the_right_is_told_there_are_no_tickets_while_the_module_is_off(
        string $ability,
        string $permission,
    ): void {
        $subject = $this->subjectOf($ability);
        app(Settings::class)->set(Module::TicketSystem->setting(), false);

        $answer = Gate::forUser($this->userWith($permission))->inspect($ability, $subject);
        $this->assertFalse($answer->allowed());
        $this->assertSame(404, $answer->status());

        $answer = Gate::forUser($this->userWith('ticket_system.ticket.view'))->inspect($ability, $subject);
        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** The old version opens a ticket by the plain right, whoever the ticket belongs to. */
    public function test_a_ticket_is_opened_by_the_plain_right(): void
    {
        $reader = $this->userWith('ticket_system.ticket.view');
        $owner = $this->userWith('ticket_system.ticket.view.own');
        $foreign = Ticket::factory()->createOne();
        $own = Ticket::factory()->createOne(['member_id' => $owner->member_id, 'user_id' => $owner->id]);

        $this->assertTrue($reader->can('view', $foreign));
        $this->assertTrue($reader->can('view', $own));
        $this->assertFalse($owner->can('view', $own));
        $this->assertFalse($this->userWith('ticket_system.ticket.edit')->can('view', $foreign));

        app(Settings::class)->set(Module::TicketSystem->setting(), false);

        $this->assertSame(404, Gate::forUser($reader)->inspect('view', $foreign)->status());
        $this->assertNull(Gate::forUser($owner)->inspect('view', $own)->status());
        $this->assertFalse($owner->can('view', $own));
    }

    /** @return array<string, array{string, string}> */
    public static function rights(): array
    {
        return [
            'create' => ['create', 'ticket_system.ticket.new'],
            'update' => ['update', 'ticket_system.ticket.edit'],
        ];
    }

    /** @return Ticket|class-string<Ticket> */
    private function subjectOf(string $ability): Ticket|string
    {
        return $ability === 'create' ? Ticket::class : Ticket::factory()->createOne();
    }
}
