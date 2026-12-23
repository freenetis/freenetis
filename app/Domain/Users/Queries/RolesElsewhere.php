<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/** Whether somebody works in another tenant, or in the installation, as well. */
final class RolesElsewhere
{
    /** @param  array<int|string>  $users */
    public function has(array $users, int $tenant): bool
    {
        $team = Config::string('permission.column_names.team_foreign_key');

        return DB::table(Config::string('permission.table_names.model_has_roles'))
            ->where('model_type', (new User)->getMorphClass())
            ->whereIn(Config::string('permission.column_names.model_morph_key'), $users)
            ->where($team, '<>', $tenant)
            ->exists();
    }
}
