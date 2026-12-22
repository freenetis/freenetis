<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Domain\Fees\Actions\RecalculateFees;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Database\Seeders\DevelopmentSeeder;
use Database\Seeders\FirmSeeder;
use Database\Seeders\InstallationSeeder;
use Database\Seeders\TenantSeeder;
use Database\Seeders\TestDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * After `freenetis:init` the application can be clicked through.
 *
 * An empty table means a page with nothing to show, and such a page is
 * hard to port; a table that is created and given no data fails here.
 */
class SeededDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tables that need no data because they are not the application's agenda.
     *
     * The framework fills queues, cache and sessions itself; PostGIS brings
     * `spatial_ref_sys`; `migrations` is history. `model_has_permissions`
     * stays empty on purpose: permissions are granted to roles, not to users.
     *
     * @var list<string>
     */
    private const array WITHOUT_DATA = [
        'cache',
        'cache_locks',
        'failed_jobs',
        'job_batches',
        'migrations',
        'model_has_permissions',
        'password_reset_tokens',
        'queue_jobs',
        'sessions',
        'spatial_ref_sys',
    ];

    public function test_every_table_of_the_application_gets_data(): void
    {
        $this->seedAsArtisan();

        $empty = [];

        foreach ($this->tables() as $table) {
            if (DB::table($table)->count() === 0) {
                $empty[] = $table;
            }
        }

        $this->assertSame([], $empty, implode("\n", array_merge(
            ['Tabulky, které po naplnění databáze zůstaly prázdné:'],
            $empty,
        )));
    }

    /** A difference would be asked about at every change of a membership on the development machine. */
    public function test_the_deductions_are_those_the_memberships_come_to(): void
    {
        $this->seedAsArtisan();

        app(Tenancy::class)->everywhere(function (): void {
            $affiliations = Affiliation::query()->get();
            $this->assertGreaterThan(20, $affiliations->count());

            foreach ($affiliations as $affiliation) {
                $this->assertNull(app(RecalculateFees::class)->plan($affiliation, TransferKind::EntranceFee, TransferKind::MemberFee), "Vztah {$affiliation->id}");
            }
        });
    }

    /** Two tenants: the development account works in both, a guest in the one that is not her home, the administrator in none. */
    public function test_the_development_machine_has_two_tenants_a_guest_and_an_administrator(): void
    {
        $this->seedAsArtisan();

        $roles = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('users', 'users.id', '=', 'model_has_roles.model_id')
            ->leftJoin('tenants', 'tenants.id', '=', 'model_has_roles.tenant_id')
            ->whereIn('users.login', [DevelopmentSeeder::LOGIN, FirmSeeder::GUEST, InstallationSeeder::LOGIN])
            ->orderBy('users.login')->orderBy('model_has_roles.tenant_id')
            ->get(['users.login', 'tenants.slug'])
            ->map(static fn (object $row): string => sprintf('%s@%s', is_string($row->login ?? null) ? $row->login : '', is_string($row->slug ?? null) ? $row->slug : 'instalace'))
            ->all();

        $this->assertSame([
            'host@'.TenantSeeder::SLUG,
            'spravce@instalace',
            'vyvoj@'.TenantSeeder::SLUG,
            'vyvoj@'.TenantSeeder::FIRM,
        ], $roles);
        $this->assertNull(User::query()->where('login', InstallationSeeder::LOGIN)->value('member_id'));
        $guest = User::query()->where('login', FirmSeeder::GUEST)->firstOrFail();
        $this->assertSame(
            TenantSeeder::FIRM,
            app(Tenancy::class)->everywhere(static fn (): mixed => Member::query()->find($guest->member_id)?->tenant?->slug),
        );
    }

    /** `db:seed` enters no tenant: each seeder of tenant data runs in the tenant TestDataSeeder enters. */
    private function seedAsArtisan(): void
    {
        app(Tenancy::class)->resume(null);
        $this->seed(TestDataSeeder::class);
        app(Tenancy::class)->enter($this->tenant);
    }

    /** @return list<string> */
    private function tables(): array
    {
        $tables = [];

        foreach (DB::select("select tablename from pg_tables where schemaname = 'public' order by tablename") as $row) {
            $name = is_object($row) ? ($row->tablename ?? null) : null;

            if (is_string($name) && ! in_array($name, self::WITHOUT_DATA, true)) {
                $tables[] = $name;
            }
        }

        return $tables;
    }
}
