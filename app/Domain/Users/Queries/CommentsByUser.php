<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** What somebody wrote, each with what it was written to: the account of a member, reported work, a request. */
final class CommentsByUser
{
    /** @return Builder<Comment> */
    public function of(User $user): Builder
    {
        return Comment::query()
            ->join('comments_threads', 'comments_threads.id', '=', 'comments.comments_thread_id')
            ->leftJoin('accounts', 'accounts.comments_thread_id', '=', 'comments_threads.id')
            ->leftJoin('members', 'members.id', '=', 'accounts.member_id')
            ->leftJoin('jobs', 'jobs.comments_thread_id', '=', 'comments_threads.id')
            ->leftJoin('users as workers', 'workers.id', '=', 'jobs.user_id')
            ->where('comments.user_id', $user->id)
            ->select('comments.*', 'comments_threads.type as target_type', 'accounts.member_id as target_member_id', 'jobs.user_id as target_user_id')
            ->selectRaw("coalesce(members.name, nullif(concat_ws(' ', nullif(workers.name, ''), nullif(workers.surname, '')), '')) AS target_name");
    }
}
