<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LoginLog;
use App\Models\TableColumnChoice;
use App\Models\TableView;
use App\Models\TableViewDefault;
use App\Models\User;
use App\Models\UserDashboard;
use App\Models\UserFavouritePage;
use Database\Factories\TableViewFactory;
use Illuminate\Database\Seeder;

/**
 * What a user sets up for themselves: dashboard, favourite links, saved
 * views of listings, the columns of a listing and a login trail.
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

            TableColumnChoice::factory()->createOne(['user_id' => $user->id]);

            $own = TableView::factory()->createOne(['user_id' => $user->id, 'name' => 'Registrovaní']);
            TableView::factory()->public()->createOne([
                'user_id' => $user->id,
                'name' => 'Bez registrace',
                'definition' => TableViewFactory::registered('0'),
            ]);
            TableViewDefault::factory()->createOne(['user_id' => $user->id, 'table_view_id' => $own->id]);
        }
    }
}
