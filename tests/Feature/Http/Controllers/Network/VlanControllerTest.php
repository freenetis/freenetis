<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/vlans`, the listing of VLANs (legacy `vlans/show_all`).
 */
class VlanControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enable(Module::Networks);
    }

    public function test_it_forbids_a_reader_who_may_not_list_vlans(): void
    {
        $this->read('/app/v1/vlans', reader: $this->userWith('members.view'))->assertForbidden();
    }

    public function test_it_answers_404_while_the_networks_module_is_off(): void
    {
        $this->disable(Module::Networks);

        $this->read('/app/v1/vlans')->assertNotFound();
    }

    /** Legacy orders by the tag. */
    public function test_it_orders_by_the_tag_and_counts_each_device_once(): void
    {
        $high = Vlan::factory()->createOne(['tag_802_1q' => 20, 'name' => 'Klienti']);
        $low = Vlan::factory()->createOne(['tag_802_1q' => 10, 'name' => 'Správa']);
        $device = Device::factory()->createOne();
        $this->carry($low, Iface::factory()->createOne(['device_id' => $device->id]));
        $this->carry($low, Iface::factory()->createOne(['device_id' => $device->id]));
        $this->carry($low, Iface::factory()->createOne());

        $answer = $this->read('/app/v1/vlans');

        $this->assertSame([$low->id, $high->id], $this->column($answer, 'id'));
        $this->assertSame([2, 0], $this->column($answer, 'devices_count'));
        $this->assertSame(['name', 'tag_802_1q', 'devices_count'], array_values(array_diff($this->names($answer->json('meta.columns')), ['id'])));
        $this->assertSame(['resource' => 'vlans', 'key' => 'id'], $this->described($answer, 'columns', 'name')['link']);
    }

    /** The detail does not count them either, so the listing and the detail agree. */
    public function test_an_archived_interface_or_device_is_not_counted(): void
    {
        $vlan = Vlan::factory()->createOne();
        $this->carry($vlan, $archived = Iface::factory()->createOne());
        $archived->delete();
        $device = Device::factory()->createOne();
        $this->carry($vlan, Iface::factory()->createOne(['device_id' => $device->id]));
        $device->delete();

        $this->assertSame([0], $this->column($this->read('/app/v1/vlans'), 'devices_count'));
    }

    public function test_it_searches_the_name_and_the_tag_and_filters_by_the_tag(): void
    {
        $this->listingReader();
        $optics = Vlan::factory()->createOne(['tag_802_1q' => 300, 'name' => 'Optika Zlín']);
        $cameras = Vlan::factory()->createOne(['tag_802_1q' => 47, 'name' => 'Kamery']);

        $this->assertSame([$optics->id], $this->column($this->read('/app/v1/vlans', 'filter[search]=zlin'), 'id'));
        $this->assertSame([$cameras->id], $this->column($this->read('/app/v1/vlans', 'filter[search]=47'), 'id'));
        $this->assertSame([$optics->id], $this->column($this->read('/app/v1/vlans', 'filter[tag_802_1q][gt][0]=100'), 'id'));
    }

    public function test_every_row_says_which_actions_hold_for_it(): void
    {
        $uri = $this->listingWith(2);

        $this->read($uri)->assertJsonPath('data.0.actions', ['show'])->assertJsonPath('data.1.actions', ['show']);

        $editor = $this->userWith('vlans.vlan.view', 'vlans.vlan.new', 'vlans.vlan.edit', 'vlans.vlan.delete');
        $answer = $this->read($uri, reader: $editor)->assertJsonPath('data.0.actions', ['show', 'edit', 'delete']);

        $this->assertSame(['create', 'show', 'edit', 'delete'], $this->names($answer->json('meta.actions')));
        $this->assertEquals(
            ['kind' => 'form', 'uri' => 'vlans/create', 'target' => 'dialog', 'after' => 'open_record', 'to' => ['resource' => 'vlans', 'id' => '{id}']],
            array_intersect_key($this->described($answer, 'actions', 'create'), array_flip(['kind', 'uri', 'target', 'after', 'to'])),
        );
        $this->assertEquals(
            ['kind' => 'request', 'uri' => 'vlans/{id}', 'method' => 'DELETE', 'after' => 'reload'],
            array_intersect_key($this->described($answer, 'actions', 'delete'), array_flip(['kind', 'uri', 'method', 'after'])),
        );
        $this->assertIsString($this->described($answer, 'actions', 'delete')['confirm']);
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $uri = $this->listingWith(2);

        ContractSchema::assertMatches('app/vlans', $this->read($uri, reader: $this->userWith('vlans.vlan.view', 'vlans.vlan.edit', 'vlans.vlan.new', 'vlans.vlan.delete'))->getContent());
    }

    private function carry(Vlan $vlan, Iface $iface): void
    {
        IfacesVlan::factory()->createOne(['vlan_id' => $vlan->id, 'iface_id' => $iface->id]);
    }

    protected function listingWith(int $rows): string
    {
        $this->listingReader();

        while (Vlan::query()->count() < $rows) {
            Vlan::factory()->createOne();
        }

        return '/app/v1/vlans';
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
