<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Members\AffiliationActions;
use App\Http\Tables\Members\MainUserActions;
use App\Http\Tables\Members\MemberActions;
use App\Http\Tables\Network\VlanActions;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\RecordActions;
use App\Http\Tables\Users\UserActions;
use App\Models\Affiliation;
use App\Models\Member;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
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
                'section' => ['name' => 'record', 'label' => 'Údaje', 'order' => 0], 'prominent' => true,
            ],
            [
                'name' => 'end_membership', 'label' => 'Ukončit členství', 'icon' => 'cancel', 'scope' => 'record',
                'kind' => 'request', 'uri' => 'members/{id}/membership-end', 'method' => 'POST', 'target' => 'page',
                'after' => 'reload', 'confirm' => 'Opravdu ukončit členství?', 'tone' => 'danger',
                'section' => ['name' => 'membership', 'label' => 'Členství', 'order' => 2],
            ],
            [
                // The agenda has no text of its own for these two, so the shared ones are used.
                'name' => 'archive', 'label' => 'Archivovat', 'icon' => 'archive', 'scope' => 'record', 'kind' => 'request',
                'uri' => 'members/{id}', 'method' => 'DELETE', 'target' => 'page', 'after' => 'none',
                'confirm' => 'Chcete tento záznam archivovat? Z výpisu zmizí, dokud ho neobnovíte.',
                'section' => ['name' => 'archive', 'label' => 'Archiv', 'order' => 3],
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

    public function test_an_action_of_a_record_stands_in_a_section(): void
    {
        $this->expectException(LogicException::class);

        Action::make('ping')->scope(Action::SCOPE_RECORD)->form('ping')->toMeta('Ping', null);
    }

    /**
     * Every action a page declares, whoever reads it: the section it stands in, `*` where it has a button beside the menu.
     *
     * @param  class-string<RecordActions<Model>>  $class
     * @param  class-string<Model>  $model
     * @param  array<string, string>  $expected
     */
    #[DataProvider('pages')]
    public function test_the_actions_of_a_page_stand_in_their_sections(string $class, string $model, array $expected): void
    {
        $declared = new ReflectionMethod($class, 'actions')->invoke($class::for($this->userWith(), new $model));
        $this->assertIsArray($declared);

        $placed = [];

        foreach ($declared as $action) {
            $this->assertInstanceOf(Action::class, $action);
            $meta = $action->toMeta('label', 'question');
            $section = $meta['section'];
            $this->assertIsArray($section);
            $this->assertIsString($section['name']);
            $placed[$action->name] = $section['name'].(isset($meta['prominent']) ? '*' : '');
        }

        $this->assertSame($expected, $placed);
    }

    /** @return array<string, array{class-string, class-string, array<string, string>}> */
    public static function pages(): array
    {
        $archive = ['archive' => 'archive', 'restore' => 'archive', 'delete' => 'archive'];
        $account = ['edit' => 'record*', 'change_password' => 'access', 'change_application_password' => 'access'];

        return [
            'member' => [MemberActions::class, Member::class, [
                'edit' => 'record*', 'notification_settings' => 'record', 'add_affiliation' => 'membership',
                'restore' => 'archive', 'delete' => 'archive',
            ]],
            'affiliation' => [AffiliationActions::class, Affiliation::class, [
                'approve' => 'membership', 'refuse' => 'membership', 'end' => 'membership', 'restore' => 'membership',
                'export_pdf' => 'membership', 'export_html' => 'membership',
            ]],
            'main user' => [MainUserActions::class, User::class, ['show' => 'record', ...$account]],
            'user' => [UserActions::class, User::class, [...$account, ...$archive]],
            'VLAN' => [VlanActions::class, Vlan::class, ['edit' => 'record*', ...$archive]],
        ];
    }

    public function test_the_names_and_the_descriptions_always_agree(): void
    {
        $actions = MemberProbeActions::for($this->userWith('members.comment.view'), $this->member());

        $this->assertSame(['archive'], $actions->names());
        $this->assertSame($actions->names(), array_column($actions->meta(), 'name'));
    }
}
