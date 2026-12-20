<?php

declare(strict_types=1);

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/** The dashboard against the frozen shapes `dashboard` and `dashboardListWidget`. */
class DashboardContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalog_has_the_shape_the_frontend_expects(): void
    {
        $answer = $this->signedIn()->getJson('/app/v1/dashboard')->assertOk();

        ContractSchema::assertMatches('app/dashboard', (string) $answer->getContent());
    }

    public function test_every_widget_in_the_catalog_answers_with_the_kind_it_announced(): void
    {
        $user = User::factory()->createOne();
        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'page' => 'members/show_all']);

        foreach ((array) $this->actingAs($user)->getJson('/app/v1/dashboard')->json('data') as $widget) {
            $this->assertIsArray($widget);
            $this->assertIsString($widget['source'] ?? null);
            $answer = $this->getJson('/app/v1/'.$widget['source'])->assertOk();

            $this->assertSame($widget['kind'], $answer->json('meta.kind'));
            ContractSchema::assertMatches('app/dashboardListWidget', (string) $answer->getContent());
        }
    }

    private function signedIn(): self
    {
        return $this->actingAs(User::factory()->createOne());
    }
}
