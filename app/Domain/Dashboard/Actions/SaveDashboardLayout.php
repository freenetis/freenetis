<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Actions;

use App\Domain\Dashboard\DashboardLayout;
use App\Models\User;
use App\Models\UserDashboard;

final readonly class SaveDashboardLayout
{
    public function handle(User $user, DashboardLayout $layout): void
    {
        UserDashboard::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['layout' => $layout->toArray()],
        );
    }
}
