<?php

declare(strict_types=1);

namespace Tests\Feature\Activity;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Domain\Tables\Actions\SaveTableView;
use App\Models\Activity;
use App\Models\TableView;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Spatie\Activitylog\Support\CauserResolver;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class AuditedTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);
    }

    public function test_every_change_of_a_vlan_is_one_record_with_its_old_and_new_values(): void
    {
        $user = User::factory()->createOne();

        $vlan = $this->as($user, static fn (): Vlan => Vlan::query()->create(['name' => 'Páteř', 'tag_802_1q' => 100]));
        $this->as($user, static fn (): bool => $vlan->update(['name' => 'Páteř A', 'comment' => null]));
        app(ArchiveRecord::class)->handle($vlan, $user, 'Nahrazena');
        $this->as($user, static fn (): bool => $vlan->restore());
        $this->as($user, static fn (): ?bool => $vlan->forceDelete());

        $records = Activity::query()->where('subject_type', 'vlans')->where('subject_id', $vlan->id)->orderBy('id')->get();
        [$created, $updated, $archived, $restored, $deleted] = $records->all();

        $this->assertSame(['created', 'updated', 'archived', 'restored', 'deleted'], $records->pluck('event')->all());
        $this->assertSame([$user->id], $records->pluck('causer_id')->unique()->values()->all());
        $this->assertSame(['users'], $records->pluck('causer_type')->unique()->values()->all());
        $added = $this->side($created, 'attributes');
        $this->assertSame(['Páteř', 100, null], [$added['name'], $added['tag_802_1q'], $added['comment']]);
        $this->assertSame(['old' => ['name' => 'Páteř'], 'attributes' => ['name' => 'Páteř A']], $updated->attribute_changes?->all());
        $this->assertSame('Nahrazena', $archived->getProperty('note'));
        $moment = $this->side($archived, 'attributes')['deleted_at'] ?? null;
        $this->assertIsString($moment);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/', $moment);
        $this->assertSame(data_get($this->side($archived, 'attributes'), 'deleted_at'), data_get($this->side($restored, 'old'), 'deleted_at'), 'One moment, one way of writing it.');
        $this->assertSame('Páteř A', $this->side($deleted, 'old')['name'] ?? null, 'Deleting for good keeps the row as it was.');
        $this->assertCount(1, $records->map(static fn (Activity $record): mixed => $record->getProperty('request'))->unique());
    }

    public function test_a_save_that_changes_nothing_writes_nothing(): void
    {
        $user = User::factory()->createOne();
        $vlan = Vlan::factory()->createOne(['name' => 'Páteř']);

        $this->as($user, static fn (): bool => $vlan->update(['name' => 'Páteř']));

        $this->assertSame(0, Activity::query()->count());
    }

    /** As legacy, a change nobody made by hand (the scheduler, a seeder, the import) is not written. */
    public function test_a_change_without_a_user_writes_nothing(): void
    {
        $vlan = Vlan::factory()->createOne();
        $vlan->update(['name' => 'Jinak']);

        $this->assertSame(0, Activity::query()->count());
    }

    public function test_a_hidden_attribute_is_said_to_have_changed_never_with_its_value(): void
    {
        $user = User::factory()->createOne();
        $vlan = new class extends Vlan
        {
            protected $hidden = ['comment'];

            public function getMorphClass(): string
            {
                return 'vlans';
            }
        };

        $this->as($user, static fn (): bool => $vlan->fill(['name' => 'Páteř', 'comment' => 'tajné'])->save());
        $this->as($user, static fn (): bool => $vlan->update(['comment' => 'jiné tajné']));

        $records = Activity::query()->orderBy('id')->get();
        [$created, $updated] = $records->all();
        $this->assertSame(['created', 'updated'], $records->pluck('event')->all());
        $this->assertNull($this->side($created, 'attributes')['comment']);
        $this->assertSame(['old' => ['comment' => null], 'attributes' => ['comment' => null]], $updated->attribute_changes?->all());
        $this->assertSame([['comment'], ['comment']], $records->map(static fn (Activity $record): mixed => $record->getProperty('concealed'))->all());
        $this->assertStringNotContainsString('tajné', (string) json_encode(Activity::query()->get()->toArray()));
    }

    public function test_a_change_whose_record_fails_is_taken_back(): void
    {
        $user = $this->userWith('vlans.vlan.view', 'vlans.vlan.edit');
        $vlan = Vlan::factory()->createOne(['name' => 'Páteř']);
        Activity::creating(static fn (): never => throw new RuntimeException('The audit log is down.'));

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($user)->putJson("/app/v1/vlans/{$vlan->id}", ['name' => 'Jinak', 'tag_802_1q' => 5, 'comment' => null], ['If-Match' => '*']);
            $this->fail('The change went through without its record.');
        } catch (RuntimeException) {
            $this->assertSame('Páteř', $vlan->refresh()->name);
        }
    }

    public function test_a_view_that_stops_being_the_default_of_its_listing_says_so_in_the_log(): void
    {
        $user = User::factory()->createOne();
        $old = TableView::factory()->for($user)->public()->createOne(['is_public_default' => true]);
        $new = TableView::factory()->for($user)->public()->createOne();

        $this->as($user, static fn (): TableView => app(SaveTableView::class)->handle($new, ['is_public_default' => true]));

        $records = Activity::query()->where('event', 'updated')->get();
        $this->assertEqualsCanonicalizing([$old->id, $new->id], $records->pluck('subject_id')->all());
        $this->assertSame(['old' => ['is_public_default' => true], 'attributes' => ['is_public_default' => false]], $records->firstWhere('subject_id', $old->id)?->attribute_changes?->all());
    }

    /** @return array<mixed> */
    private function side(Activity $record, string $side): array
    {
        $values = $record->attribute_changes?->get($side);

        return is_array($values) ? $values : [];
    }

    /**
     * @template T
     *
     * @param  callable(): T  $change
     * @return T
     */
    private function as(User $user, callable $change): mixed
    {
        return app(CauserResolver::class)->withCauser($user, $change(...));
    }
}
