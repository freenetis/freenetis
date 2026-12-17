<?php

declare(strict_types=1);

namespace Tests\Feature\Network;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\IpAddress;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `vlans/show`: the VLAN detail with the devices that have an interface on
 * it, after `Vlans_Controller::show`. Without it the redirect after saving
 * a new VLAN led to a 404.
 */
class VlanDetailTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private const int PORT = 3;

    public function test_without_the_permission_the_detail_is_refused(): void
    {
        $vlan = Vlan::factory()->createOne();

        $this->actingAs($this->userWith())->getJson('/app/v1/vlans/show/'.$vlan->id)->assertForbidden();
    }

    public function test_a_vlan_that_does_not_exist_is_not_found(): void
    {
        $this->detailOf(999_999)->assertNotFound();
    }

    public function test_it_shows_the_vlan_the_way_the_frontend_page_reads_it(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Klienti', 'tag_802_1q' => 10, 'comment' => 'Hlavní']);

        $answer = $this->detailOf($vlan->id)->assertOk();

        ContractSchema::assertMatches('detailPage', (string) $answer->getContent());
        $answer->assertJsonPath('_view.name', 'vlans/show')
            ->assertJsonPath('data.headline', 'Detail VLANu - Klienti')
            ->assertJsonPath('data.vlan._instance', 'Vlan_Model')
            ->assertJsonPath('data.vlan.data', ['id' => $vlan->id, 'name' => 'Klienti', 'tag_802_1q' => 10, 'comment' => 'Hlavní'])
            ->assertJsonPath('data.breadcrumbs.data.0.url', 'vlans/show_all')
            ->assertJsonPath('data.breadcrumbs.data.1.label', 'Klienti')
            ->assertJsonPath('data.grid._instance', 'Grid')
            ->assertJsonPath('data.grid.data.paginator', null)
            ->assertJsonPath('data.grid.data.selector', null);
    }

    public function test_it_lists_the_devices_on_the_vlan_with_their_ports_and_an_address(): void
    {
        $vlan = Vlan::factory()->createOne();
        $router = $this->deviceOn($vlan, 'Router', ports: [2, 1]);
        IpAddress::factory()->createOne(['iface_id' => $this->iface($router)->id, 'ip_address' => '10.0.0.9']);
        IpAddress::factory()->createOne(['iface_id' => $this->iface($router)->id, 'ip_address' => '10.0.0.5']);
        $switch = $this->deviceOn($vlan, 'Switch', ports: []);
        $this->deviceOn(Vlan::factory()->createOne(), 'Jinde', ports: [1]);

        $answer = $this->detailOf($vlan->id);

        $this->assertSame(['Switch', 'Router'], array_column((array) $answer->json('data.grid.data.datasource'), 'name'));
        $answer->assertJsonPath('data.grid.data.datasource.0.id', $switch->id)
            ->assertJsonPath('data.grid.data.datasource.0.ports_count', 0)
            ->assertJsonPath('data.grid.data.datasource.1.ports_count', 2)
            ->assertJsonPath('data.grid.data.datasource.1.ports', "Port 1, \nPort 2")
            ->assertJsonPath('data.grid.data.datasource.1.ip_address', '10.0.0.5');
        $this->assertNotNull($answer->json('data.grid.data.datasource.1.ip_address_id'));
    }

    public function test_a_deleted_device_is_not_listed(): void
    {
        $vlan = Vlan::factory()->createOne();
        $this->deviceOn($vlan, 'Smazané', ports: [1])->delete();

        $this->detailOf($vlan->id)->assertJsonPath('data.grid.data.datasource', []);
    }

    public function test_edit_and_delete_are_offered_only_to_those_who_may(): void
    {
        $vlan = Vlan::factory()->createOne();

        $this->detailOf($vlan->id)->assertJsonPath('data.links', []);

        $admin = $this->userWith('vlans.vlan.view', 'vlans.vlan.edit', 'vlans.vlan.delete');
        $this->actingAs($admin)->getJson('/app/v1/vlans/show/'.$vlan->id)
            ->assertJsonPath('data.links.0.url', 'vlans/edit/'.$vlan->id)
            ->assertJsonPath('data.links.1.url', 'vlans/delete/'.$vlan->id)
            ->assertJsonPath('data.links.1.attributes.class', 'delete_link');
    }

    /** @param  list<int>  $ports */
    private function deviceOn(Vlan $vlan, string $name, array $ports): Device
    {
        $device = Device::factory()->createOne(['name' => $name]);
        $any = Iface::factory()->createOne(['device_id' => $device->id, 'type' => 1]);
        IfacesVlan::factory()->createOne(['iface_id' => $any->id, 'vlan_id' => $vlan->id]);

        foreach ($ports as $number) {
            $port = Iface::factory()->createOne(['device_id' => $device->id, 'type' => self::PORT, 'number' => $number]);
            IfacesVlan::factory()->createOne(['iface_id' => $port->id, 'vlan_id' => $vlan->id]);
        }

        return $device;
    }

    private function iface(Device $device): Iface
    {
        return Iface::factory()->createOne(['device_id' => $device->id, 'type' => 1]);
    }

    /** @return TestResponse<JsonResponse> */
    private function detailOf(int $id): TestResponse
    {
        return $this->actingAs($this->userWith('vlans.vlan.view'))
            ->withHeader('Accept-Language', 'cs')
            ->getJson('/app/v1/vlans/show/'.$id);
    }
}
