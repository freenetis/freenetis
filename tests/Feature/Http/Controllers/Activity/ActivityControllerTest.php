<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Activity;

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

class ActivityControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);

        $this->withHeader('Accept-Language', 'cs');
    }

    public function test_the_audit_log_is_read_with_the_right_to_the_logs_only(): void
    {
        $this->getJson('/app/v1/activities')->assertUnauthorized();
        $this->actingAs($this->userWith('vlans.vlan.view'))->getJson('/app/v1/activities')->assertForbidden();
        $this->actingAs($this->userWith('logs.view.own'))->getJson('/app/v1/activities')->assertForbidden();
        $this->actingAs($this->userWith('logs.view'))->getJson('/app/v1/activities')->assertOk();
    }

    public function test_it_lists_the_last_thirty_days_newest_first_with_the_fields_by_their_label(): void
    {
        $user = User::factory()->createOne(['name' => 'Jan', 'surname' => 'Novák']);
        $vlan = Vlan::factory()->createOne(['name' => 'Páteř', 'tag_802_1q' => 100]);
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Páteř A', 'tag_802_1q' => 101]));
        app(ArchiveRecord::class)->handle($vlan, $user, 'Nahrazena');
        $old = Activity::query()->create(['description' => 'updated', 'event' => 'updated', 'subject_type' => 'members', 'subject_id' => 1, 'causer_type' => 'users', 'causer_id' => $user->id]);
        $old->forceFill(['created_at' => now()->subDays(31)])->save();

        $answer = $this->actingAs($this->userWith('logs.view'))->getJson('/app/v1/activities?filter[causer_name][is][0]=Nov%C3%A1k')->assertOk();

        ContractSchema::assertMatches('app/activities', (string) $answer->getContent());
        $this->assertSame(['archived', 'updated'], array_column((array) $answer->json('data'), 'event'));
        $answer->assertJsonPath('data.1.causer_name', 'Jan Novák')
            ->assertJsonPath('data.1.subject_type', 'vlans')
            ->assertJsonPath('data.1.subject_id', $vlan->id)
            ->assertJsonPath('data.1.fields', 'Název, Tag 802.1Q')
            ->assertJsonPath('data.0.fields', null);
        $answer->assertJsonPath('data.1.changed', [])->assertJsonPath('data.0.note', null);

        $all = $this->actingAs($this->userWith('logs.view'))->getJson('/app/v1/activities?filter[causer_name][is][0]=Nov%C3%A1k&filter[created_at][gte][0]=2000-01-01')->assertOk();
        $this->assertCount(3, (array) $all->json('data'));
    }

    public function test_it_filters_by_record_and_event(): void
    {
        $user = User::factory()->createOne();
        [$one, $two] = Vlan::factory()->count(2)->sequence(['tag_802_1q' => 1], ['tag_802_1q' => 2])->create()->all();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $one->update(['name' => 'Jedna']) && $two->update(['name' => 'Dva']));
        app(ArchiveRecord::class)->handle($two, $user, null);
        $reader = $this->userWith('logs.view');

        $byRecord = $this->actingAs($reader)->getJson("/app/v1/activities?filter[subject_type][is][0]=vlans&filter[subject_id][eq][0]={$two->id}")->assertOk();
        $this->assertSame(['archived', 'updated'], array_column((array) $byRecord->json('data'), 'event'));

        $archived = $this->actingAs($reader)->getJson('/app/v1/activities?filter[event][is][0]=archived')->assertOk();
        $this->assertSame([$two->id], array_column((array) $archived->json('data'), 'subject_id'));

        $filters = collect((array) $archived->json('meta.filters'))->keyBy('name');
        $this->assertSame('VLAN', data_get($filters['subject_type'], 'options.'.collect((array) data_get($filters['subject_type'], 'options'))->search(static fn (mixed $option): bool => data_get($option, 'value') === 'vlans').'.label'));
    }

    public function test_who_did_it_is_named_with_their_degrees(): void
    {
        $user = User::factory()->createOne(['pre_title' => 'Ing.', 'name' => 'Jan', 'middle_name' => null, 'surname' => 'Novák', 'post_title' => 'Ph.D.']);
        $vlan = Vlan::factory()->createOne();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Jinak']));

        $this->actingAs($this->userWith('logs.view'))->getJson('/app/v1/activities')->assertOk()
            ->assertJsonPath('data.0.causer_name', 'Ing. Jan Novák, Ph.D.')
            ->assertJsonPath('data.0.causer_name', $user->fullName());
    }

    public function test_values_show_where_the_reader_may_read_the_records_history(): void
    {
        $user = User::factory()->createOne();
        [$live, $archived, $gone] = Vlan::factory()->count(3)->sequence(['tag_802_1q' => 1], ['tag_802_1q' => 2], ['tag_802_1q' => 3])->create()->all();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $live->update(['name' => 'Živá']) && $archived->update(['name' => 'Stará']) && $gone->update(['name' => 'Pryč']));
        app(ArchiveRecord::class)->handle($archived, $user, 'Nahrazena');
        app(CauserResolver::class)->withCauser($user, static fn (): ?bool => $gone->forceDelete());
        $named = fn (User $reader): array => collect((array) $this->actingAs($reader)->getJson('/app/v1/activities?sort=id&filter[subject_type][is][0]=vlans')->assertOk()->json('data'))
            ->mapWithKeys(static fn (mixed $row): array => [json_encode(data_get($row, 'subject_id')).':'.(is_string($event = data_get($row, 'event')) ? $event : '') => [data_get($row, 'changed.0.new'), data_get($row, 'note')]])
            ->all();

        $this->assertSame([
            "{$live->id}:updated" => ['Živá', null],
            "{$archived->id}:updated" => [null, null],
            "{$gone->id}:updated" => [null, null],
            "{$archived->id}:archived" => [null, null],
            "{$gone->id}:deleted" => [null, null],
        ], $named($this->userWith('vlans.vlan.view', 'logs.view')), 'An archived record needs the right to the archive, a deleted one has nobody to ask.');
        $this->assertSame([
            "{$live->id}:updated" => ['Živá', null],
            "{$archived->id}:updated" => ['Stará', null],
            "{$gone->id}:updated" => [null, null],
            "{$archived->id}:archived" => [null, 'Nahrazena'],
            "{$gone->id}:deleted" => [null, null],
        ], $named($this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived', 'logs.view')));
        $this->assertSame([null, null], $named($this->userWith('logs.view'))["{$live->id}:updated"], 'The log alone does not open a record.');
    }

    public function test_a_page_asks_for_its_records_once_for_each_kind(): void
    {
        $user = User::factory()->createOne();
        $reader = $this->userWith('vlans.vlan.view', 'logs.view');
        $count = function () use ($reader): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($reader)->getJson('/app/v1/activities')->assertOk();

            return count(DB::getQueryLog());
        };
        $vlans = Vlan::factory()->count(4)->sequence(['tag_802_1q' => 1], ['tag_802_1q' => 2], ['tag_802_1q' => 3], ['tag_802_1q' => 4])->create();
        $first = $vlans->firstOrFail();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $first->update(['name' => 'Jedna']));
        $count();
        $one = $count();

        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlans->every(static fn (Vlan $vlan): bool => $vlan->update(['name' => 'Jiná '.$vlan->id])));

        $this->assertSame($one, $count());
    }
}
