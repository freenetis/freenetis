<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Domain\Users\Queries\UserTenants;
use App\Http\Tables\Network\VlanTable;
use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    /** @return list<int> */
    protected function pageSizes(): array
    {
        return [10, 20, 30, 40, 50];
    }

    protected function pageSize(): int
    {
        return 50;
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
        $answer = $this->read($uri, reader: $editor)->assertJsonPath('data.0.actions', ['show', 'edit', 'archive']);

        $this->assertSame(['create', 'show', 'edit', 'archive'], $this->names($answer->json('meta.actions')));
        $this->assertEquals(
            ['kind' => 'form', 'uri' => 'vlans/create', 'target' => 'dialog', 'after' => 'open_record', 'to' => ['resource' => 'vlans', 'id' => '{id}']],
            array_intersect_key($this->described($answer, 'actions', 'create'), array_flip(['kind', 'uri', 'target', 'after', 'to'])),
        );
        $this->assertEquals(
            ['kind' => 'form', 'uri' => 'vlans/{id}/archival/create', 'target' => 'dialog', 'after' => 'reload'],
            array_intersect_key($this->described($answer, 'actions', 'archive'), array_flip(['kind', 'uri', 'target', 'after'])),
        );
    }

    public function test_the_archive_stays_out_unless_the_reader_sees_it_and_asks_for_it(): void
    {
        $live = Vlan::factory()->createOne(['tag_802_1q' => 10]);
        $archived = Vlan::factory()->createOne(['tag_802_1q' => 30]);
        $archived->delete();
        $archive = $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'vlans.vlan.restore', 'vlans.vlan.delete_permanently');

        $plain = $this->read('/app/v1/vlans')->assertJsonPath('meta.archive', ['key' => 'archived']);
        $this->assertSame([$live->id], $this->column($plain, 'id'));
        $this->assertNotContains('archive', $this->names($plain->json('meta.filters')));
        $this->read('/app/v1/vlans', 'filter[archive][is][0]=archived')->assertStatus(400);

        $offered = $this->read('/app/v1/vlans', reader: $archive);
        $this->assertSame([$live->id], $this->column($offered, 'id'));
        $this->assertEquals(
            ['type' => 'select', 'default' => [['operation' => 'is', 'value' => 'active']]],
            array_intersect_key($this->described($offered, 'filters', 'archive'), array_flip(['type', 'default'])),
        );
        $this->assertSame(['active', 'archived'], data_get($this->described($offered, 'filters', 'archive'), 'options.*.value'));

        $only = $this->read('/app/v1/vlans', 'filter[archive][is][0]=archived', $archive);
        $this->assertSame([$archived->id], $this->column($only, 'id'));
        $this->assertIsString($only->json('data.0.archived.at'));
        $only->assertJsonPath('data.0.actions', ['show', 'restore', 'delete']);

        $this->assertSame([], $this->column($this->read('/app/v1/vlans', 'filter[archive][is][0]=archived&filter[archive][is][1]=active', $archive), 'id'), 'All conditions hold together.');

        $both = $this->read('/app/v1/vlans', 'filter[archive][is][0]=active,archived', $archive);
        $this->assertSame([$live->id, $archived->id], $this->column($both, 'id'));
        $this->assertNull($both->json('data.0.archived'));
    }

    /** A row says who archived it only to a reader who may see that user. */
    public function test_a_row_says_who_archived_it_only_to_whom_may_see_that_user(): void
    {
        $archivist = $this->userWith('members.view');
        $vlan = Vlan::factory()->createOne(['tag_802_1q' => 5]);
        app(ArchiveRecord::class)->handle($vlan, $archivist, 'Duplicita');
        $query = 'filter[archive][is][0]=archived';

        $hidden = $this->read('/app/v1/vlans', $query, $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived'));
        $this->assertSame(['at', 'note'], array_keys((array) $hidden->json('data.0.archived')));

        $shown = $this->read('/app/v1/vlans', $query, $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'users.view'))
            ->assertJsonPath('data.0.archived.by', $archivist->fullName());
        ContractSchema::assertMatches('app/vlans', (string) $shown->getContent());
    }

    /** Who archived each row is read for the page at once, not row by row. */
    public function test_the_archive_costs_the_same_queries_however_many_rows(): void
    {
        $archive = $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'users.view');
        $this->actingAs($archive);

        foreach (range(1, 3) as $tag) {
            $vlan = Vlan::factory()->createOne(['tag_802_1q' => $tag]);
            app(ArchiveRecord::class)->handle($vlan, $this->userWith('members.view'), null);
        }

        $count = function () use ($archive): int {
            // Kept for one request, and the requests of a test share the application.
            app()->forgetInstance(UserTenants::class);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->read('/app/v1/vlans', 'filter[archive][is][0]=archived', $archive)->assertOk();

            return count(DB::getQueryLog());
        };

        $count();
        $three = $count();
        $vlan = Vlan::factory()->createOne(['tag_802_1q' => 4]);
        app(ArchiveRecord::class)->handle($vlan, $this->userWith('members.view'), null);

        $this->assertSame($three, $count());
    }

    /** A saved view with the archive filter loses it for a reader who no longer sees the archive. */
    public function test_a_saved_view_drops_the_archive_for_whom_does_not_see_it(): void
    {
        $view = [
            'v' => 1, 'sort' => null, 'search' => null, 'columns' => null, 'per_page' => null,
            'filters' => [['name' => 'archive', 'conditions' => [['operation' => 'is', 'value' => 'archived']]]],
        ];

        $seen = VlanTable::for($this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived'))->viewCheck()->prune($view);
        $this->assertSame([], $seen['dropped']);

        $lost = VlanTable::for($this->userWith('vlans.vlan.view'))->viewCheck()->prune($view);
        $this->assertSame([['filter', 'archive']], array_map(static fn (array $one): array => [$one['kind'], $one['name']], $lost['dropped']));
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $uri = $this->listingWith(2);

        ContractSchema::assertMatches('app/vlans', $this->read($uri, reader: $this->userWith('vlans.vlan.view', 'vlans.vlan.edit', 'vlans.vlan.new', 'vlans.vlan.delete'))->getContent());

        Vlan::query()->firstOrFail()->delete();
        $archive = $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'vlans.vlan.restore', 'vlans.vlan.delete_permanently');
        ContractSchema::assertMatches('app/vlans', $this->read($uri, 'filter[archive][is][0]=active,archived', $archive)->getContent());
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
