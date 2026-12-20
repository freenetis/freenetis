<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Domain\Network\Queries\DevicesOnVlan;
use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\IpAddress;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/vlans/{vlan}/devices`, the devices with an interface on a VLAN (the grid of legacy `vlans/show`).
 */
class VlanDeviceControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    private ?Vlan $vlan = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enable(Module::Networks);
    }

    public function test_it_forbids_a_reader_who_may_not_see_vlans(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith('members.view'))->assertForbidden();
    }

    public function test_it_names_the_ports_that_carry_the_vlan_and_counts_them(): void
    {
        $device = Device::factory()->createOne(['name' => 'Přepínač Kostel']);
        $this->carry($this->port($device, 2));
        $this->carry($this->port($device, 1));
        $this->carry(Iface::factory()->createOne(['device_id' => $device->id, 'type' => 2, 'name' => 'eth0', 'number' => null]));
        $this->port($device, 3);
        $this->carry($this->port($device, 4), Vlan::factory()->createOne());

        $answer = $this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices', 'lang=cs');

        $answer->assertJsonPath('data.0.name', 'Přepínač Kostel')
            ->assertJsonPath('data.0.ports_count', 2)
            ->assertJsonPath('data.0.ports', ['Port 1', 'Port 2']);
        $this->assertSame(['id', 'name', 'ports_count', 'ip_address'], $this->names($answer->json('meta.columns')));
    }

    /** A port without a number is shown by its name, as in legacy. */
    public function test_a_port_without_a_number_goes_by_its_name(): void
    {
        $device = Device::factory()->createOne();
        $this->carry(Iface::factory()->createOne(['device_id' => $device->id, 'type' => DevicesOnVlan::PORT, 'name' => 'uplink', 'number' => null]));

        $this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices')->assertJsonPath('data.0.ports', ['uplink']);
    }

    /** Legacy took an arbitrary address; here it is the lowest of any interface, ordered as an address, not as text. */
    public function test_it_shows_the_lowest_address_and_orders_by_it_with_no_address_first(): void
    {
        $nine = $this->deviceAt('10.0.0.9', '10.0.0.200');
        $hundred = $this->deviceAt('10.0.0.100');
        $none = $this->deviceAt();

        $answer = $this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices');

        $this->assertSame([$none->id, $nine->id, $hundred->id], $this->column($answer, 'id'));
        $this->assertSame([null, '10.0.0.9', '10.0.0.100'], $this->column($answer, 'ip_address'));
        $this->assertSame([$hundred->id, $nine->id, $none->id], $this->column($this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices', 'sort=-ip_address'), 'id'));
    }

    public function test_an_archived_interface_or_device_is_not_listed(): void
    {
        $archived = Iface::factory()->createOne();
        $this->carry($archived);
        $archived->delete();
        $gone = Device::factory()->createOne();
        $this->carry(Iface::factory()->createOne(['device_id' => $gone->id]));
        $gone->delete();

        $this->assertSame([], $this->column($this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices'), 'id'));
    }

    public function test_it_searches_the_device_name(): void
    {
        $church = Device::factory()->createOne(['name' => 'Přepínač Kostel']);
        $this->carry(Iface::factory()->createOne(['device_id' => $church->id]));
        $this->carry(Iface::factory()->createOne());

        $this->assertSame([$church->id], $this->column($this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices', 'filter[search]=kostel'), 'id'));
    }

    /** Devices are not ported yet, so a row leads nowhere. */
    public function test_every_row_says_which_actions_hold_for_it(): void
    {
        $this->read($this->listingWith(2))->assertJsonPath('data.0.actions', [])->assertJsonPath('meta.actions', []);
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $this->deviceAt('10.0.0.1');
        $this->carry($this->port(Device::factory()->createOne(), 1));

        ContractSchema::assertMatches('app/vlanDevices', $this->read('/app/v1/vlans/'.$this->vlan()->id.'/devices')->getContent());
    }

    private function vlan(): Vlan
    {
        return $this->vlan ??= Vlan::factory()->createOne();
    }

    private function carry(Iface $iface, ?Vlan $vlan = null): void
    {
        IfacesVlan::factory()->createOne(['vlan_id' => ($vlan ?? $this->vlan())->id, 'iface_id' => $iface->id]);
    }

    private function port(Device $device, int $number): Iface
    {
        return Iface::factory()->createOne(['device_id' => $device->id, 'type' => DevicesOnVlan::PORT, 'name' => 'port '.$number, 'number' => $number]);
    }

    private function deviceAt(string ...$addresses): Device
    {
        $device = Device::factory()->createOne();
        $iface = Iface::factory()->createOne(['device_id' => $device->id]);
        $this->carry($iface);

        foreach ($addresses as $address) {
            IpAddress::factory()->createOne(['iface_id' => Iface::factory()->createOne(['device_id' => $device->id])->id, 'ip_address' => $address]);
        }

        return $device;
    }

    protected function listingWith(int $rows): string
    {
        $this->listingReader();

        for ($have = Device::query()->count(); $have < $rows; $have++) {
            $this->carry(Iface::factory()->createOne());
        }

        return '/app/v1/vlans/'.$this->vlan()->id.'/devices';
    }

    protected function listingReader(): User
    {
        return $this->reader ??= $this->userWith('vlans.vlan.view');
    }

    protected function queryCeiling(): int
    {
        return 8;
    }
}
