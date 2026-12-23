<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/** Signs a user out wherever they are signed in, besides the session kept. */
final class EndSessions
{
    public function handle(User $user, ?string $keep = null): void
    {
        if (Config::string('session.driver') !== 'database') {
            return;
        }

        DB::table(Config::string('session.table'))
            ->where('user_id', $user->id)
            ->when($keep !== null, static fn ($sessions) => $sessions->where('id', '<>', $keep))
            ->delete();
    }
}
