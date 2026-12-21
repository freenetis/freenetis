<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vlan;
use Illuminate\Database\Seeder;
use Spatie\Activitylog\Support\CauserResolver;

/** The audit log: a VLAN added, edited and archived by the first user, as the application writes it. */
final class ActivitySeeder extends Seeder
{
    public function run(CauserResolver $causers): void
    {
        if (Vlan::withTrashed()->where('name', 'Stará páteř')->exists()) {
            return;
        }

        $user = User::query()->orderBy('id')->firstOrFail();

        $causers->withCauser($user, static function (): void {
            $vlan = Vlan::query()->create(['name' => 'Stará páteř', 'tag_802_1q' => 3999, 'comment' => 'Před přečíslováním']);
            $vlan->update(['comment' => 'Nahrazená VLAN 100']);
            $vlan->archive('Páteř běží ve VLAN 100.');
        });
    }
}
