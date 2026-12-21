<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Models\Activity;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PDOException;
use Tests\Support\ContractSchema;
use Tests\Support\OpensVlanForm;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * One VLAN: its detail, its form and what saves, archives, restores and deletes it (legacy `vlans/show`, `add`,
 * `edit`, `delete`; the archive is new).
 */
class VlanRecordTest extends TestCase
{
    use OpensVlanForm;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array ALL = ['vlans.vlan.view', 'vlans.vlan.new', 'vlans.vlan.edit', 'vlans.vlan.delete'];

    private const array ARCHIVE = [...self::ALL, 'vlans.vlan.view_archived', 'vlans.vlan.restore', 'vlans.vlan.delete_permanently'];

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
            ->assertExactJson(['data' => ['id' => $vlan->id, 'name' => 'Správa', 'tag_802_1q' => 10, 'comment' => 'Jen pro správce', 'archived' => null, 'sections' => ['devices' => true, 'activities' => false], 'actions' => []], 'meta' => ['actions' => []]]);

        $answer = $this->actingAs($this->userWith(...self::ALL))->getJson('/app/v1/vlans/'.$vlan->id)
            ->assertJsonPath('data.actions', ['edit', 'archive']);

        $this->assertSame(['edit', 'archive'], array_column((array) $answer->json('meta.actions'), 'name'));
        $this->assertSame('reload', $answer->json('meta.actions.0.after'));
        $this->assertSame('open_listing', $answer->json('meta.actions.1.after'), 'Who does not see the archive leaves the page.');
        $this->assertSame(['resource' => 'vlans'], $answer->json('meta.actions.1.to'));
        $this->assertSame(['form', 'dialog', 'vlans/{id}/archival/create'], [$answer->json('meta.actions.1.kind'), $answer->json('meta.actions.1.target'), $answer->json('meta.actions.1.uri')]);

        $this->actingAs($this->userWith(...self::ARCHIVE))->getJson('/app/v1/vlans/'.$vlan->id)
            ->assertJsonPath('data.actions', ['edit', 'archive'])
            ->assertJsonPath('meta.actions.1.after', 'reload');
    }

    public function test_an_archived_vlan_shows_to_whom_sees_the_archive_with_what_brings_it_back(): void
    {
        $vlan = $this->archived(['name' => 'Hosté', 'tag_802_1q' => 30]);

        $answer = $this->actingAs($this->userWith(...self::ARCHIVE))->getJson('/app/v1/vlans/'.$vlan->id)->assertOk()
            ->assertJsonPath('data.actions', ['restore', 'delete']);
        $this->assertIsString($answer->json('data.archived.at'));
        $this->assertSame('vlans/{id}/restoration', $answer->json('meta.actions.0.uri'));
        $this->assertSame('Chcete tento VLAN obnovit? Vrátí se do výpisu i na porty, které ho nesly.', $answer->json('meta.actions.0.confirm'));
        $this->assertSame(['vlans/{id}/permanently', 'open_listing'], [$answer->json('meta.actions.1.uri'), $answer->json('meta.actions.1.after')]);
        $this->actingAs($this->userWith(...self::ARCHIVE))->getJson("/app/v1/vlans/{$vlan->id}/devices")->assertOk();

        $this->actingAs($this->userWith(...self::ALL))->getJson('/app/v1/vlans/'.$vlan->id)->assertNotFound();
        $this->actingAs($this->userWith(...self::ALL))->getJson("/app/v1/vlans/{$vlan->id}/devices")->assertNotFound();
    }

    public function test_an_archived_vlan_is_neither_edited_nor_archived_again(): void
    {
        $vlan = $this->archived(['name' => 'Hosté', 'tag_802_1q' => 30]);
        $all = $this->actingAs($this->userWith(...self::ARCHIVE));

        $all->getJson("/app/v1/vlans/{$vlan->id}/edit")->assertNotFound();
        $all->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Jiný', 'tag_802_1q' => 31])->assertNotFound();
        $all->deleteJson("/app/v1/vlans/{$vlan->id}")->assertNotFound();
        $all->getJson("/app/v1/vlans/{$vlan->id}/archival/create")->assertNotFound();
        $this->assertSame(['Hosté', 30], [$vlan->refresh()->name, $vlan->tag_802_1q]);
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
        $this->actingAs($nobody)->getJson("/app/v1/vlans/{$id}/archival/create")->assertForbidden();
        $this->actingAs($nobody)->deleteJson("/app/v1/vlans/{$id}")->assertForbidden();
        $this->actingAs($nobody)->putJson("/app/v1/vlans/{$id}/restoration")->assertForbidden();
        $this->actingAs($nobody)->deleteJson("/app/v1/vlans/{$id}/permanently")->assertForbidden();

        app(Settings::class)->set(Module::Networks->setting(), false);
        $all = $this->userWith(...self::ARCHIVE);

        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}")->assertNotFound();
        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}/devices")->assertNotFound();
        $this->actingAs($all)->getJson('/app/v1/vlans/create')->assertNotFound();
        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}/edit")->assertNotFound();
        $this->actingAs($all)->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertNotFound();
        $this->actingAs($all)->putJson("/app/v1/vlans/{$id}", ['name' => 'Jiný', 'tag_802_1q' => 5])->assertNotFound();
        $this->actingAs($all)->getJson("/app/v1/vlans/{$id}/archival/create")->assertNotFound();
        $this->actingAs($all)->deleteJson("/app/v1/vlans/{$id}")->assertNotFound();
        $this->actingAs($all)->putJson("/app/v1/vlans/{$id}/restoration")->assertNotFound();
        $this->actingAs($all)->deleteJson("/app/v1/vlans/{$id}/permanently")->assertNotFound();
        $this->assertNotSoftDeleted($vlan);
    }

    public function test_a_stranger_is_asked_to_sign_in_first(): void
    {
        $id = Vlan::factory()->createOne()->id;

        $this->getJson("/app/v1/vlans/{$id}")->assertUnauthorized();
        $this->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertUnauthorized();
        $this->deleteJson("/app/v1/vlans/{$id}")->assertUnauthorized();
        $this->putJson("/app/v1/vlans/{$id}/restoration")->assertUnauthorized();
        $this->deleteJson("/app/v1/vlans/{$id}/permanently")->assertUnauthorized();
        $this->assertDatabaseCount('vlans', 1);
    }

    public function test_an_edit_that_does_not_send_the_comment_leaves_it_as_stored(): void
    {
        $vlan = Vlan::factory()->createOne(['name' => 'Kamery', 'tag_802_1q' => 47, 'comment' => 'Na sloupech']);

        $this->actingAs($this->userWith('vlans.vlan.edit'))->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery sever', 'tag_802_1q' => 47], $this->opened($vlan))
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

        $this->actingAs($editor)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery venku', 'tag_802_1q' => 47, 'comment' => null], $this->opened($vlan))
            ->assertOk()->assertJsonPath('data.name', 'Kamery venku')->assertJsonPath('meta.message', 'VLAN byl úspěšně uložen.');
        $this->actingAs($editor)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery', 'tag_802_1q' => 48], $this->opened($vlan))
            ->assertUnprocessable()->assertJsonValidationErrors(['tag_802_1q']);
        $this->actingAs($editor)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Kamery', 'tag_802_1q' => null], $this->opened($vlan))
            ->assertUnprocessable()->assertJsonValidationErrors(['tag_802_1q']);

        $this->assertSame(['Kamery venku', 47], [$vlan->refresh()->name, $vlan->tag_802_1q]);
    }

    public function test_every_answer_has_the_shape_the_frontend_reads(): void
    {
        $vlan = Vlan::factory()->createOne(['comment' => 'Páteř']);
        $all = $this->actingAs($this->userWith(...self::ARCHIVE));

        ContractSchema::assertMatches('app/vlan', $all->getJson("/app/v1/vlans/{$vlan->id}")->getContent());
        ContractSchema::assertMatches('app/vlanForm', $all->getJson('/app/v1/vlans/create')->getContent());
        ContractSchema::assertMatches('app/vlanForm', $all->getJson("/app/v1/vlans/{$vlan->id}/edit")->getContent());
        ContractSchema::assertMatches('app/vlanSaved', $all->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertCreated()->getContent());
        ContractSchema::assertMatches('app/vlanSaved', $all->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Jiný', 'tag_802_1q' => 6], $this->opened($vlan))->assertOk()->getContent());
        ContractSchema::assertMatches('app/formMeta', (string) json_encode($all->getJson("/app/v1/vlans/{$vlan->id}/archival/create")->assertOk()->json('meta')));
        ContractSchema::assertMatches('app/vlanArchived', $all->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => 'Nahrazen'])->assertOk()->getContent());
        ContractSchema::assertMatches('app/vlan', $all->getJson("/app/v1/vlans/{$vlan->id}")->getContent());
        ContractSchema::assertMatches('app/vlanRestored', $all->putJson("/app/v1/vlans/{$vlan->id}/restoration")->assertOk()->getContent());
        $all->deleteJson("/app/v1/vlans/{$vlan->id}")->assertOk();
        ContractSchema::assertMatches('app/vlanDeleted', $all->deleteJson("/app/v1/vlans/{$vlan->id}/permanently")->assertOk()->getContent());
    }

    /** The archive keeps the VLAN on its ports, so restoring it puts it back where it was. */
    public function test_an_archived_vlan_comes_back_to_its_ports(): void
    {
        $vlan = Vlan::factory()->createOne(['tag_802_1q' => 30]);
        $carried = IfacesVlan::factory()->createOne(['vlan_id' => $vlan->id, 'iface_id' => Iface::factory(), 'port_vlan' => true]);
        $all = $this->actingAs($this->userWith(...self::ARCHIVE));

        $all->deleteJson("/app/v1/vlans/{$vlan->id}")->assertOk()->assertJsonPath('meta.message', 'VLAN byl archivován.');
        $this->assertSoftDeleted($vlan);
        $this->assertModelExists($carried);

        $all->putJson("/app/v1/vlans/{$vlan->id}/restoration")->assertOk()
            ->assertJsonPath('data.archived', null)
            ->assertJsonPath('meta.message', 'VLAN byl obnoven.');
        $this->assertNotSoftDeleted($vlan);
        $this->assertModelExists($carried);
    }

    /** The dialog confirms the archiving with what legacy's confirmation said and takes an optional note. */
    public function test_the_archive_dialog_says_what_happens_and_asks_for_a_note(): void
    {
        $vlan = Vlan::factory()->createOne();

        $answer = $this->actingAs($this->userWith(...self::ALL))->getJson("/app/v1/vlans/{$vlan->id}/archival/create")->assertOk()
            ->assertJsonPath('data', ['deleted_note' => null])
            ->assertJsonPath('meta.submit', ['method' => 'DELETE', 'uri' => 'vlans/'.$vlan->id])
            ->assertJsonPath('meta.groups.0.description', 'Chcete tento VLAN archivovat? Z výpisu zmizí, dokud ho neobnovíte. U portů zůstane přiřazený.');

        $this->assertSame(['deleted_note', 'textarea', false, 254], [
            $answer->json('meta.groups.0.fields.0.name'),
            $answer->json('meta.groups.0.fields.0.type'),
            $answer->json('meta.groups.0.fields.0.required'),
            $answer->json('meta.groups.0.fields.0.max_length'),
        ]);
    }

    /** The archive says who archived the VLAN and why; restoring it leaves both in the history, not on the VLAN. */
    public function test_the_archive_keeps_who_and_why_until_the_vlan_comes_back(): void
    {
        $vlan = Vlan::factory()->createOne();
        $archivist = $this->userWith(...self::ARCHIVE, ...['users.view']);
        $archivist->forceFill(['name' => 'Jan', 'surname' => 'Novák'])->save();

        $this->actingAs($archivist)->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => str_repeat('x', 255)])
            ->assertUnprocessable()->assertJsonValidationErrors(['deleted_note']);
        $this->assertNotSoftDeleted($vlan);

        $this->actingAs($archivist)->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => 'Nahrazen VLANem 40'])->assertOk()
            ->assertJsonPath('data.archived.by', 'Jan Novák')
            ->assertJsonPath('data.archived.note', 'Nahrazen VLANem 40');
        $archival = $vlan->archival()->sole();
        $this->assertSame([$archivist->id, 'Nahrazen VLANem 40'], [$archival->causer_id, $archival->getProperty('note')]);

        $this->actingAs($archivist)->putJson("/app/v1/vlans/{$vlan->id}/restoration")->assertOk()->assertJsonPath('data.archived', null);
        $this->assertSame(['archived', 'restored'], Activity::query()->forSubject($vlan)->orderBy('id')->pluck('event')->all());
    }

    public function test_an_archive_without_a_note_says_who_and_nothing_more(): void
    {
        $vlan = Vlan::factory()->createOne();
        $archivist = $this->userWith(...self::ARCHIVE, ...['users.view']);

        $this->actingAs($archivist)->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => ['x']])
            ->assertUnprocessable()->assertJsonValidationErrors(['deleted_note']);

        $answer = $this->actingAs($archivist)->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => '   '])->assertOk()
            ->assertJsonPath('data.archived.note', null)
            ->assertJsonPath('data.archived.by', $archivist->fullName());
        ContractSchema::assertMatches('app/vlanArchived', (string) $answer->getContent());
        $this->assertNull($vlan->archival()->sole()->getProperty('note'));

        $archivist->forceDelete();
        $this->actingAs($this->userWith(...self::ARCHIVE, ...['users.view']))->getJson("/app/v1/vlans/{$vlan->id}")
            ->assertJsonPath('data.archived.note', null)
            ->assertJsonMissingPath('data.archived.by');
    }

    /** Who archived it is a user, so it is said only to a reader who may see that user, archived or not. */
    public function test_who_archived_it_is_said_only_to_whom_may_see_that_user(): void
    {
        $vlan = Vlan::factory()->createOne();
        $archivist = $this->userWith(...self::ARCHIVE);
        $this->actingAs($archivist)->deleteJson("/app/v1/vlans/{$vlan->id}", ['deleted_note' => 'Duplicita'])->assertOk();

        $stranger = $this->actingAs($this->userWith(...self::ARCHIVE))->getJson("/app/v1/vlans/{$vlan->id}")->assertOk();
        $this->assertSame(['at', 'note'], array_keys((array) $stranger->json('data.archived')));
        $this->assertSame('Duplicita', $stranger->json('data.archived.note'));

        $archivist->delete();
        $this->actingAs($this->userWith(...self::ARCHIVE, ...['users.view']))->getJson("/app/v1/vlans/{$vlan->id}")
            ->assertJsonPath('data.archived.by', $archivist->fullName());
    }

    /** An archived VLAN gives its tag up; it comes back only while no VLAN in use holds it. */
    public function test_the_tag_of_an_archived_vlan_is_free_and_restoring_it_asks_for_it_again(): void
    {
        $old = $this->archived(['name' => 'Klienti – původní', 'tag_802_1q' => 10]);
        $all = $this->actingAs($this->userWith(...self::ARCHIVE));

        $all->postJson('/app/v1/vlans', ['name' => 'Klienti', 'tag_802_1q' => 10])->assertCreated();
        $this->archived(['tag_802_1q' => 30]);
        $other = Vlan::factory()->createOne(['tag_802_1q' => 11]);
        $all->putJson("/app/v1/vlans/{$other->id}", ['name' => 'Jiný', 'tag_802_1q' => 30], $this->opened($other))->assertOk();
        $all->putJson("/app/v1/vlans/{$old->id}/restoration")->assertConflict()
            ->assertExactJson(['message' => 'VLAN nejde obnovit: tag 10 mezitím dostal jiný VLAN.']);
        $this->assertSoftDeleted($old);
    }

    /** A VLAN that takes the tag while the restore runs is caught by the index, not by the check before it. */
    public function test_a_restore_that_loses_the_race_for_the_tag_is_a_conflict(): void
    {
        $old = $this->archived(['tag_802_1q' => 30]);
        Vlan::restoring(static function (): void {
            Vlan::factory()->createOne(['tag_802_1q' => 30]);
        });

        $this->actingAs($this->userWith(...self::ARCHIVE))->putJson("/app/v1/vlans/{$old->id}/restoration")->assertConflict()
            ->assertExactJson(['message' => 'VLAN nejde obnovit: tag 30 mezitím dostal jiný VLAN.']);
        $this->assertSoftDeleted($old);
    }

    /** A write meanwhile slips past the rule that checks the tag; the index refuses it and the reader is told so. */
    public function test_a_clash_on_the_unique_index_is_a_conflict_not_an_error(): void
    {
        $clash = new UniqueConstraintViolationException('pgsql', 'insert into vlans', [], new PDOException('duplicate key'));
        $request = Request::create('/app/v1/vlans', 'POST', server: ['HTTP_ACCEPT' => 'application/json']);
        app()->setLocale('cs');

        $this->assertSame(500, app(ExceptionHandler::class)->render(Request::create('/api/v1/vlans', 'POST', server: ['HTTP_ACCEPT' => 'application/json']), $clash)->getStatusCode(), 'Only the new frontend is told so.');
        $answer = app(ExceptionHandler::class)->render($request, $clash);

        $this->assertSame(409, $answer->getStatusCode());
        $this->assertTrue(app(ExceptionHandler::class)->shouldReport($clash), 'The clash is still logged.');
        $this->assertSame(['message' => 'Operaci nejde provést, protože se záznam mezitím změnil nebo na něm něco závisí.'], json_decode((string) $answer->getContent(), true));
    }

    public function test_only_an_archived_vlan_is_deleted_for_good_with_its_place_on_the_ports(): void
    {
        $vlan = Vlan::factory()->createOne();
        $carried = IfacesVlan::factory()->createOne(['vlan_id' => $vlan->id, 'iface_id' => Iface::factory()]);
        $all = $this->actingAs($this->userWith(...self::ARCHIVE));

        $all->deleteJson("/app/v1/vlans/{$vlan->id}/permanently")->assertNotFound();
        $this->assertNotSoftDeleted($vlan);

        $all->deleteJson("/app/v1/vlans/{$vlan->id}")->assertOk();
        $all->deleteJson("/app/v1/vlans/{$vlan->id}/permanently")
            ->assertOk()->assertExactJson(['meta' => ['message' => 'VLAN byl trvale smazán.']]);

        $this->assertModelMissing($vlan);
        $this->assertModelMissing($carried);
    }

    public function test_deleting_for_good_and_restoring_need_their_own_right(): void
    {
        $vlan = $this->archived(['tag_802_1q' => 30]);
        $archive = $this->actingAs($this->userWith(...self::ALL, ...['vlans.vlan.view_archived']));

        $archive->putJson("/app/v1/vlans/{$vlan->id}/restoration")->assertForbidden();
        $archive->deleteJson("/app/v1/vlans/{$vlan->id}/permanently")->assertForbidden();
        $this->assertSoftDeleted($vlan);
    }

    /** @param  array<string, mixed>  $attributes */
    private function archived(array $attributes = []): Vlan
    {
        $vlan = Vlan::factory()->createOne($attributes);
        $vlan->delete();

        return $vlan;
    }

    private function assertTranslated(mixed $label, string $language): void
    {
        $this->assertIsString($label, $language);
        $this->assertStringNotContainsString('vlans.', $label, $language);
    }
}
