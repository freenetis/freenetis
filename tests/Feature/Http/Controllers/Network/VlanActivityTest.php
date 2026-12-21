<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Models\Activity;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\CauserResolver;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class VlanActivityTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);
        $this->withHeader('Accept-Language', 'cs');
    }

    public function test_the_history_is_read_by_whom_may_see_the_vlan_and_the_audit_log(): void
    {
        $vlan = Vlan::factory()->createOne();
        $uri = "/app/v1/vlans/{$vlan->id}/activities";

        $this->getJson($uri)->assertUnauthorized();
        $this->actingAs($this->userWith('vlans.vlan.view'))->getJson($uri)->assertForbidden();
        $this->actingAs($this->userWith('logs.view'))->getJson($uri)->assertForbidden();
        $this->actingAs($this->userWith('vlans.vlan.view', 'logs.view'))->getJson($uri)->assertOk();
        $this->actingAs($this->userWith('vlans.vlan.view', 'logs.view'))->getJson('/app/v1/vlans/999999/activities')->assertNotFound();
    }

    public function test_the_detail_says_whether_the_reader_may_open_the_history(): void
    {
        $vlan = Vlan::factory()->createOne();

        $this->actingAs($this->userWith('vlans.vlan.view'))->getJson("/app/v1/vlans/{$vlan->id}")
            ->assertJsonPath('data.sections', ['devices' => true, 'activities' => false]);
        $shown = $this->actingAs($this->userWith('vlans.vlan.view', 'logs.view'))->getJson("/app/v1/vlans/{$vlan->id}")
            ->assertJsonPath('data.sections', ['devices' => true, 'activities' => true]);
        ContractSchema::assertMatches('app/vlan', (string) $shown->getContent());
    }

    public function test_each_change_says_who_when_and_what_was_before_and_after(): void
    {
        $user = User::factory()->createOne(['name' => 'Jan', 'surname' => 'Novák']);
        $vlan = new Vlan(['name' => 'Páteř', 'tag_802_1q' => 100]);
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->save());
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Páteř A', 'comment' => 'Hlavní']));
        app(ArchiveRecord::class)->handle($vlan, $user, 'Nahrazena VLAN 200');
        Activity::query()->create([
            'description' => 'updated', 'event' => 'updated', 'subject_type' => 'vlans', 'subject_id' => $vlan->id,
            'causer_type' => 'users', 'causer_id' => $user->id, 'attribute_changes' => ['attributes' => ['tag_802_1q' => 99]],
        ])->forceFill(['created_at' => now()->subYear()])->save();

        $answer = $this->actingAs($this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'logs.view'))
            ->getJson("/app/v1/vlans/{$vlan->id}/activities")->assertOk();

        ContractSchema::assertMatches('app/vlanActivities', (string) $answer->getContent());
        $this->assertSame(['archived', 'updated', 'created', 'updated'], array_column((array) $answer->json('data'), 'event'));
        $answer->assertJsonPath('data.0.note', 'Nahrazena VLAN 200')
            ->assertJsonPath('data.0.changed', [])
            ->assertJsonPath('data.0.causer_name', 'Jan Novák')
            ->assertJsonPath('data.1.changes', 'Název, Komentář')
            ->assertJsonPath('data.1.changed', [
                ['field' => 'name', 'label' => 'Název', 'old' => 'Páteř', 'new' => 'Páteř A'],
                ['field' => 'comment', 'label' => 'Komentář', 'old' => null, 'new' => 'Hlavní'],
            ])
            ->assertJsonPath('data.3.changed', [['field' => 'tag_802_1q', 'label' => 'Tag 802.1Q', 'new' => 99]]);
        $this->assertSame(['name', 'tag_802_1q', 'comment'], array_column((array) $answer->json('data.2.changed'), 'field'));
    }

    public function test_an_archived_vlan_keeps_its_history_for_whom_sees_the_archive(): void
    {
        $vlan = Vlan::factory()->createOne();
        app(ArchiveRecord::class)->handle($vlan, User::factory()->createOne(), null);
        $uri = "/app/v1/vlans/{$vlan->id}/activities";

        $this->actingAs($this->userWith('vlans.vlan.view', 'logs.view'))->getJson($uri)->assertNotFound();
        $this->actingAs($this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'logs.view'))->getJson($uri)->assertOk()
            ->assertJsonPath('data.0.event', 'archived');
    }

    public function test_a_page_of_history_costs_the_same_queries_however_many_rows(): void
    {
        $user = User::factory()->createOne();
        $vlan = Vlan::factory()->createOne();
        $reader = $this->userWith('vlans.vlan.view', 'logs.view');
        $count = function () use ($vlan, $reader): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($reader)->getJson("/app/v1/vlans/{$vlan->id}/activities")->assertOk();

            return count(DB::getQueryLog());
        };

        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Jedna']));
        $count();
        $one = $count();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Dva']) && $vlan->update(['name' => 'Tři']));

        $this->assertSame($one, $count());
    }
}
