<?php

declare(strict_types=1);

namespace Tests\Feature\Activity;

use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Member;
use App\Models\TableView;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\CauserResolver;
use Tests\TestCase;

class ForgetPersonTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_deleted_for_good_leaves_the_log_anonymous(): void
    {
        $user = User::factory()->createOne();
        $vlan = Vlan::factory()->createOne();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Jinak']));
        activity()->causedBy(User::factory()->createOne())->performedOn($user)->event('updated')
            ->withChanges(['attributes' => ['name' => 'Jan']])->log('updated');

        $view = TableView::factory()->for($user)->createOne(['name' => 'Moji dlužníci']);
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $view->update(['name' => 'Novákovi dlužníci']));
        $user->delete();
        $this->assertSame(2, Activity::query()->where('causer_id', $user->id)->count(), 'Archiving the user forgets nothing.');

        $user->forceDelete();

        $this->assertSame(0, Activity::query()->where('causer_id', $user->id)->count());
        $this->assertSame(3, Activity::query()->count(), 'What happened and when stay.');
        $this->assertNull(Activity::query()->where('subject_type', 'table_views')->sole()->attribute_changes, 'Their saved views go by the cascade, their values with them.');
        $this->assertNull(Activity::query()->where('subject_type', 'users')->sole()->attribute_changes);
    }

    public function test_a_member_deleted_for_good_takes_its_users_along_into_oblivion(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->for($member)->createOne();
        $vlan = Vlan::factory()->createOne();
        app(CauserResolver::class)->withCauser($user, static fn (): bool => $vlan->update(['name' => 'Jinak']));
        activity()->causedBy($user)->performedOn($member)->event('archived')
            ->withChanges(['attributes' => ['name' => 'Spolek']])->withProperties(['note' => 'Odstěhoval se Jan Novák'])->log('archived');
        $affiliation = Affiliation::factory()->for($member)->createOne();
        $log = static fn () => Activity::query()->where('subject_type', 'affiliations')->where('subject_id', $affiliation->id);
        activity()->causedBy($user)->performedOn($affiliation)->event('updated')->withChanges(['attributes' => ['locked' => true]])->log('updated');

        DB::transaction(static fn (): ?bool => $member->forceDelete());

        $this->assertSame(0, Activity::query()->where('causer_type', 'users')->count());
        $record = Activity::query()->where('subject_type', 'members')->sole();
        $this->assertNull($record->attribute_changes);
        $this->assertNull($record->getProperty('note'));
        $this->assertNull($log()->sole()->attribute_changes);
    }
}
