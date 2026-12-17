<?php

declare(strict_types=1);

namespace Tests\Feature\Dashboard;

use App\Domain\Dashboard\WidgetDefinition;
use App\Domain\Dashboard\WidgetRegistry;
use App\Models\User;
use App\Models\UserDashboard;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The dashboard catalogue: what the user may see, in their order. A module
 * switched off or a missing permission means the widget does not exist,
 * not that it is empty.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
    }

    public function test_only_a_signed_in_user_has_a_dashboard(): void
    {
        $this->getJson('/app/v1/dashboard')->assertUnauthorized();
    }

    public function test_everyone_has_their_favourite_pages(): void
    {
        $this->dashboard()
            ->assertOk()
            ->assertJsonPath('_view.name', 'dashboard')
            ->assertJsonPath('data.widgets.0.id', WidgetRegistry::FAVOURITE_PAGES)
            ->assertJsonPath('data.widgets.0.kind', 'list')
            ->assertJsonPath('data.widgets.0.source', 'dashboard/widgets/favourite_pages')
            ->assertJsonPath('data.widgets.0.hidden', false);
    }

    public function test_a_widget_of_a_module_that_is_off_does_not_exist(): void
    {
        $this->registry(new WidgetDefinition('finance_today', 'list', module: Module::Finance));
        app(Settings::class)->set(Module::Finance->setting(), false);

        $this->assertSame([WidgetRegistry::FAVOURITE_PAGES], $this->ids());
    }

    public function test_a_widget_the_user_has_no_permission_for_does_not_exist(): void
    {
        $this->registry(new WidgetDefinition('awaiting_approval', 'list', permission: 'members.edit'));

        $this->assertSame([WidgetRegistry::FAVOURITE_PAGES], $this->ids());
    }

    public function test_the_user_orders_and_hides_widgets_and_it_stays_that_way(): void
    {
        $this->registry(new WidgetDefinition('second', 'list'));

        $this->saveLayout([
            ['id' => 'second', 'hidden' => false],
            ['id' => WidgetRegistry::FAVOURITE_PAGES, 'hidden' => true],
        ])->assertOk()->assertJsonPath('data.widgets.0.id', 'second');

        $this->dashboard()
            ->assertJsonPath('data.widgets.0.id', 'second')
            ->assertJsonPath('data.widgets.1.id', WidgetRegistry::FAVOURITE_PAGES)
            ->assertJsonPath('data.widgets.1.hidden', true);
    }

    public function test_a_widget_added_after_the_layout_was_saved_shows_up_at_the_end(): void
    {
        UserDashboard::factory()->createOne([
            'user_id' => $this->user->id,
            'layout' => ['v' => 1, 'widgets' => [['id' => WidgetRegistry::FAVOURITE_PAGES, 'hidden' => true]]],
        ]);
        $this->registry(new WidgetDefinition('new_one', 'list'));

        $this->dashboard()
            ->assertJsonPath('data.widgets.1.id', 'new_one')
            ->assertJsonPath('data.widgets.1.hidden', false);
    }

    public function test_a_layout_naming_a_widget_nobody_knows_is_refused(): void
    {
        $this->saveLayout([['id' => 'nonsense', 'hidden' => false]])
            ->assertUnprocessable();
    }

    public function test_a_layout_naming_one_widget_twice_is_refused(): void
    {
        $this->saveLayout([
            ['id' => WidgetRegistry::FAVOURITE_PAGES, 'hidden' => false],
            ['id' => WidgetRegistry::FAVOURITE_PAGES, 'hidden' => true],
        ])->assertUnprocessable();
    }

    public function test_one_users_layout_does_not_touch_anothers(): void
    {
        $this->saveLayout([
            ['id' => WidgetRegistry::FAVOURITE_PAGES, 'hidden' => true],
        ])->assertOk();

        $this->actingAs(User::factory()->createOne())
            ->getJson('/app/v1/dashboard')
            ->assertJsonPath('data.widgets.0.hidden', false);
    }

    private function registry(WidgetDefinition ...$extra): void
    {
        $this->app->instance(WidgetRegistry::class, new WidgetRegistry([
            new WidgetDefinition(WidgetRegistry::FAVOURITE_PAGES, 'list'),
            ...array_values($extra),
        ]));
    }

    /** @return list<mixed> */
    private function ids(): array
    {
        return array_column((array) $this->dashboard()->json('data.widgets'), 'id');
    }

    /** @return TestResponse<JsonResponse> */
    private function dashboard(): TestResponse
    {
        return $this->actingAs($this->user)->getJson('/app/v1/dashboard');
    }

    /**
     * @param  list<array{id: string, hidden: bool}>  $widgets
     * @return TestResponse<JsonResponse>
     */
    private function saveLayout(array $widgets): TestResponse
    {
        return $this->actingAs($this->user)->putJson('/app/v1/dashboard', ['widgets' => $widgets]);
    }
}
