<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Models\Affiliation;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\Feature\Http\Tables\Fixtures\MemberProbeActions;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * The actions of a record's page are declared like those of a row and
 * offered by the same Policy methods.
 */
class RecordActionsTest extends TestCase
{
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        Lang::addLines([
            'members.actions.edit' => 'Upravit člena',
            'members.actions.end_membership' => 'Ukončit členství',
            'members.confirm.end_membership' => 'Opravdu ukončit členství?',
        ], 'cs');
        app()->setLocale('cs');
        app(Settings::class)->set(Module::MembershipInterrupt->setting(), true);
    }

    public function test_a_reader_with_no_right_is_offered_nothing(): void
    {
        $actions = MemberProbeActions::for($this->userWith('users.view'), $this->member());

        $this->assertSame([], $actions->names());
        $this->assertSame([], $actions->meta());
    }

    public function test_it_names_and_describes_the_actions_the_policy_allows_in_the_declared_order(): void
    {
        $actions = MemberProbeActions::for($this->userWith('members.view', 'members.edit', 'members.name.edit', 'members.comment.view'), $this->member());

        $this->assertSame(['edit', 'end_membership', 'archive'], $actions->names());
        $this->assertSame([
            [
                'name' => 'edit', 'label' => 'Upravit člena', 'icon' => 'edit', 'scope' => 'record', 'kind' => 'form',
                'uri' => 'members/{id}/edit', 'target' => 'page', 'after' => 'none',
            ],
            [
                'name' => 'end_membership', 'label' => 'Ukončit členství', 'icon' => 'cancel', 'scope' => 'record',
                'kind' => 'request', 'uri' => 'members/{id}/membership-end', 'method' => 'POST', 'target' => 'page',
                'after' => 'reload', 'confirm' => 'Opravdu ukončit členství?', 'tone' => 'danger',
            ],
            [
                // The agenda has no text of its own for these two, so the shared ones are used.
                'name' => 'archive', 'label' => 'Archivovat', 'icon' => 'archive', 'scope' => 'record', 'kind' => 'request',
                'uri' => 'members/{id}', 'method' => 'DELETE', 'target' => 'page', 'after' => 'none',
                'confirm' => 'Chcete tento záznam archivovat? Z výpisu zmizí, dokud ho neobnovíte.',
            ],
        ], $actions->meta());
    }

    /** The Policy decides over the record, so its state takes an action away and leaves the others. */
    public function test_the_state_of_the_record_takes_an_action_away(): void
    {
        $editor = $this->userWith('members.view', 'members.edit', 'members.name.edit');

        $this->assertSame(
            ['edit', 'end_membership'],
            MemberProbeActions::for($editor, $this->member())->names(),
        );
        $this->assertSame(
            ['end_membership'],
            MemberProbeActions::for($editor, $this->member(['type' => Affiliation::FORMER]))->names(),
        );
        $this->assertSame(
            ['edit'],
            MemberProbeActions::for($editor, $this->member(['type' => Affiliation::APPLICANT]))->names(),
        );
    }

    public function test_the_names_and_the_descriptions_always_agree(): void
    {
        $actions = MemberProbeActions::for($this->userWith('members.comment.view'), $this->member());

        $this->assertSame(['archive'], $actions->names());
        $this->assertSame($actions->names(), array_column($actions->meta(), 'name'));
    }
}
