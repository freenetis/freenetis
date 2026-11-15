<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\GridView;
use App\Models\LoginLog;
use App\Models\User;
use App\Models\UserDashboard;
use App\Models\UserFavouritePage;
use Illuminate\Database\Seeder;

/**
 * Co si uživatel nastavil sám: úvodní stránka, oblíbené odkazy, uložené
 * pohledy na výpisy a stopa po přihlášení.
 */
class UserSurfaceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::query()->orderBy('id')->limit(4)->get() as $index => $user) {
            UserDashboard::factory()->createOne(['user_id' => $user->id]);

            UserFavouritePage::query()->firstOrCreate(
                ['user_id' => $user->id, 'page' => 'members/show_all'],
                ['title' => 'Členové', 'default_page' => $index === 0],
            );

            LoginLog::factory()->createOne(['user_id' => $user->id]);

            if ($index > 0) {
                continue;
            }

            GridView::factory()->createOne([
                'user_id' => $user->id,
                'grid_id' => 'members-show-all-grid',
                'name' => 'Moji členové',
            ]);
        }
    }
}
