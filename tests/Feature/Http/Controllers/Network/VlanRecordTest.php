<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * One VLAN: its detail, its form and what saves and deletes it (legacy `vlans/show`, `add`, `edit`, `delete`).
 */
class VlanRecordTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private const array ALL = ['vlans.vlan.view', 'vlans.vlan.new', 'vlans.vlan.edit', 'vlans.vlan.delete'];

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);
        $this->withHeader('Accept-Language', 'cs');
    }

    public function test_the_detail_says_what_the_reader_may_do_with_it(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Správa', 'tag_802_1q' => 10, 'comment' => 'Jen pro správce']);

        $this->actingAs($this->userWith('vlans.vlan.view'))->getJson('/app/v1/vlans/'.$vlan->id)->assertOk()
            ->assertExactJson(['data' => ['id' => $vlan->id, 'name' => 'Správa', 'tag_802_1q' => 10, 'comment' => 'Jen pro správce', 'actions' => []], 'meta' => ['actions' => []]]);

        $answer = $this->actingAs($this->userWith(...self::ALL))->getJson('/app/v1/vlans/'.$vlan->id)
            ->assertJsonPath('data.actions', ['edit', 'delete']);

        $this->assertSame(['edit', 'delete'], array_column((array) $answer->json('meta.actions'), 'name'));
        $this->assertSame(['resource' => 'vlans'], $answer->json('meta.actions.1.to'));
        $this->assertSame('open_listing', $answer->json('meta.actions.1.after'));
        $this->assertSame('reload', $answer->json('meta.actions.0.after'));
    }

    public function test_every_address_asks_its_right_and_the_module(): void
    {
        $vlan = Vlan::factory()->createOne();
        $nobody = $this->userWith('members.view');
        $id = $vlan->id;

        $this->actingAs($nobody)->getJson("/app/v1/vlans/{$id}")->assertForbidden();
        $this->actingAs($nobody)->getJson("/app/v1/vlans/{$id}/devices")->assertForbidden();
        $this->actingAs($nobody)->getJson('/app/v1/vlans/create')->assertForbidden();
        $this->actingAs($nobody)->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertForbidden();
        $this->actingAs($nobody)->getJson("/app/v1/vlans/{$id}/edit")->assertForbidden();
        $this->actingAs($nobody)->putJson("/app/v1/vlans/{$id}", ['name' => 'Jiný', 'tag_802_1q' => 5])->assertForbidden();
        $this->actingAs($nobody)->deleteJson("/app/v1/vlans/{$id}")->assertForbidden();

        app(Settings::class)->set(Module::Networks->setting(), false);
        $all = $this->userWith(...self::ALL);

        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}")->assertNotFound();
        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}/devices")->assertNotFound();
        $this->actingAs($all)->getJson('/app/v1/vlans/create')->assertNotFound();
        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}/edit")->assertNotFound();
        $this->actingAs($all)->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertNotFound();
        $this->actingAs($all)->putJson("/app/v1/vlans/{$id}", ['name' => 'Jiný', 'tag_802_1q' => 5])->assertNotFound();
        $this->actingAs($all)->deleteJson("/app/v1/vlans/{$id}")->assertNotFound();
        $this->assertModelExists($vlan);
    }

    public function test_a_stranger_is_asked_to_sign_in_first(): void
    {
        $id = Vlan::factory()->createOne()->id;

        $this->getJson("/app/v1/vlans/{$id}")->assertUnauthorized();
        $this->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertUnauthorized();
        $this->deleteJson("/app/v1/vlans/{$id}")->assertUnauthorized();
        $this->assertDatabaseCount('vlans', 1);
    }

    public function test_an_edit_that_does_not_send_the_comment_leaves_it_as_stored(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => 'Na sloupech']);

        $this->actingAs($this->userWith('vlans.vlan.edit'))->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47])
            ->assertOk()->assertJsonPath('data.comment', 'Na sloupech');

        $this->assertSame(['Kamery sever', 'Na sloupech'], [$vlan->refresh()->name, $vlan->comment]);
    }

    public function test_the_form_of_a_new_vlan_describes_its_fields(): void
    {
        $answer = $this->actingAs($this->userWith('vlans.vlan.new'))->getJson('/app/v1/vlans/create')->assertOk()
            ->assertJsonPath('data', ['name' => null, 'tag_802_1q' => null, 'comment' => null])
            ->assertJsonPath('meta.submit', ['method' => 'POST', 'uri' => 'vlans'])
            ->assertJsonPath('meta.groups.0.label', 'Základní údaje');

        $fields = array_column((array) $answer->json('meta.groups.0.fields'), null, 'name');
        $this->assertSame(['text', 'number', 'textarea'], array_column($fields, 'type'));
        $this->assertSame([true, 3, 250], [data_get($fields, 'name.required'), data_get($fields, 'name.min_length'), data_get($fields, 'name.max_length')]);
        $this->assertSame([true, 1, 4094, true], [data_get($fields, 'tag_802_1q.required'), data_get($fields, 'tag_802_1q.min'), data_get($fields, 'tag_802_1q.max'), data_get($fields, 'tag_802_1q.stepper')]);
        $this->assertSame([false, 254, 'full'], [data_get($fields, 'comment.required'), data_get($fields, 'comment.max_length'), data_get($fields, 'comment.span')]);
    }

    public function test_every_group_and_field_has_its_label_in_both_languages(): void
    {
        $editor = $this->userWith('vlans.vlan.new');

        foreach (['cs', 'en'] as $language) {
            $groups = (array) $this->actingAs($editor)->getJson('/app/v1/vlans/create?lang='.$language)->json('meta.groups');

            foreach ($groups as $group) {
                $this->assertTranslated(data_get($group, 'label'), $language);

                foreach ((array) data_get($group, 'fields') as $field) {
                    $this->assertTranslated(data_get($field, 'label'), $language);
                }
            }
        }
    }

    public function test_the_form_of_a_stored_vlan_opens_with_its_values(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => null]);

        $this->actingAs($this->userWith('vlans.vlan.edit'))->getJson("/app/v1/vlans/{$vlan->id}/edit")->assertOk()
            ->assertJsonPath('data', ['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => null])
            ->assertJsonPath('meta.submit', ['method' => 'PUT', 'uri' => 'vlans/'.$vlan->id]);
    }

    public function test_a_new_vlan_is_saved_and_answered_with_a_message(): void
    {
        $answer = $this->actingAs($this->userWith('vlans.vlan.new'))
            ->postJson('/app/v1/vlans', ['name' => 'Optika', 'tag_802_1q' => 300, 'comment' => 'Páteř'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Optika')
            ->assertJsonPath('meta.message', 'VLAN byl úspěšně uložen.');

        $vlan = Vlan::query()->whereKey($answer->json('data.id'))->sole();
        $this->assertSame(['Optika', 300, 'Páteř'], [$vlan->name, $vlan->tag_802_1q, $vlan->comment]);
    }

    public function test_the_rules_of_legacy_hold_with_the_range_of_802_1q(): void
    {
        Vlan::factory()->createOne(['tag_802_1q' => 300]);
        $editor = $this->userWith('vlans.vlan.new');

        $this->actingAs($editor)->postJson('/app/v1/vlans', ['name' => 'ab', 'tag_802_1q' => 300])
            ->assertUnprocessable()
            ->assertJsonPath('errors.tag_802_1q', ['Už existuje VLAN s tímto tagem.'])
            ->assertJsonValidationErrors(['name']);

        foreach ([0, 4095, 'abc', null] as $tag) {
            $this->actingAs($editor)->postJson('/app/v1/vlans', ['name' => 'Správa', 'tag_802_1q' => $tag])
                ->assertUnprocessable()->assertJsonValidationErrors(['tag_802_1q']);
        }

        $this->actingAs($editor)->postJson('/app/v1/vlans', ['name' => 'Správa', 'tag_802_1q' => 4094, 'comment' => str_repeat('x', 255)])
            ->assertUnprocessable()->assertJsonValidationErrors(['comment']);
        $this->assertSame(1, Vlan::query()->count());
    }

    public function test_an_edited_vlan_keeps_its_own_tag_and_must_keep_one(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47]);
        Vlan::factory()->createOne(['tag_802_1q' => 48]);
        $editor = $this->userWith('vlans.vlan.edit');

        $this->actingAs($editor)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery venku', 'tag_802_1q' => 47, 'comment' => null])
            ->assertOk()->assertJsonPath('data.name', 'Kamery venku')->assertJsonPath('meta.message', 'VLAN byl úspěšně uložen.');
        $this->actingAs($editor)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery', 'tag_802_1q' => 48])
            ->assertUnprocessable()->assertJsonValidationErrors(['tag_802_1q']);
        $this->actingAs($editor)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery', 'tag_802_1q' => null])
            ->assertUnprocessable()->assertJsonValidationErrors(['tag_802_1q']);

        $this->assertSame(['Kamery venku', 47], [$vlan->refresh()->name, $vlan->tag_802_1q]);
    }

    public function test_every_answer_has_the_shape_the_frontend_reads(): void
    {
        $vlan = Vlan::factory()->createOne(['comment' => 'Páteř']);
        $all = $this->actingAs($this->userWith(...self::ALL));

        ContractSchema::assertMatches('app/vlan', $all->getJson("/app/v1/vlans/{$vlan->id}")->getContent());
        ContractSchema::assertMatches('app/vlanForm', $all->getJson('/app/v1/vlans/create')->getContent());
        ContractSchema::assertMatches('app/vlanForm', $all->getJson("/app/v1/vlans/{$vlan->id}/edit")->getContent());
        ContractSchema::assertMatches('app/vlanSaved', $all->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertCreated()->getContent());
        ContractSchema::assertMatches('app/vlanSaved', $all->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Jiný', 'tag_802_1q' => 6])->assertOk()->getContent());
        ContractSchema::assertMatches('app/vlanDeleted', $all->deleteJson("/app/v1/vlans/{$vlan->id}")->assertOk()->getContent());
    }

    /** As in legacy, the VLAN goes for good and leaves the ports that carried it. */
    public function test_a_deleted_vlan_is_gone_with_its_place_on_the_ports(): void
    {
        $vlan = Vlan::factory()->createOne();
        $carried = IfacesVlan::factory()->createOne(['vlan_id' => $vlan->id, 'iface_id' => Iface::factory()]);

        $this->actingAs($this->userWith('vlans.vlan.delete'))->deleteJson("/app/v1/vlans/{$vlan->id}")
            ->assertOk()->assertExactJson(['meta' => ['message' => 'VLAN byl smazán.']]);

        $this->assertModelMissing($vlan);
        $this->assertModelMissing($carried);
    }

    private function assertTranslated(mixed $label, string $language): void
    {
        $this->assertIsString($label, $language);
        $this->assertStringNotContainsString('vlans.', $label, $language);
    }
}
