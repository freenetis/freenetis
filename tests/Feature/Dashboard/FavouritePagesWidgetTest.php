<?php

declare(strict_types=1);

namespace Tests\Feature\Dashboard;

use App\Domain\Dashboard\WidgetDefinition;
use App\Domain\Dashboard\WidgetRegistry;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Widget Oblíbené stránky — první data úvodní stránky, na kterých se
 * ověřuje kontrakt (F2.8).
 */
class FavouritePagesWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_the_users_favourites_by_title_as_the_old_version_did(): void
    {
        $user = User::factory()->createOne();
        $this->favourite($user, 'Tikety', 'ticket_system/show_all');
        $this->favourite($user, 'Členové', 'members/show_all');

        $this->actingAs($user)
            ->getJson('/app/v1/dashboard/widgets/favourite_pages')
            ->assertOk()
            ->assertJsonPath('_view.name', 'dashboard_widget')
            ->assertJsonPath('data.kind', 'list')
            ->assertJsonPath('data.items', [
                ['label' => 'Členové', 'target' => 'members/show_all'],
                ['label' => 'Tikety', 'target' => 'ticket_system/show_all'],
            ]);
    }

    public function test_nobody_sees_someone_elses_favourites(): void
    {
        $this->favourite(User::factory()->createOne(), 'Cizí', 'members/show/1');

        $this->actingAs(User::factory()->createOne())
            ->getJson('/app/v1/dashboard/widgets/favourite_pages')
            ->assertJsonPath('data.items', []);
    }

    public function test_a_widget_nobody_knows_does_not_exist(): void
    {
        $this->actingAs(User::factory()->createOne())
            ->getJson('/app/v1/dashboard/widgets/nonsense')
            ->assertNotFound();
    }

    public function test_a_widget_the_user_may_not_see_answers_as_if_it_did_not_exist(): void
    {
        $this->app->instance(WidgetRegistry::class, new WidgetRegistry([
            new WidgetDefinition(WidgetRegistry::FAVOURITE_PAGES, 'list', module: Module::Finance),
        ]));
        app(Settings::class)->set(Module::Finance->setting(), false);

        $this->actingAs(User::factory()->createOne())
            ->getJson('/app/v1/dashboard/widgets/favourite_pages')
            ->assertNotFound();
    }

    public function test_only_a_signed_in_user_has_favourites(): void
    {
        $this->getJson('/app/v1/dashboard/widgets/favourite_pages')->assertUnauthorized();
    }

    private function favourite(User $user, string $title, string $page): void
    {
        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'title' => $title, 'page' => $page]);
    }
}
