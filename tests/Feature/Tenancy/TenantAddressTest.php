<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\ResolveTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\Support\OpensVlanForm;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `/app/v1/t/{tenant}/…` reads one tenant, `/app/v1/…` the view "Vše": every
 * tenant the reader has a role in. A name of no such tenant reads as "Vše".
 */
class TenantAddressTest extends TestCase
{
    use OpensVlanForm, RefreshDatabase, UserWithPermissions;

    private Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
        $this->other = Tenant::factory()->createOne(['slug' => 'firma', 'name' => 'Vnitřní síť']);
        app(Settings::class)->set(Module::Networks->setting(), true);
    }

    public function test_the_address_of_a_tenant_reads_that_tenant_only(): void
    {
        $reader = $this->inBoth('vlans.vlan.view');
        $this->vlans();

        $this->actingAs($reader)->getJson('/app/v1/t/firma/vlans')
            ->assertOk()
            ->assertHeader(ResolveTenant::HEADER, 'firma')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kamery firmy');
    }

    public function test_the_address_without_a_tenant_reads_every_tenant_of_the_reader(): void
    {
        $reader = $this->inBoth('vlans.vlan.view');
        $this->vlans();

        $this->actingAs($reader)->getJson('/app/v1/vlans')
            ->assertOk()
            ->assertHeader(ResolveTenant::HEADER, '')
            ->assertJsonCount(2, 'data');
    }

    public function test_a_tenant_the_reader_has_no_role_in_is_not_read(): void
    {
        $this->vlans();

        $this->actingAs($this->userWith('vlans.vlan.view'))->getJson('/app/v1/vlans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kamery sdružení');
    }

    /** An old link still opens: an unknown, renamed, archived or foreign tenant reads as "Vše". */
    public function test_a_name_of_no_tenant_of_the_reader_reads_as_every_tenant(): void
    {
        $reader = $this->inBoth('vlans.vlan.view');
        $this->vlans();
        $archived = Tenant::factory()->createOne(['slug' => 'stary']);
        $archived->delete();
        Tenant::factory()->createOne(['slug' => 'cizi']);

        foreach (['neznamy', 'stary', 'cizi'] as $slug) {
            $this->actingAs($reader)->getJson("/app/v1/t/{$slug}/vlans")
                ->assertOk()
                ->assertHeader(ResolveTenant::HEADER, '')
                ->assertJsonCount(2, 'data');
        }
    }

    public function test_a_record_of_another_tenant_is_not_there_under_the_address_of_a_tenant(): void
    {
        $reader = $this->inBoth('vlans.vlan.view');
        [, $theirs] = $this->vlans();

        $this->actingAs($reader)->getJson("/app/v1/t/sdruzeni/vlans/{$theirs->id}")->assertNotFound();
        $this->actingAs($reader)->getJson("/app/v1/t/firma/vlans/{$theirs->id}")->assertOk();
    }

    /** In "Vše" a record is edited in its own tenant: its policy, its form and what is written. */
    public function test_a_record_is_edited_in_its_own_tenant_from_every_tenant(): void
    {
        $editor = $this->inBoth('vlans.vlan.view', 'vlans.vlan.edit');
        [, $theirs] = $this->vlans();
        $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne(['tag_802_1q' => 20]));
        $headers = $this->tenancy()->within($this->other, fn (): array => $this->opened($theirs));

        $this->actingAs($editor)->putJson("/app/v1/vlans/{$theirs->id}", ['name' => 'Kamery', 'tag_802_1q' => 20], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tag_802_1q');
        $this->actingAs($editor)->putJson("/app/v1/vlans/{$theirs->id}", ['name' => 'Kamery', 'tag_802_1q' => 10], $headers)
            ->assertOk();

        $this->assertSame($this->other->id, $this->tenancy()->within($this->other, static fn (): ?int => Vlan::query()->find($theirs->id)?->tenant_id));
    }

    public function test_a_permission_holds_for_the_records_of_the_tenant_it_was_given_in(): void
    {
        $editor = $this->userWith('vlans.vlan.view', 'vlans.vlan.edit');
        $this->tenancy()->within($this->other, fn (): User => $this->grant($editor, 'vlans.vlan.view'));
        [, $theirs] = $this->vlans();
        $headers = $this->tenancy()->within($this->other, fn (): array => $this->opened($theirs));

        $this->actingAs($editor)->putJson("/app/v1/vlans/{$theirs->id}", ['name' => 'Kamery', 'tag_802_1q' => 30], $headers)
            ->assertForbidden();
    }

    public function test_a_new_record_in_every_tenant_waits_for_the_choice_of_its_tenant(): void
    {
        $editor = $this->inBoth('vlans.vlan.new');

        $this->actingAs($editor)->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])
            ->assertConflict()
            ->assertExactJson(['message' => __('errors.tenant')]);

        $this->actingAs($editor)->postJson('/app/v1/t/firma/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertCreated();
        $this->assertSame([$this->other->id], $this->tenancy()->within($this->other, static fn (): array => Vlan::query()->pluck('tenant_id')->all()));
    }

    /** One tenant is all there is to the reader, so "Vše" writes into it. */
    public function test_a_reader_of_one_tenant_writes_without_naming_it(): void
    {
        $this->actingAs($this->userWith('vlans.vlan.new'))->postJson('/app/v1/vlans', ['name' => 'Nový', 'tag_802_1q' => 5])->assertCreated();
    }

    public function test_a_tag_is_taken_only_within_its_tenant(): void
    {
        $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne(['tag_802_1q' => 10]));

        $this->actingAs($this->userWith('vlans.vlan.new'))->postJson('/app/v1/vlans', ['name' => 'Klienti', 'tag_802_1q' => 10])->assertCreated();
    }

    public function test_every_route_of_the_frontend_has_its_twin_under_a_tenant(): void
    {
        $names = array_filter(array_map(
            static fn (RoutingRoute $route): ?string => $route->getName(),
            Route::getRoutes()->getRoutes(),
        ));
        $plain = array_values(array_filter($names, static fn (string $name): bool => str_starts_with($name, 'app.') && ! str_starts_with($name, 'app.t.')));
        $missing = array_values(array_diff(
            array_map(static fn (string $name): string => 'app.t.'.substr($name, 4), $plain),
            $names,
        ));

        $this->assertNotEmpty($plain);
        $this->assertSame([], $missing);
    }

    /** @return array{Vlan, Vlan} */
    private function vlans(): array
    {
        return [
            Vlan::factory()->createOne(['name' => 'Kamery sdružení', 'tag_802_1q' => 10]),
            $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne(['name' => 'Kamery firmy', 'tag_802_1q' => 10])),
        ];
    }

    private function inBoth(string ...$permissions): User
    {
        $user = $this->userWith(...$permissions);

        return $this->tenancy()->within($this->other, fn (): User => $this->grant($user, ...$permissions));
    }

    private function tenancy(): Tenancy
    {
        return app(Tenancy::class);
    }
}
