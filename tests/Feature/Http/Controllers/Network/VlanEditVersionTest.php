<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Http\Forms\Network\VlanForm;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ContractSchema;
use Tests\Support\OpensVlanForm;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** An edit is saved only over what its form was opened with (`If-Match`); legacy never asked this. */
class VlanEditVersionTest extends TestCase
{
    use OpensVlanForm;
    use RefreshDatabase;
    use UserWithPermissions;

    private const string STALE = 'Záznam se mezitím změnil. Uložené změny jsou doplněné do formuláře a vaše úpravy zůstaly; kde se liší, je to vyznačené. Zkontrolujte formulář a uložte znovu.';

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);
        $this->withHeader('Accept-Language', 'cs');
    }

    public function test_only_the_form_of_a_stored_vlan_carries_its_version(): void
    {
        $vlan = Vlan::factory()->createOne();
        $all = $this->actingAs($this->userWith('vlans.vlan.view', 'vlans.vlan.new', 'vlans.vlan.edit', 'vlans.vlan.delete'));

        $all->getJson("/app/v1/vlans/{$vlan->id}/edit")->assertOk()
            ->assertJsonPath('meta.version', VlanForm::for($vlan)->version());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string) VlanForm::for($vlan)->version());
        $all->getJson('/app/v1/vlans/create')->assertOk()->assertJsonMissingPath('meta.version');
        $all->getJson("/app/v1/vlans/{$vlan->id}/archival/create")->assertOk()->assertJsonMissingPath('meta.version');
        $all->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => 'Nahrazen'])->assertOk();
    }

    public function test_the_version_follows_the_values_of_the_form_and_the_key_of_the_installation(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => null]);
        $editor = $this->actingAs($this->userWith('vlans.vlan.edit'));
        $opened = VlanForm::for($vlan)->version();

        $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => null], $this->opened($vlan))->assertOk();
        $this->assertSame($opened, VlanForm::for($vlan->refresh())->version(), 'The same values save the same version.');

        IfacesVlan::factory()->createOne(['vlan_id' => $vlan->id, 'iface_id' => Iface::factory(), 'port_vlan' => true]);
        $this->assertSame($opened, VlanForm::for($vlan->refresh())->version(), 'What the form does not edit is not asked.');

        $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], ['If-Match' => '"'.$opened.'"'])->assertOk();
        $this->assertNotSame($opened, VlanForm::for($vlan->refresh())->version());

        $saved = VlanForm::for($vlan)->version();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->assertNotSame($saved, VlanForm::for($vlan)->version());
    }

    public function test_an_edit_of_a_vlan_changed_meanwhile_saves_nothing_and_answers_the_form_as_stored(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => null]);
        $opened = $this->opened($vlan);
        $editor = $this->actingAs($this->userWith('vlans.vlan.edit'));

        $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery jih', 'tag_802_1q' => 47], $opened)->assertOk();
        $answer = $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 48, 'comment' => 'Na sloupech'], $opened)
            ->assertStatus(412)
            ->assertJsonPath('message', self::STALE)
            ->assertJsonPath('data', ['name' => 'Kamery jih', 'tag_802_1q' => 47, 'comment' => null])
            ->assertJsonPath('meta.version', VlanForm::for($vlan->refresh())->version())
            ->assertJsonPath('meta.submit', ['method' => 'PUT', 'uri' => 'vlans/'.$vlan->id])
            ->assertJsonPath('meta.groups.0.name', 'basic');

        ContractSchema::assertMatches('app/vlanStale', (string) $answer->getContent());
        $this->assertSame(['Kamery jih', 47, null], [$vlan->name, $vlan->tag_802_1q, $vlan->comment]);
    }

    public function test_a_change_made_by_legacy_is_caught_too(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47]);
        $opened = $this->opened($vlan);
        DB::table('vlans')->where('id', $vlan->id)->update(['comment' => 'Zapsáno ve staré verzi']);

        $this->actingAs($this->userWith('vlans.vlan.edit'))
            ->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], $opened)
            ->assertStatus(412)->assertJsonPath('data.comment', 'Zapsáno ve staré verzi');
        $this->assertSame('Kamery', $vlan->refresh()->name);
    }

    public function test_an_edit_without_the_version_is_refused_before_it_is_read(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47]);
        $editor = $this->actingAs($this->userWith('vlans.vlan.edit'));

        foreach ([[], ['If-Match' => ''], ['If-Match' => '  ']] as $headers) {
            $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], $headers)
                ->assertStatus(428)
                ->assertExactJson(['message' => 'Úpravu nejde uložit bez verze formuláře. Načtěte formulář znovu.']);
        }

        $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'x', 'tag_802_1q' => 0])->assertStatus(428)->assertJsonMissingPath('errors');
        $this->actingAs($this->userWith('vlans.vlan.view'))
            ->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47])->assertForbidden();
        $this->assertSame('Kamery', $vlan->refresh()->name);
    }

    public function test_the_version_is_compared_as_a_strong_tag_and_a_star_saves_over_anything(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47]);
        $editor = $this->actingAs($this->userWith('vlans.vlan.edit'));
        $version = (string) VlanForm::for($vlan)->version();

        foreach ([$version, 'W/"'.$version.'"', '"'.strtoupper($version).'"', '"jiná", "další"'] as $asked) {
            $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], ['If-Match' => $asked])
                ->assertStatus(412);
        }

        $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], ['If-Match' => '"jiná", "'.$version.'"'])->assertOk();
        $editor->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery západ', 'tag_802_1q' => 47], ['If-Match' => '*'])->assertOk();
        $this->assertSame('Kamery západ', $vlan->refresh()->name);
    }

    public function test_who_may_not_edit_learns_nothing_of_the_version_and_a_stale_form_is_not_judged_by_its_values(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47]);

        $this->actingAs($this->userWith('vlans.vlan.view'))
            ->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'x', 'tag_802_1q' => 47], ['If-Match' => '"jiná"'])->assertForbidden();
        $this->actingAs($this->userWith('vlans.vlan.edit'))
            ->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'x', 'tag_802_1q' => 0], ['If-Match' => '"jiná"'])
            ->assertStatus(412)->assertJsonMissingPath('errors');
    }

    public function test_a_vlan_archived_meanwhile_is_not_found(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47]);
        $opened = $this->opened($vlan);
        $vlan->delete();

        $this->actingAs($this->userWith('vlans.vlan.edit'))
            ->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], $opened)->assertNotFound();
    }
}
