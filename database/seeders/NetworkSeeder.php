<?php

declare(strict_types=1);

namespace Database\Seeders;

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
use App\Models\Enums\LinkMedium;
use App\Models\Enums\MonitorState;
use App\Models\Enums\UserKind;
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
use Illuminate\Support\Str;

/**
 * The network: the association's nodes, the members' devices behind them, their interfaces and addresses.
 *
 * An address is a member's either directly or through a device of one of their users, so both kinds are made.
 */
class NetworkSeeder extends Seeder
{
    /** @var list<array{string, string, int, string}> node, what it is, its legacy device type, the name of its subnet */
    private const array NODES = [
        ['Slavičín Sokolovna', 'AP', 66, 'Slavičín Sokolovna - klienti'],
        ['Slavičín Mladotická', 'Switch', 10, 'Slavičín Mladotická - optika'],
        ['Brumov Úřad', 'AP', 66, 'Brumov Úřad - klienti'],
        ['Rokytnice Hasičárna', 'AP', 66, 'Rokytnice Hasičárna - klienti'],
    ];

    private const int ETHERNET = 2;

    private const int WIRELESS = 1;

    private const int PORT = 3;

    private const int VLAN = 5;

    public function run(): void
    {
        $vlans = $this->vlans();
        $subnets = $this->subnets();
        $nodes = $this->nodes($subnets, $vlans);

        DeviceTemplate::factory()->createOne(['name' => 'MikroTik hAP ac²', 'enum_type_id' => 9, 'default' => true]);

        $households = User::query()
            ->where('type', UserKind::MainUser)
            ->where('login', 'like', 'clen%')
            ->orderBy('id')
            ->limit(12)
            ->get();

        foreach ($households as $index => $user) {
            $this->deviceOf($user, $subnets[$index % count($subnets)], $nodes[$index % count($nodes)], $index);
        }

        $this->management($nodes);
        $this->clouds($subnets);
        $this->ownAddresses($subnets[0]);
    }

    /** @return list<Vlan> */
    private function vlans(): array
    {
        $vlans = [];

        foreach ([[1, 'Správa'], [10, 'Klienti'], [20, 'Kamery']] as [$tag, $name]) {
            $vlans[] = Vlan::query()->firstOrCreate(['tag_802_1q' => $tag], ['name' => $name]);
        }

        $archivist = User::query()->where('member_id', OperatorSeeder::ASSOCIATION)->firstOrFail();

        foreach ([[30, 'Hosté', null], [10, 'Klienti – původní', 'Nahrazen VLANem Klienti.']] as [$tag, $name, $note]) {
            if (! Vlan::onlyTrashed()->where('name', $name)->exists()) {
                $archived = new Vlan(['name' => $name, 'tag_802_1q' => $tag]);
                $at = now();
                $archived->deleted_at = $at;
                $archived->save();

                // The tag is held by a VLAN in use, so the row is written archived and its archiving recorded beside it.
                activity()->causedBy($archivist)->performedOn($archived)->event('archived')
                    ->withChanges(['attributes' => ['deleted_at' => $at->toIso8601String()]])
                    ->withProperties($note === null ? [] : ['note' => $note])
                    ->log('archived');
            }
        }

        return $vlans;
    }

    /** @return list<Subnet> */
    private function subnets(): array
    {
        $subnets = [];

        foreach (self::NODES as $index => [, , , $name]) {
            $network = $this->host($index, 0).'/24';

            $subnet = Subnet::factory()->createOne([
                'name' => $name,
                'network_address' => $network,
                'speed_group_id' => SpeedGroup::query()->orderBy('id')->value('id'),
                'regular_member_speed_class_id' => SpeedClass::query()->where('name', 'like', 'WIFI%')->value('id'),
                'applicant_speed_class_id' => SpeedClass::query()->where('name', 'like', 'MINI%')->value('id'),
                'dhcp' => true,
                'redirect' => true,
            ]);

            LocalSubnet::factory()->createOne(['network_address' => $network]);
            SubnetsOwner::factory()->createOne(['subnet_id' => $subnet->id, 'member_id' => OperatorSeeder::ASSOCIATION]);

            $subnets[] = $subnet;
        }

        return $subnets;
    }

    /**
     * The association's own devices, one per node; each holds the gateway of its subnet and a link clients join.
     *
     * @param  list<Subnet>  $subnets
     * @param  list<Vlan>  $vlans
     * @return list<array{Device, Link}>
     */
    private function nodes(array $subnets, array $vlans): array
    {
        $chairman = User::query()->where('member_id', OperatorSeeder::ASSOCIATION)->firstOrFail();
        $nodes = [];

        foreach (self::NODES as $index => [$site, $kind, $type]) {
            $device = Device::factory()->createOne([
                'user_id' => $chairman->id,
                'address_point_id' => Member::query()->find(OperatorSeeder::ASSOCIATION)?->address_point_id,
                'name' => $kind.' '.$site,
                'type' => $type,
                'trade_name' => $kind === 'AP' ? 'Ubiquiti Rocket 5AC Prism' : 'MikroTik CRS326-24G-2S+',
                'comment' => $index === 0 ? 'Klíče od půdy má správce sokolovny.' : null,
            ]);
            $this->watch($device, $chairman, $index === 3 ? MonitorState::Down : MonitorState::Up);

            $uplink = Iface::factory()->createOne(['device_id' => $device->id, 'type' => self::ETHERNET, 'name' => 'eth0']);
            $this->address($uplink, $subnets[$index], $this->host($index, 1), ['gateway' => true]);

            $link = Link::factory()->createOne([
                'name' => $kind === 'AP' ? 'AP '.$site : 'spoj '.$site.' - optika',
                'medium' => $kind === 'AP' ? LinkMedium::Air : LinkMedium::SingleFiber,
                'bitrate' => $kind === 'AP' ? 300_000_000 : 1_000_000_000,
                'wireless_ssid' => $kind === 'AP' ? 'vlara-'.Str::slug(Str::afterLast($site, ' ')) : null,
            ]);

            $kind === 'AP'
                ? $this->radio($device, $link, apMode: true)
                : $this->ports($device, $uplink, $link, $vlans);

            $nodes[] = [$device, $link];
        }

        return $nodes;
    }

    private function radio(Device $device, Link $link, bool $apMode): Iface
    {
        return Iface::factory()->createOne([
            'device_id' => $device->id,
            'link_id' => $link->id,
            'type' => self::WIRELESS,
            'name' => 'wlan0',
            // `Iface_Model::WIRELESS_MODE_AP` and `_CLIENT`; an AP has a sector antenna, a client a directional one.
            'wireless_mode' => $apMode ? 1 : 2,
            'wireless_antenna' => $apMode ? 3 : 1,
            'wireless_antenna_gain' => $apMode ? 19 : 23,
        ]);
    }

    /**
     * A switch: ports that carry the VLANs and a VLAN interface on top of the uplink.
     *
     * @param  list<Vlan>  $vlans
     */
    private function ports(Device $device, Iface $uplink, Link $link, array $vlans): void
    {
        foreach (range(1, 4) as $number) {
            $port = Iface::factory()->createOne([
                'device_id' => $device->id,
                'link_id' => $number === 1 ? $link->id : null,
                'type' => self::PORT,
                'name' => 'port '.$number,
                'number' => $number,
                // `Iface_Model::PORT_MODE_TRUNK` on the first port, `_ACCESS` on the rest.
                'port_mode' => $number === 1 ? 2 : 1,
                'mac' => null,
            ]);

            foreach ($number === 1 ? $vlans : [$vlans[1]] as $vlan) {
                IfacesVlan::factory()->createOne([
                    'iface_id' => $port->id,
                    'vlan_id' => $vlan->id,
                    'tagged' => $number === 1,
                    'port_vlan' => $number !== 1,
                ]);
            }
        }

        $virtual = Iface::factory()->createOne(['device_id' => $device->id, 'type' => self::VLAN, 'name' => 'vlan10', 'mac' => null]);
        IfacesRelationship::factory()->createOne(['iface_id' => $virtual->id, 'parent_iface_id' => $uplink->id]);
        IfacesVlan::factory()->createOne(['iface_id' => $virtual->id, 'vlan_id' => $vlans[1]->id, 'tagged' => true]);
    }

    /**
     * A household's router: it joins its node's link by radio, or by cable on the fibre node, and holds the address.
     *
     * @param  array{Device, Link}  $node
     */
    private function deviceOf(User $user, Subnet $subnet, array $node, int $index): void
    {
        $home = $index % 3 === 2;

        $device = Device::factory()->createOne([
            'user_id' => $user->id,
            'address_point_id' => $user->member?->address_point_id,
            'name' => ($home ? 'Domácí AP ' : 'Router ').$user->surname,
            'type' => $home ? 24 : 9,
            'trade_name' => $home ? 'TP-Link Archer C6' : 'MikroTik hAP ac²',
            'buy_date' => now()->subMonths(8 + 5 * $index)->toDateString(),
            'price' => $home ? '899.00' : '1490.00',
        ]);
        $this->watch($device, $user, MonitorState::Up);

        $wireless = $node[1]->medium === LinkMedium::Air;
        $ethernet = Iface::factory()->createOne([
            'device_id' => $device->id,
            'link_id' => $wireless ? null : $node[1]->id,
            'type' => self::ETHERNET,
            'name' => 'eth0',
        ]);

        if ($wireless) {
            $this->radio($device, $node[1], apMode: false);
        }

        $address = $this->address($ethernet, $subnet, $this->host($index % count(self::NODES), 10 + $index), ['dhcp' => true]);

        DhcpLease::factory()->createOne([
            'device_id' => $node[0]->id,
            'ip_address' => (string) $address->ip_address,
            'mac_address' => (string) $ethernet->mac,
            'hostname' => $home ? 'ArcherC6' : 'MikroTik',
        ]);

        AllowedSubnet::factory()->createOne(['member_id' => $user->member_id, 'subnet_id' => $subnet->id]);
        AllowedSubnetsCount::query()->firstOrCreate(['member_id' => $user->member_id], ['count' => 1]);
    }

    /** The subnet of the node at `$node` is 10.(10 + node).0.0/24. */
    private function host(int $node, int $host): string
    {
        return sprintf('10.%d.0.%d', 10 + $node, $host);
    }

    /** @param  array<string, mixed>  $attributes */
    private function address(Iface $iface, Subnet $subnet, string $ip, array $attributes = []): IpAddress
    {
        return IpAddress::factory()->createOne([
            'iface_id' => $iface->id,
            'subnet_id' => $subnet->id,
            'ip_address' => $ip,
            'speed_class_id' => SpeedClass::query()->inRandomOrder()->value('id'),
            'speed_group_id' => SpeedGroup::query()->orderByDesc('id')->value('id'),
            ...$attributes,
        ]);
    }

    private function watch(Device $device, User $user, MonitorState $state): void
    {
        DeviceAdmin::factory()->createOne(['device_id' => $device->id, 'user_id' => $user->id]);
        DeviceEngineer::factory()->createOne([
            'device_id' => $device->id,
            'user_id' => User::query()->where('member_id', OperatorSeeder::ASSOCIATION)->value('id'),
        ]);
        MonitorHost::factory()->createOne(['device_id' => $device->id, 'state' => $state, 'state_changed' => false]);
    }

    /**
     * How the nodes are reached and named: the links offered beside a device and a DNS zone.
     *
     * @param  list<array{Device, Link}>  $nodes
     */
    private function management(array $nodes): void
    {
        foreach ([['Webový management', 'https://{ip_address}'], ['Winbox', 'winbox://{ip_address}']] as [$name, $pattern]) {
            $active = DeviceActiveLink::factory()->createOne([
                'name' => $name,
                'title' => $name,
                'url_pattern' => $pattern,
                'show_in_grid' => true,
                'show_in_user_grid' => false,
            ]);

            foreach ($nodes as [$device]) {
                DB::table('device_active_links_map')->insertOrIgnore([
                    'device_active_link_id' => $active->id,
                    'device_id' => $device->id,
                    'type' => 1,
                ]);
            }
        }

        $server = IpAddress::query()->where('ip_address', '10.10.0.1')->value('id');
        $zone = DnsZone::factory()->createOne([
            'zone' => 'vlara.example',
            'fqdn' => 'ns1.vlara.example',
            'nameserver' => 'ns1.vlara.example',
            'email' => 'hostmaster@vlara.example',
            'ip_address_id' => $server,
        ]);

        foreach ([['ns1', 'A', '10.10.0.1', ''], ['www', 'A', '10.11.0.1', ''], ['@', 'MX', 'mail', '10'], ['mail', 'CNAME', 'www', '']] as [$name, $type, $value, $param]) {
            DnsRecord::factory()->createOne(['dns_zone_id' => $zone->id, 'name' => $name, 'type' => $type, 'value' => $value, 'param' => $param]);
        }

        DB::table('dns_zones_map')->insertOrIgnore(['dns_zone_id' => $zone->id, 'ip_address_id' => $server]);
    }

    /** @param  list<Subnet>  $subnets */
    private function clouds(array $subnets): void
    {
        $technicians = User::query()->where('member_id', OperatorSeeder::ASSOCIATION)->value('id');

        foreach ([['Členové na pásmu 5 GHz', [0, 2, 3]], ['Členové na optice', [1]]] as [$name, $members]) {
            $cloud = Cloud::factory()->createOne(['name' => $name]);
            $cloud->users()->attach($technicians);

            foreach ($members as $index) {
                $cloud->subnets()->attach($subnets[$index]->id);
            }
        }
    }

    /** Addresses that are a member's directly, without a device - more than half of them in the production copy. */
    private function ownAddresses(Subnet $subnet): void
    {
        $members = Member::query()->where('id', '!=', OperatorSeeder::ASSOCIATION)->orderByDesc('id')->limit(8)->get();

        foreach ($members as $index => $member) {
            IpAddress::factory()->createOne([
                'member_id' => $member->id,
                'subnet_id' => $subnet->id,
                'ip_address' => $this->host(0, 100 + $index),
            ]);
        }
    }
}
