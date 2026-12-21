<?php

declare(strict_types=1);

namespace Tests\Feature\Domain;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Models\Activity;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ArchiveRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_writes_who_and_why_beside_the_moment(): void
    {
        $vlan = Vlan::factory()->createOne();
        $by = User::factory()->createOne();

        app(ArchiveRecord::class)->handle($vlan, $by, 'Nahrazen');

        $this->assertSoftDeleted($vlan);
        $archival = $vlan->archival()->sole();
        $this->assertSame([$by->id, 'Nahrazen'], [$archival->causer_id, $archival->getProperty('note')]);
        $this->assertSame(1, Activity::query()->forSubject($vlan)->count(), 'One archiving is one record.');
    }

    /** Two archivings at once: the second finds the record gone and does not rewrite who and why. */
    public function test_a_record_archived_meanwhile_is_not_archived_again(): void
    {
        $vlan = Vlan::factory()->createOne();
        $first = User::factory()->createOne();
        $stale = Vlan::query()->findOrFail($vlan->id);
        app(ArchiveRecord::class)->handle($vlan, $first, 'První');

        try {
            app(ArchiveRecord::class)->handle($stale, User::factory()->createOne(), 'Druhý');
            $this->fail('The second archiving went through.');
        } catch (ModelNotFoundException) {
            $this->assertSame([[$first->id, 'První']], Activity::query()->forSubject($vlan)->get()->map(
                static fn (Activity $activity): array => [$activity->causer_id, $activity->getProperty('note')],
            )->all());
        }
    }

    public function test_a_refused_archiving_leaves_the_record_as_it_was(): void
    {
        $vlan = Vlan::factory()->createOne();
        Vlan::deleting(static fn (): bool => false);

        try {
            app(ArchiveRecord::class)->handle($vlan, User::factory()->createOne(), 'Nahrazen');
            $this->fail('A refused archiving went through.');
        } catch (LogicException) {
            $this->assertNotSoftDeleted($vlan);
            $this->assertSame(0, Activity::query()->forSubject($vlan)->count());
        }
    }
}
