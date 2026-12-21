<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Legacy `Logs_Controller`: the action logs, everyone's or a record's, are read with `logs.view` alone. Legacy never
 * asked `logs.view.own` there.
 */
class ActivityPolicy
{
    public function viewAny(User $user): Response
    {
        return $user->can('logs.view') ? Response::allow() : Response::deny();
    }
}
