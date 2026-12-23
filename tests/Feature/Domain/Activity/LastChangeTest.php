<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Activity;

use App\Domain\Activity\Queries\LastChange;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** When a record was last changed, as the header of its page tells. */
class LastChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_is_the_latest_change_of_the_record_and_of_what_belongs_to_it(): void
    {
        $member = Member::factory()->createOne();
        $affiliation = Affiliation::factory()->createOne(['member_id' => $member->id]);
        $user = User::factory()->createOne();
        Activity::query()->delete();
        $this->change($member, 5);
        $this->change($member, 9);
        $this->change($affiliation, 3);
        $this->change($user, 1);

        $changes = app(LastChange::class);

        $this->assertSame(now()->subDays(5)->toDateString(), $changes->of($member)?->toDateString());
        $this->assertSame(now()->subDays(3)->toDateString(), $changes->of($member, $affiliation)?->toDateString());
    }

    public function test_a_change_older_than_thirty_days_is_none(): void
    {
        $member = Member::factory()->createOne();
        Activity::query()->delete();
        $this->change($member, 31);

        $this->assertNull(app(LastChange::class)->of($member));
    }

    private function change(Model $record, int $daysAgo): void
    {
        $activity = new Activity;
        $activity->forceFill([
            'log_name' => 'default', 'description' => 'updated', 'event' => 'updated',
            'subject_type' => $record->getMorphClass(), 'subject_id' => $record->getKey(),
            'created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays($daysAgo),
        ])->save();
    }
}
