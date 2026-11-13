<?php

declare(strict_types=1);

namespace Tests\Feature\Network;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `vlans/show_all` — první skutečný grid nové verze (DoD fáze 2), věrně
 * podle `Vlans_Controller::show_all` staré verze.
 */
class VlanGridTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_without_the_permission_the_list_is_refused(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/vlans/show_all')->assertForbidden();
    }

    public function test_it_lists_vlans_by_tag_as_the_old_version_did(): void
    {
        Vlan::factory()->createOne(['name' => 'Správa', 'tag_802_1q' => 20]);
        Vlan::factory()->createOne(['name' => 'Klienti', 'tag_802_1q' => 10]);

        $this->list()
            ->assertOk()
            ->assertJsonPath('_view.name', 'show_all')
            ->assertJsonPath('data.table._instance', 'Grid')
            ->assertJsonPath('data.table.data.id', 'vlans-show-all-grid')
            ->assertJsonPath('data.table.data.datasource.0.tag_802_1q', 10)
            ->assertJsonPath('data.table.data.datasource.1.tag_802_1q', 20);
    }

    public function test_it_counts_the_devices_on_a_vlan_and_names_them_for_the_tooltip(): void
    {
        $vlan = Vlan::factory()->createOne(['tag_802_1q' => 30]);
        foreach (['Brána', 'AP sever'] as $name) {
            $iface = Iface::factory()->createOne(['device_id' => Device::factory()->createOne(['name' => $name])->id]);
            IfacesVlan::factory()->createOne(['iface_id' => $iface->id, 'vlan_id' => $vlan->id]);
        }

        $this->list()
            ->assertJsonPath('data.table.data.datasource.0.devices_count', 2)
            ->assertJsonPath('data.table.data.datasource.0.devices', "AP sever, \nBrána");
    }

    public function test_it_sorts_by_another_column_when_asked(): void
    {
        Vlan::factory()->createOne(['name' => 'Zeta', 'tag_802_1q' => 1]);
        Vlan::factory()->createOne(['name' => 'Alfa', 'tag_802_1q' => 2]);

        $this->list('?g[vlans-show-all-grid][sort]=name&g[vlans-show-all-grid][dir]=asc')
            ->assertJsonPath('data.table.data.datasource.0.name', 'Alfa');
    }

    /**
     * Hledání a filtr jdou nad dotaz, který spojuje tři tabulky.
     *
     * `name` i `id` mají `vlans`, `ifaces` i `devices`, takže nekvalifikované
     * jméno sloupce v `WHERE` Postgres odmítne jako dvojznačné a z výpisu
     * se stane chyba serveru.
     */
    public function test_searching_the_list_narrows_it_instead_of_failing(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Správa', 'tag_802_1q' => 20]);
        Vlan::factory()->createOne(['name' => 'Klienti', 'tag_802_1q' => 10]);

        $iface = Iface::factory()->createOne(['device_id' => Device::factory()->createOne(['name' => 'AP Klienti'])->id]);
        IfacesVlan::factory()->createOne(['iface_id' => $iface->id, 'vlan_id' => $vlan->id]);

        $this->list('?g[vlans-show-all-grid][search]=spr')
            ->assertOk()
            ->assertJsonCount(1, 'data.table.data.datasource')
            ->assertJsonPath('data.table.data.datasource.0.name', 'Správa');
    }

    public function test_a_reader_who_may_only_look_gets_neither_the_add_button_nor_edit_and_delete(): void
    {
        Vlan::factory()->createOne();

        $actions = $this->list()->json('data.table.data.datasource.0.actions');

        $this->assertIsArray($actions);
        $this->assertSame(['vlans/show'], array_map(
            static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null) ? dirname($action['url']) : '',
            $actions,
        ));
        $this->assertSame([], $this->list()->json('data.table.data.buttons'));
    }

    public function test_an_administrator_gets_the_add_button_and_every_action(): void
    {
        Vlan::factory()->createOne();
        $admin = $this->userWith('vlans.vlan.view', 'vlans.vlan.new', 'vlans.vlan.edit', 'vlans.vlan.delete');

        $answer = $this->actingAs($admin)->getJson('/app/v1/vlans/show_all');

        $answer->assertJsonCount(3, 'data.table.data.datasource.0.actions')
            ->assertJsonPath('data.table.data.datasource.0.actions.2.method', 'post')
            ->assertJsonPath('data.table.data.buttons.0.uri', 'vlans/add');
    }

    public function test_the_page_has_the_shape_the_frontend_has_frozen(): void
    {
        Vlan::factory()->createOne();

        ContractSchema::assertMatches('page', (string) $this->list()->getContent());
    }

    /** @return TestResponse<JsonResponse> */
    private function list(string $query = ''): TestResponse
    {
        return $this->actingAs($this->userWith('vlans.vlan.view'))->getJson('/app/v1/vlans/show_all'.$query);
    }
}
