<?php

declare(strict_types=1);

namespace Tests\Feature\Domain;

use App\Domain\Network\Actions\CreateVlan;
use App\Domain\Network\Queries\DevicesOnVlan;
use App\Domain\Network\Queries\VlansOverview;
use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\IpAddress;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Doménové akce sítě bez HTTP — co udělají s daty, ne co z nich frontend
 * uvidí. Měkké mazání se tu měří zvlášť: v Postgresu ho nese `deleted_at`
 * v dotazu, který je psaný ručně.
 */
class NetworkActionsTest extends TestCase
{
    use RefreshDatabase;

    private const int PORT = 3;

    public function test_a_vlan_is_created_with_what_was_asked_for(): void
    {
        $vlan = app(CreateVlan::class)('Klienti', 10, 'Hlavní');

        $this->assertSame(['Klienti', 10, 'Hlavní'], [$vlan->name, $vlan->tag_802_1q, $vlan->comment]);
        $this->assertTrue($vlan->exists);

        $this->assertNull(app(CreateVlan::class)('Bez komentáře', 11, null)->comment);
    }

    public function test_the_overview_counts_the_devices_of_a_vlan_and_names_them_in_order(): void
    {
        $vlan = Vlan::factory()->createOne();
        $this->deviceOn($vlan, 'Switch');
        $this->deviceOn($vlan, 'Brána');
        $this->deviceOn(Vlan::factory()->createOne(), 'Jinde');

        $row = app(VlansOverview::class)->query()->where('vlans.id', $vlan->id)->sole();

        $this->assertEquals(2, $row->getAttribute('devices_count'));
        $this->assertSame("Brána, \nSwitch", $row->getAttribute('devices'));
    }

    public function test_a_deleted_device_counts_for_nothing_in_the_overview(): void
    {
        $vlan = Vlan::factory()->createOne();
        $this->deviceOn($vlan, 'Smazané')->delete();

        $row = app(VlansOverview::class)->query()->where('vlans.id', $vlan->id)->sole();

        $this->assertEquals(0, $row->getAttribute('devices_count'));
        $this->assertNull($row->getAttribute('devices'));
    }

    public function test_the_devices_of_a_vlan_carry_their_ports_and_their_lowest_address(): void
    {
        $vlan = Vlan::factory()->createOne();
        $router = $this->deviceOn($vlan, 'Router', ports: [2, 1]);
        $iface = Iface::factory()->createOne(['device_id' => $router->id, 'type' => 1]);
        IpAddress::factory()->createOne(['iface_id' => $iface->id, 'ip_address' => '10.0.0.9']);
        IpAddress::factory()->createOne(['iface_id' => $iface->id, 'ip_address' => '10.0.0.5']);
        $this->deviceOn($vlan, 'Switch');

        $devices = app(DevicesOnVlan::class)->of($vlan, 'Port');

        // Zařízení bez adresy jde první, jako v MySQL.
        $this->assertSame(['Switch', 'Router'], array_column($devices, 'name'));
        $this->assertEquals([0, 2], array_column($devices, 'ports_count'));
        $this->assertSame("Port 1, \nPort 2", $devices[1]['ports']);
        $this->assertSame('10.0.0.5', $devices[1]['ip_address']);
    }

    public function test_a_port_that_was_deleted_is_not_counted(): void
    {
        $vlan = Vlan::factory()->createOne();
        $device = $this->deviceOn($vlan, 'Router', ports: [1, 2]);

        Iface::query()->where('device_id', $device->id)->where('number', 2)->delete();

        $devices = app(DevicesOnVlan::class)->of($vlan, 'Port');

        $this->assertEquals(1, $devices[0]['ports_count']);
        $this->assertSame('Port 1', $devices[0]['ports']);
    }

    /** @param  list<int>  $ports */
    private function deviceOn(Vlan $vlan, string $name, array $ports = []): Device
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
}
