<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

use App\Models\User;
use App\Models\UserDashboard;

/** Uloží, jak si uživatel úvodní stránku uspořádal. */
final readonly class SaveDashboardLayout
{
    public function __invoke(User $user, DashboardLayout $layout): void
    {
        UserDashboard::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['layout' => $layout->toArray()],
        );
    }
}
