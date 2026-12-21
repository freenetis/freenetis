<?php

declare(strict_types=1);

namespace Tests\Feature\Activity;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Models\Activity;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Settings\Settings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Spatie\Activitylog\Support\CauserResolver;
use Tests\TestCase;

class PruneActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_what_is_older_than_the_setting_says(): void
    {
        app(Settings::class)->set('activity_log_keep_days', 30);
        $user = User::factory()->createOne();
        $vlan = Vlan::factory()->createOne();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Staré']));
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Nové']));
        Activity::query()->orderBy('id')->limit(1)->update(['created_at' => now()->subDays(31)]);

        $this->prune();

        $this->assertSame(['Nové'], Activity::query()->get()->map(static fn (Activity $record): mixed => data_get($record->attribute_changes?->get('attributes'), 'name'))->all());
    }

    public function test_zero_keeps_everything(): void
    {
        app(Settings::class)->set('activity_log_keep_days', 0);
        $user = User::factory()->createOne();
        $vlan = Vlan::factory()->createOne();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Jinak']));
        Activity::query()->update(['created_at' => now()->subYears(10)]);

        $this->prune();
        $clean = $this->artisan('activitylog:clean', ['--days' => 1, '--force' => true]);
        $this->assertInstanceOf(PendingCommand::class, $clean);
        $clean->run();

        $this->assertSame(1, Activity::query()->count(), 'The package\'s own command keeps to the setting too.');
    }

    /** Who archived a record still in the archive is read from its last archiving, however old. */
    public function test_the_last_archiving_of_a_record_still_archived_stays(): void
    {
        app(Settings::class)->set('activity_log_keep_days', 30);
        $user = User::factory()->createOne();
        [$archived, $restored, $twice] = Vlan::factory()->count(3)->sequence(['tag_802_1q' => 1], ['tag_802_1q' => 2], ['tag_802_1q' => 3])->create()->all();
        $archive = app(ArchiveRecord::class);

        $archive->handle($archived, $user, 'Pryč');
        $archive->handle($restored, $user, 'Na chvíli');
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $restored->restore());
        $archive->handle($twice, $user, 'Poprvé');
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $twice->restore());
        $archive->handle($twice, $user, 'Podruhé');
        Activity::query()->update(['created_at' => now()->subDays(400)]);

        $this->prune();

        $this->assertSame([['Pryč', $archived->id], ['Podruhé', $twice->id]], Activity::query()->orderBy('id')->get()->map(
            static fn (Activity $record): array => [$record->getProperty('note'), $record->subject_id],
        )->all());
        $this->actingAs($user);
        $this->assertSame('Podruhé', $twice->refresh()->archival?->getProperty('note'));
    }

    public function test_the_scheduler_prunes_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(static fn ($event): bool => str_contains((string) $event->command, 'freenetis:activity:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()?->expression);
    }

    private function prune(): void
    {
        $pending = $this->artisan('freenetis:activity:prune');
        $this->assertInstanceOf(PendingCommand::class, $pending);
        $pending->assertSuccessful()->run();
    }
}
