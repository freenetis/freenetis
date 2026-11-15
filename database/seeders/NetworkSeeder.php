<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\AllowedSubnet;
use App\Models\AllowedSubnetsCount;
use App\Models\Cloud;
use App\Models\Device;
use App\Models\DeviceActiveLink;
use App\Models\DeviceAdmin;
use App\Models\DeviceEngineer;
use App\Models\DeviceTemplate;
use App\Models\DhcpLease;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Models\Iface;
use App\Models\IfacesRelationship;
use App\Models\IfacesVlan;
use App\Models\IpAddress;
use App\Models\Link;
use App\Models\LocalSubnet;
use App\Models\Member;
use App\Models\MonitorHost;
use App\Models\SpeedClass;
use App\Models\SpeedGroup;
use App\Models\Subnet;
use App\Models\SubnetsOwner;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Síť: zařízení členů, jejich rozhraní a adresy.
 *
 * Adresa patří členovi dvěma cestami — buď je jeho, nebo visí na zařízení
 * jeho uživatele —, a výpis adres na detailu člena musí najít obě. Proto
 * se tu obě vyrábějí.
 */
class NetworkSeeder extends Seeder
{
    private const int SUBNETS = 4;

    public function run(): void
    {
        $vlans = $this->vlans();
        $subnets = $this->subnets();
        DeviceTemplate::factory()->createOne();
        $cloud = Cloud::factory()->createOne();

        $devices = [];

        foreach (User::query()->where('type', 1)->orderBy('id')->limit(12)->get() as $index => $user) {
            $devices[] = $this->deviceOf($user, $subnets[$index % self::SUBNETS], $vlans, $index);
        }

        $this->links($devices);
        $this->clouds($cloud, $subnets);
        $this->ownAddresses($subnets[0]);
    }

    /** @return list<Vlan> */
    private function vlans(): array
    {
        $vlans = [];

        foreach ([[1, 'Správa'], [10, 'Klienti'], [20, 'Kamery']] as [$tag, $name]) {
            $vlans[] = Vlan::query()->firstOrCreate(['tag_802_1q' => $tag], ['name' => $name]);
        }

        return $vlans;
    }

    /** @return list<Subnet> */
    private function subnets(): array
    {
        $subnets = [];

        foreach (range(0, self::SUBNETS - 1) as $index) {
            $subnet = Subnet::factory()->createOne([
                'name' => 'Podsíť '.($index + 1),
                'network_address' => '10.'.(10 + $index).'.0.0/24',
            ]);

            LocalSubnet::factory()->createOne(['network_address' => '10.'.(10 + $index).'.0.0/24']);
            SubnetsOwner::factory()->createOne([
                'subnet_id' => $subnet->id,
                'member_id' => Member::ASSOCIATION,
            ]);

            $subnets[] = $subnet;
        }

        return $subnets;
    }

    /** @param  list<Vlan>  $vlans */
    private function deviceOf(User $user, Subnet $subnet, array $vlans, int $index): Device
    {
        $device = Device::factory()->createOne([
            'user_id' => $user->id,
            'name' => 'Router '.$user->id,
            'address_point_id' => AddressPoint::query()->inRandomOrder()->value('id'),
        ]);

        DeviceAdmin::factory()->createOne(['device_id' => $device->id, 'user_id' => $user->id]);
        DeviceEngineer::factory()->createOne(['device_id' => $device->id, 'user_id' => $user->id]);
        MonitorHost::factory()->createOne(['device_id' => $device->id]);

        $iface = Iface::factory()->createOne(['device_id' => $device->id, 'name' => 'eth0']);
        $wifi = Iface::factory()->createOne(['device_id' => $device->id, 'name' => 'wlan0']);

        IfacesRelationship::factory()->createOne(['iface_id' => $wifi->id, 'parent_iface_id' => $iface->id]);
        IfacesVlan::factory()->createOne(['iface_id' => $iface->id, 'vlan_id' => $vlans[$index % count($vlans)]->id]);

        $address = IpAddress::factory()->createOne([
            'iface_id' => $iface->id,
            'subnet_id' => $subnet->id,
            'ip_address' => '10.'.(10 + ($index % self::SUBNETS)).'.0.'.(10 + $index),
            'speed_class_id' => SpeedClass::query()->inRandomOrder()->value('id'),
            'speed_group_id' => SpeedGroup::query()->inRandomOrder()->value('id'),
        ]);

        DhcpLease::factory()->createOne([
            'device_id' => $device->id,
            'ip_address' => (string) $address->ip_address,
        ]);

        AllowedSubnet::factory()->createOne([
            'member_id' => $user->member_id,
            'subnet_id' => $subnet->id,
        ]);
        AllowedSubnetsCount::query()->firstOrCreate(['member_id' => $user->member_id], ['count' => 1]);

        return $device;
    }

    /** @param  list<Device>  $devices */
    private function links(array $devices): void
    {
        foreach (array_slice($devices, 0, 4) as $index => $device) {
            $link = Link::factory()->createOne(['name' => 'Spoj '.($index + 1)]);

            DB::table('ifaces')->where('device_id', $device->id)->limit(1)->update(['link_id' => $link->id]);

            $active = DeviceActiveLink::factory()->createOne();

            DB::table('device_active_links_map')->insertOrIgnore([
                'device_active_link_id' => $active->id,
                'device_id' => $device->id,
                'type' => 1,
            ]);
        }

        $zone = DnsZone::factory()->createOne(['ip_address_id' => IpAddress::query()->value('id')]);
        DnsRecord::factory()->count(3)->create(['dns_zone_id' => $zone->id]);
        DB::table('dns_zones_map')->insertOrIgnore([
            'dns_zone_id' => $zone->id,
            'ip_address_id' => IpAddress::query()->value('id'),
        ]);
    }

    /**
     * @param  list<Subnet>  $subnets
     */
    private function clouds(Cloud $cloud, array $subnets): void
    {
        $cloud->subnets()->attach($subnets[0]->id);
        $cloud->users()->attach(User::query()->value('id'));
    }

    /**
     * Adresy, které patří členovi přímo — bez zařízení. V kopii produkce
     * je takových víc než polovina.
     */
    private function ownAddresses(Subnet $subnet): void
    {
        foreach (Member::query()->orderBy('id')->limit(8)->get() as $index => $member) {
            IpAddress::factory()->createOne([
                'member_id' => $member->id,
                'subnet_id' => $subnet->id,
                'ip_address' => '10.10.1.'.(10 + $index),
            ]);
        }
    }
}
