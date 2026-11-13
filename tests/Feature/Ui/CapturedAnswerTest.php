<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Domain\Dashboard\WidgetRegistry;
use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\Member;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AnswerShape;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * Živá odpověď proti té, kterou si frontend zachytil (DoD fáze 2).
 *
 * Schéma kontraktu říká, co se smí objevit, a protože jsou objekty volné,
 * přejmenovaný nebo zmizelý klíč jím projde — zachycená odpověď říká, co
 * se objevilo doopravdy. Porovnávají se jména klíčů a typy, ne hodnoty:
 * id, jména a adresy se mezi daty liší a o tvaru nic neříkají.
 *
 * Zachycené soubory leží ve frontendu (`tests/fixtures/*.laravel.json`),
 * takže bez něj se test přeskočí; `FREENETIS_FRONTEND` řekne, kde je.
 */
class CapturedAnswerTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! is_dir($this->fixtures())) {
            $this->markTestSkipped('Zachycené odpovědi jsou ve frontendu, ten tu není.');
        }
    }

    public function test_the_version_answers_the_shape_that_was_captured(): void
    {
        $this->assertShape('version.laravel.json', $this->get('/version')->json());
    }

    public function test_the_list_of_vlans_answers_the_shape_that_was_captured(): void
    {
        Vlan::factory()->createOne(['name' => 'Správa', 'tag_802_1q' => 1]);

        $answer = $this->actingAs($this->administrator())->getJson('/app/v1/vlans/show_all');

        $this->assertShape('grid.vlans-show-all.laravel.json', $answer->json());
    }

    public function test_the_detail_of_a_vlan_answers_the_shape_that_was_captured(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Klienti', 'tag_802_1q' => 10, 'comment' => 'Hlavní']);
        $iface = Iface::factory()->createOne(['device_id' => Device::factory()->createOne()->id, 'type' => 1]);
        IfacesVlan::factory()->createOne(['iface_id' => $iface->id, 'vlan_id' => $vlan->id]);

        $answer = $this->actingAs($this->administrator())->getJson('/app/v1/vlans/show/'.$vlan->id);

        $this->assertShape('detail.vlans-show.laravel.json', $answer->json());
    }

    public function test_the_form_for_a_new_vlan_answers_the_shape_that_was_captured(): void
    {
        $answer = $this->actingAs($this->administrator())->getJson('/app/v1/vlans/add');

        $this->assertShape('forge.vlans-add.laravel.json', $answer->json());
    }

    public function test_the_dashboard_answers_the_shape_that_was_captured(): void
    {
        $answer = $this->actingAs($this->reader())->getJson('/app/v1/dashboard');

        // Zachycené jsou samotné widgety, ne obálka kolem nich: kontrakt je
        // má pod jménem `dashboard` (`tests/fixtures/manifest.ts`).
        $this->assertShape('dashboard.laravel.json', $answer->json('data'));
    }

    public function test_the_widget_of_favourite_pages_answers_the_shape_that_was_captured(): void
    {
        $user = $this->reader();
        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'title' => 'Členové', 'page' => 'members/show_all']);

        $answer = $this->actingAs($user)->getJson('/app/v1/dashboard/widgets/'.WidgetRegistry::FAVOURITE_PAGES);

        $this->assertShape('dashboard-widget.favourite-pages.laravel.json', $answer->json('data'));
    }

    private function assertShape(string $fixture, mixed $live): void
    {
        $path = $this->fixtures().'/'.$fixture;

        if (! is_file($path)) {
            $this->markTestSkipped("Zachycená odpověď {$fixture} tu není — přepis je na větvi `develop-laravel`.");
        }

        $captured = json_decode((string) file_get_contents($path), true);
        $differences = AnswerShape::differences($captured, $live);

        $this->assertSame([], $differences, sprintf(
            "Živá odpověď má jiný tvar než %s:\n%s",
            $fixture,
            implode(PHP_EOL, $differences),
        ));
    }

    private function administrator(): User
    {
        return $this->userWith('vlans.vlan.view', 'vlans.vlan.new', 'vlans.vlan.edit', 'vlans.vlan.delete');
    }

    private function reader(): User
    {
        return User::factory()->createOne(['member_id' => Member::factory()]);
    }

    private function fixtures(): string
    {
        return ContractSchema::source().'/../../tests/fixtures';
    }
}
