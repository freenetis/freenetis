<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vývojová databáze musí jít naplnit a musí se do ní dát přihlásit (P3) —
 * jinak se nová verze nedá vyzkoušet jinak než produkčním dumpem.
 */
class DevelopmentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_development_account_can_sign_in_and_lands_on_vlans(): void
    {
        $this->seed([DatabaseSeeder::class, DevelopmentSeeder::class]);

        $this->postJson('/app/v1/login', [
            'username' => DevelopmentSeeder::LOGIN,
            'password' => DevelopmentSeeder::PASSWORD,
        ])->assertOk()->assertJsonPath('redirect', 'vlans/show_all');

        $this->getJson('/app/v1/vlans/show_all')->assertOk();
    }

    public function test_seeding_twice_changes_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevelopmentSeeder::class);
        $this->seed(DevelopmentSeeder::class);

        $this->assertSame(1, User::query()->where('login', DevelopmentSeeder::LOGIN)->count());
    }
}
