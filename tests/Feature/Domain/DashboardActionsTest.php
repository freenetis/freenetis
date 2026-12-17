<?php

declare(strict_types=1);

namespace Tests\Feature\Domain;

use App\Domain\Dashboard\Actions\SaveDashboardLayout;
use App\Domain\Dashboard\DashboardCatalog;
use App\Domain\Dashboard\DashboardLayout;
use App\Domain\Dashboard\Placement;
use App\Domain\Dashboard\WidgetDefinition;
use App\Domain\Dashboard\WidgetRegistry;
use App\Models\Member;
use App\Models\User;
use App\Models\UserDashboard;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** The dashboard without HTTP: what the catalogue composes for a user and what is saved of their layout. */
class DashboardActionsTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_a_user_has_one_row_of_layout_however_often_they_rearrange_it(): void
    {
        $user = $this->user();
        $save = app(SaveDashboardLayout::class);

        $save->handle($user, new DashboardLayout([['id' => 'a', 'hidden' => false]]));
        $save->handle($user, new DashboardLayout([['id' => 'a', 'hidden' => true]]));

        $this->assertSame(1, UserDashboard::query()->where('user_id', $user->id)->count());
        $this->assertSame(
            ['v' => DashboardLayout::VERSION, 'widgets' => [['id' => 'a', 'hidden' => true]]],
            UserDashboard::query()->where('user_id', $user->id)->value('layout'),
        );
    }

    public function test_the_saved_order_decides_and_a_widget_that_is_new_comes_last(): void
    {
        $user = $this->user();
        $this->registry(
            new WidgetDefinition('a', 'list'),
            new WidgetDefinition('b', 'list'),
            new WidgetDefinition('c', 'list'),
        );

        app(SaveDashboardLayout::class)->handle($user, DashboardLayout::fromArray(['widgets' => [
            ['id' => 'b', 'hidden' => false],
            ['id' => 'a', 'hidden' => true],
            // A widget that no longer exists must not break the layout.
            ['id' => 'zmizel', 'hidden' => false],
        ]]));

        $placements = app(DashboardCatalog::class)->for($user);

        $this->assertSame(['b', 'a', 'c'], array_map(
            static fn (Placement $placement): string => $placement->widget->id,
            $placements,
        ));
        $this->assertSame([false, true, false], array_map(
            static fn (Placement $placement): bool => $placement->hidden,
            $placements,
        ));
    }

    public function test_a_widget_the_user_may_not_see_is_not_on_their_dashboard_at_all(): void
    {
        $this->registry(
            new WidgetDefinition('a', 'list'),
            new WidgetDefinition('secret', 'list', permission: 'members.view'),
        );

        $catalog = app(DashboardCatalog::class);
        $user = $this->user();

        $this->assertSame(['a'], $this->ids($catalog->for($user)));
        $this->assertFalse($catalog->allows($user, 'secret'));
        $this->assertFalse($catalog->allows($user, 'neznamy'));

        $permitted = $this->userWith('members.view');

        $this->assertSame(['a', 'secret'], $this->ids($catalog->for($permitted)));
        $this->assertTrue($catalog->allows($permitted, 'secret'));
    }

    public function test_a_widget_of_a_module_that_is_off_is_not_there_either(): void
    {
        $this->registry(new WidgetDefinition('finance', 'list', module: Module::Finance));

        app(Settings::class)->set(Module::Finance->setting(), false);

        $this->assertSame([], $this->ids(app(DashboardCatalog::class)->for($this->user())));
    }

    private function registry(WidgetDefinition ...$widgets): void
    {
        $this->app->instance(WidgetRegistry::class, new WidgetRegistry(array_values($widgets)));
    }

    /**
     * @param  list<Placement>  $placements
     * @return list<string>
     */
    private function ids(array $placements): array
    {
        return array_map(static fn (Placement $placement): string => $placement->widget->id, $placements);
    }

    private function user(): User
    {
        return User::factory()->createOne(['member_id' => Member::factory()]);
    }
}
