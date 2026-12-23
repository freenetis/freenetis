<?php

declare(strict_types=1);

namespace App\Domain\Activity\Queries;

use App\Models\Activity;
use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\JoinClause;

/** The audit log with the name of who did it and of their member, so a page is one query. */
final readonly class ActivityOverview
{
    public function __construct(private KeysOfUser $keys) {}

    /** @return Builder<Activity> */
    public function query(): Builder
    {
        return Activity::query()
            ->select('activity_log.*')
            ->selectRaw(<<<'SQL'
                NULLIF(CONCAT_WS(', ',
                    NULLIF(CONCAT_WS(' ', NULLIF(causers.pre_title, ''), NULLIF(causers.name, ''), NULLIF(causers.middle_name, ''), NULLIF(causers.surname, '')), ''),
                    NULLIF(causers.post_title, '')
                ), '') AS causer_name
                SQL)
            ->selectRaw('causer_members.name AS causer_member')
            ->leftJoin('users AS causers', static function (JoinClause $join): void {
                $join->on('causers.id', '=', 'activity_log.causer_id')->where('activity_log.causer_type', 'users');
            })
            ->leftJoin('members AS causer_members', 'causer_members.id', '=', 'causers.member_id');
    }

    /** @return Builder<Activity> of the user and of their SSH keys, deleted ones too */
    public function ofUser(User $user): Builder
    {
        // The ids are read apart: with a subquery in the condition the database walks the whole log.
        $keys = $this->keys->ids($user);

        return $this->query()->where(static fn (Builder $any): Builder => $any
            ->where(static fn (Builder $of): Builder => $of
                ->where('activity_log.subject_type', $user->getMorphClass())->where('activity_log.subject_id', $user->id))
            ->orWhere(static fn (Builder $of): Builder => $of
                ->where('activity_log.subject_type', (new UsersKey)->getMorphClass())->whereIn('activity_log.subject_id', $keys)));
    }

    /** @return Builder<Activity> of the record, and of those whose history belongs to its */
    public function of(Model $subject, Model ...$others): Builder
    {
        return $this->query()->where(static function (Builder $any) use ($subject, $others): void {
            foreach ([$subject, ...$others] as $one) {
                $any->orWhere(static fn (Builder $of): Builder => $of
                    ->where('activity_log.subject_type', $one->getMorphClass())
                    ->where('activity_log.subject_id', $one->getKey()));
            }
        });
    }
}
