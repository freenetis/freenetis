<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Domain\Tenants\Queries\RowRulesHold;
use App\Models\Cloud;
use App\Models\Subnet;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Cache\ArrayStore;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->other = Tenant::factory()->createOne(['slug' => 'firma']);
    }

    public function test_a_record_is_written_into_the_tenant_entered(): void
    {
        $vlan = Vlan::factory()->createOne();

        $this->assertSame($this->tenant->id, $vlan->tenant_id);
        $this->assertDatabaseHas('vlans', ['id' => $vlan->id, 'tenant_id' => $this->tenant->id]);
    }

    public function test_roles_are_given_in_the_tenant_when_the_cache_opens_the_connection(): void
    {
        $connected = false;
        Cache::extend('connecting', static function () use (&$connected): Repository {
            if (! $connected) {
                $connected = true;
                event(new ConnectionEstablished(DB::connection()));
            }

            return Cache::repository(new ArrayStore);
        });
        Config::set('cache.stores.connecting', ['driver' => 'connecting']);
        Config::set('permission.cache.store', 'connecting');
        $this->app->forgetInstance(PermissionRegistrar::class);
        $this->app->forgetScopedInstances();
        app(PermissionRegistrar::class);

        app(Tenancy::class)->within($this->other, function (): void {
            $this->assertSame($this->other->id, getPermissionsTeamId());
        });
    }

    public function test_a_tenant_reads_only_its_own_records(): void
    {
        $own = Vlan::factory()->createOne();
        $foreign = $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne());

        $this->assertSame([$own->id], Vlan::query()->pluck('id')->all());
        $this->assertNull(Vlan::query()->find($foreign->id));
        $this->assertSame([$foreign->id], $this->tenancy()->within($this->other, static fn (): array => Vlan::query()->pluck('id')->all()));
    }

    public function test_several_tenants_are_read_together_but_written_into_none(): void
    {
        Vlan::factory()->createOne();
        $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne());

        $this->tenancy()->among([$this->tenant->id, $this->other->id], function (): void {
            $this->assertSame(2, Vlan::query()->count());
            $this->assertNull($this->tenancy()->writing());

            $this->expectException(TenantMissing::class);
            Vlan::factory()->createOne();
        });
    }

    public function test_the_installation_adds_no_filter_but_the_rules_show_the_application_nothing(): void
    {
        Vlan::factory()->createOne();

        $this->tenancy()->installation(function (): void {
            $this->assertStringNotContainsString('tenant_id', Vlan::query()->toSql());
            $this->assertSame(0, Vlan::query()->count());
        });
    }

    public function test_the_rules_hold_a_query_past_the_models(): void
    {
        Vlan::factory()->createOne();
        $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne());

        $this->assertSame(1, DB::table('vlans')->count());
        $this->assertSame(2, $this->tenancy()->among([$this->tenant->id, $this->other->id], static fn (): int => DB::table('vlans')->count()));
    }

    public function test_the_rules_refuse_a_row_written_for_another_tenant(): void
    {
        $this->expectException(QueryException::class);

        DB::table('vlans')->insert(['name' => 'Cizí', 'tag_802_1q' => 7, 'tenant_id' => $this->other->id]);
    }

    public function test_the_application_cannot_step_past_the_rules(): void
    {
        $role = DB::selectOne('SELECT rolsuper, rolbypassrls FROM pg_roles WHERE rolname = current_user');

        $this->assertEquals((object) ['rolsuper' => false, 'rolbypassrls' => false], $role);
        $this->assertTrue(app(RowRulesHold::class)->check());
        $this->assertFalse($this->ownerHeld());
    }

    /** The owner the migrations and the conversion connect as is not held, which is what the check warns about. */
    private function ownerHeld(): bool
    {
        $default = DB::getDefaultConnection();
        DB::setDefaultConnection('maintenance');

        try {
            return app(RowRulesHold::class)->check();
        } finally {
            DB::setDefaultConnection($default);
        }
    }

    public function test_every_table_with_a_tenant_has_its_rule_forced(): void
    {
        /** @var list<object{relname: string}> $unruled */
        $unruled = DB::select(<<<'SQL'
            SELECT c.relname FROM pg_class c
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'tenant_id' AND NOT a.attisdropped
            WHERE c.relkind = 'r' AND c.relnamespace = current_schema()::regnamespace
              AND (NOT c.relrowsecurity OR NOT c.relforcerowsecurity
                   OR NOT EXISTS (SELECT 1 FROM pg_policy p WHERE p.polrelid = c.oid AND p.polname = 'tenant_rows'))
            SQL);

        /** @var array<string, string> $teams spatie's tables, where `tenant_id` is the team */
        $teams = config('permission.table_names');
        // A user's favourite pages are their own in every tenant.
        $free = [...array_values($teams), 'user_favourite_pages'];

        $this->assertSame([], array_values(array_diff(array_map(static fn (object $row): string => (string) $row->relname, $unruled), $free)));
    }

    public function test_a_record_never_moves_to_another_tenant(): void
    {
        $vlan = Vlan::factory()->createOne();

        $this->expectException(TenantMissing::class);
        $vlan->forceFill(['tenant_id' => $this->other->id])->save();
    }

    public function test_a_row_written_past_the_models_takes_the_tenant_of_the_connection(): void
    {
        $cloud = Cloud::factory()->createOne();
        $subnet = Subnet::factory()->createOne();

        DB::table('clouds_subnets')->insert(['cloud_id' => $cloud->id, 'subnet_id' => $subnet->id]);

        $this->assertDatabaseHas('clouds_subnets', ['cloud_id' => $cloud->id, 'tenant_id' => $this->tenant->id]);
    }

    public function test_a_row_written_with_no_tenant_entered_is_refused_by_the_database(): void
    {
        $this->expectException(QueryException::class);

        $this->tenancy()->installation(static fn (): bool => DB::table('vlans')->insert(['name' => 'Bez tenanta', 'tag_802_1q' => 5]));
    }

    public function test_the_tenant_is_restored_after_a_switch_even_when_it_fails(): void
    {
        try {
            $this->tenancy()->within($this->other, static fn () => throw new RuntimeException('selhalo'));
        } catch (RuntimeException) {
        }

        $this->assertSame($this->tenant->id, $this->tenancy()->writing());
        $this->assertSame((string) $this->tenant->id, DB::scalar("SELECT current_setting('freenetis.tenant')"));
    }

    public function test_a_unique_value_is_unique_within_its_tenant_only(): void
    {
        Vlan::factory()->createOne(['tag_802_1q' => 100]);
        $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne(['tag_802_1q' => 100]));

        $this->expectException(UniqueConstraintViolationException::class);
        Vlan::factory()->createOne(['tag_802_1q' => 100]);
    }

    private function tenancy(): Tenancy
    {
        return app(Tenancy::class);
    }

    /** A queued job carries the context of its dispatch; the worker takes up its tenants, none included. */
    public function test_a_queued_job_runs_in_the_tenants_it_was_dispatched_in(): void
    {
        $tenancy = app(Tenancy::class);
        $other = Tenant::factory()->createOne();

        $carried = $tenancy->within($other, static fn (): ?array => Context::dehydrate());
        $none = $tenancy->installation(static fn (): ?array => Context::dehydrate());

        $tenancy->resume([$this->tenant->id]);
        Context::hydrate($carried);
        $this->assertSame([$other->id], $tenancy->visible());

        Context::hydrate($none);
        $this->assertNull($tenancy->visible());
    }

    /** The conversion writes the legacy columns of a favourite only; it lands in the tenant converted into. */
    public function test_a_favourite_written_without_its_tenant_belongs_to_the_tenant_written_into(): void
    {
        $user = User::factory()->createOne();
        DB::table('user_favourite_pages')->insert(['user_id' => $user->id, 'page' => 'vlans/show_all', 'title' => 'VLANy', 'default_page' => false]);

        $this->assertSame($this->tenant->id, DB::table('user_favourite_pages')->where('user_id', $user->id)->value('tenant_id'));
    }
}
