<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AnswerShape;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * The live answer against the one the frontend captured.
 *
 * Objects in the contract schema are open, so a renamed or vanished key
 * passes it; the captured answer says what really appeared. Key names and
 * types are compared, not values, which differ between data sets.
 *
 * The captures live in the frontend (`tests/fixtures/*.laravel.json`), so
 * the test is skipped without it; `FREENETIS_FRONTEND` says where it is.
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

    private function fixtures(): string
    {
        return ContractSchema::source().'/../../tests/fixtures';
    }
}
