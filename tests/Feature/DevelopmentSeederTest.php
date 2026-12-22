<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Ticket;
use App\Models\Transfer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSeeder;
use Database\Seeders\OperatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * The development database must be seedable and allow a login; otherwise
 * the new version can only be tried on a production dump.
 */
class DevelopmentSeederTest extends TestCase
{
    use RefreshDatabase, RunsAsMaintenance;

    public function test_the_development_account_can_sign_in_and_lands_on_vlans(): void
    {
        $this->seed([DatabaseSeeder::class, DevelopmentSeeder::class]);

        $this->postJson('/app/v1/login', [
            'username' => DevelopmentSeeder::LOGIN,
            'password' => DevelopmentSeeder::PASSWORD,
        ])->assertOk()->assertJsonPath('redirect', 'vlans/show_all');

        $this->getJson('/app/v1/vlans')->assertOk();
    }

    /** Id 1 is the association, and the account that holds every right must not be the association's. */
    public function test_the_development_account_never_takes_the_place_of_the_association(): void
    {
        DB::statement('truncate table members restart identity cascade');

        $this->seed([DatabaseSeeder::class, DevelopmentSeeder::class]);

        $account = User::query()->where('login', DevelopmentSeeder::LOGIN)->firstOrFail();
        $this->assertNotSame(OperatorSeeder::ASSOCIATION, $account->member_id);
        $this->assertFalse(Member::query()->whereKey(OperatorSeeder::ASSOCIATION)->exists());
    }

    /** `php artisan db:seed` on a development machine gives the whole database, in production only the catalogues. */
    public function test_the_plain_seeding_fills_the_whole_database_on_a_development_machine_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, Member::query()->count());
        $this->assertGreaterThan(0, Permission::query()->count());

        $this->app->detectEnvironment(static fn (): string => 'local');
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(20, Member::query()->count());
        $this->assertTrue(Member::query()->whereKey(OperatorSeeder::ASSOCIATION)->where('name', 'like', 'Sdružení%')->exists());
        $this->assertNotSame(
            OperatorSeeder::ASSOCIATION,
            User::query()->where('login', DevelopmentSeeder::LOGIN)->value('member_id'),
        );
        $this->assertGreaterThan(0, Ticket::query()->count());
        $this->assertGreaterThan(0, Transfer::query()->count());
    }

    public function test_seeding_twice_changes_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DevelopmentSeeder::class);
        $this->seed(DevelopmentSeeder::class);

        $this->assertSame(1, User::query()->where('login', DevelopmentSeeder::LOGIN)->count());
    }
}
