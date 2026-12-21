<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Models\Cloud;
use App\Models\Subnet;
use App\Models\Tenant;
use App\Models\Vlan;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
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

    public function test_the_installation_reads_every_tenant(): void
    {
        Vlan::factory()->createOne();
        $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne());

        $this->assertSame(2, $this->tenancy()->installation(static fn (): int => Vlan::query()->count()));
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
}
