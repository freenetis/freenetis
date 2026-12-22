<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Domain\Tenants\Queries\TenantMark;
use App\Models\Tenant;
use App\Models\TenantType;
use App\Models\User;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Tenants and their types are managed by commands until their pages come with the settings. */
class TenantCommandsTest extends TestCase
{
    use RefreshDatabase, UserWithPermissions;

    public function test_a_tenant_is_created_with_a_free_slug_and_a_type(): void
    {
        $this->succeeds('freenetis:tenant:create', ['slug' => 'firma', 'name' => 'Vnitřní síť']);

        $created = Tenant::query()->where('slug', 'firma')->firstOrFail();
        $this->assertSame('Vnitřní síť', $created->name);
        $this->assertSame(TenantType::query()->orderBy('id')->value('id'), $created->tenant_type_id);

        $this->assertSame('VS', $created->short);
        $this->assertNotSame($this->tenant->color, $created->color);

        $this->fails('freenetis:tenant:create', ['slug' => 'firma', 'name' => 'Druhá']);
        $this->fails('freenetis:tenant:create', ['slug' => 'Firma s.r.o.', 'name' => 'Třetí']);
        $this->fails('freenetis:tenant:create', ['slug' => 'dalsi', 'name' => 'Další', '--type' => 'Neexistuje']);
    }

    public function test_a_tenant_is_renamed_and_its_slug_stays_its_own(): void
    {
        Tenant::factory()->createOne(['slug' => 'firma']);

        $this->fails('freenetis:tenant:edit', ['tenant' => 'firma', '--slug' => $this->tenant->slug]);
        $this->fails('freenetis:tenant:edit', ['tenant' => 'firma', '--name' => '  ']);
        $this->succeeds('freenetis:tenant:edit', ['tenant' => 'firma', '--slug' => 'sit', '--name' => 'Síť']);

        $this->assertSame('Síť', Tenant::query()->where('slug', 'sit')->value('name'));
    }

    /** The initials tell a tenant whatever its colour, so no two have the same, an archived one included. */
    public function test_the_initials_and_the_colour_of_a_tenant_are_given_and_changed(): void
    {
        $archived = Tenant::factory()->createOne(['short' => 'VS']);
        $archived->delete();

        $this->fails('freenetis:tenant:create', ['slug' => 'sit', 'name' => 'Vnitřní síť']);
        $this->fails('freenetis:tenant:create', ['slug' => 'sit', 'name' => 'Vnitřní síť', '--short' => 'vs1']);
        $this->fails('freenetis:tenant:create', ['slug' => 'sit', 'name' => 'Vnitřní síť', '--short' => 'ŠK', '--color' => 'red']);
        $this->succeeds('freenetis:tenant:create', ['slug' => 'sit', 'name' => 'Vnitřní síť', '--short' => 'ŠK', '--color' => 'lime']);
        $this->fails('freenetis:tenant:edit', ['tenant' => 'sit', '--short' => 'VS']);
        $this->succeeds('freenetis:tenant:edit', ['tenant' => 'sit', '--short' => 'S2', '--color' => 'slate', '--name' => 'Síť']);

        $this->assertSame(
            ['slug' => 'sit', 'name' => 'Síť', 'color' => 'slate', 'short' => 'S2'],
            Tenant::query()->where('slug', 'sit')->firstOrFail()->shown(),
        );
    }

    public function test_initials_come_from_the_words_of_a_name(): void
    {
        $initials = static fn (string $name): string => (new TenantMark)->initials($name);

        $this->assertSame(['VS', 'SD', 'ČSŠ', 'AX', 'XX'], array_map($initials, ['Vnitřní síť', 'Sdružení', 'Česká střední škola Brno', 'a', '—']));
    }

    /** Initials stay one tenant's own, archived ones too; a colour comes back once every other is used as often. */
    public function test_tenants_of_one_name_get_initials_and_colours_apart(): void
    {
        $create = static fn (int $at): Tenant => Tenant::factory()->createOne(['slug' => "sit-{$at}", 'name' => 'Vnitřní síť']);
        $this->tenant->update(['color' => 'slate', 'short' => 'MY']);
        $tenants = array_map($create, range(1, 7));
        $tenants[1]->delete();
        $last = $create(8);

        $this->assertSame(['VS', 'V1', 'V2', 'V3', 'V4', 'V5', 'V6', 'V7'], [...array_column($tenants, 'short'), $last->short]);
        $this->assertCount(6, array_unique(array_map(static fn (Tenant $one): string => $one->color->value, array_slice($tenants, 0, 6))));
        $this->assertSame($tenants[0]->color, $tenants[6]->color);
        $this->assertSame($tenants[1]->color, $last->color);
    }

    public function test_an_archived_tenant_comes_back_with_its_data(): void
    {
        $other = Tenant::factory()->createOne(['slug' => 'firma']);

        $this->succeeds('freenetis:tenant:archive', ['tenant' => 'firma']);
        $this->assertSoftDeleted($other);

        $archived = Tenant::withTrashed()->whereKey($other->id)->value('deleted_at');
        $this->succeeds('freenetis:tenant:archive', ['tenant' => 'firma']);
        $this->assertEquals($archived, Tenant::withTrashed()->whereKey($other->id)->value('deleted_at'));

        $this->succeeds('freenetis:tenant:archive', ['tenant' => 'firma', '--restore' => true]);
        $this->assertNotSoftDeleted($other);
        $this->fails('freenetis:tenant:archive', ['tenant' => 'neni']);
    }

    public function test_a_role_is_given_in_one_tenant(): void
    {
        $other = Tenant::factory()->createOne(['slug' => 'firma']);
        $user = User::factory()->createOne(['login' => 'novak']);
        Role::findOrCreate('Technik');

        $this->succeeds('freenetis:tenant:grant', ['tenant' => 'firma', 'login' => 'novak', 'role' => 'Technik']);
        $this->assertSame([$other->id], app(TenantPermissions::class)->tenants($user));

        $this->succeeds('freenetis:tenant:grant', ['tenant' => 'firma', 'login' => 'novak', 'role' => 'Technik', '--revoke' => true]);
        app(TenantPermissions::class)->forget();
        $this->assertSame([], app(TenantPermissions::class)->tenants($user));

        $this->fails('freenetis:tenant:grant', ['tenant' => 'firma', 'login' => 'novak', 'role' => 'Neexistuje']);
    }

    public function test_a_type_offers_the_modules_of_a_tenant_only(): void
    {
        $this->succeeds('freenetis:tenant:type', ['name' => 'Firma', '--module' => ['networks', 'monitoring']]);
        $this->assertSame(['networks', 'monitoring'], TenantType::query()->where('name', 'Firma')->value('modules'));

        $this->fails('freenetis:tenant:type', ['name' => 'Firma', '--module' => ['sms']]);
    }

    public function test_a_role_of_the_installation_is_given_in_team_0(): void
    {
        $user = User::factory()->createOne(['login' => 'spravce']);
        Role::findOrCreate('Správce instalace')->givePermissionTo(Permission::findOrCreate('tenants.tenant.view'));

        $this->succeeds('freenetis:installation:grant', ['login' => 'spravce', 'role' => 'Správce instalace']);

        $this->assertTrue(app(TenantPermissions::class)->inInstallation($user, 'tenants.tenant.view'));
        $this->assertSame([], app(TenantPermissions::class)->tenants($user));
    }

    /** @param  array<string, mixed>  $arguments */
    private function succeeds(string $command, array $arguments): void
    {
        $this->pending($command, $arguments)->assertSuccessful()->run();
    }

    /** @param  array<string, mixed>  $arguments */
    private function fails(string $command, array $arguments): void
    {
        $this->pending($command, $arguments)->assertFailed()->run();
    }

    /** @param  array<string, mixed>  $arguments */
    private function pending(string $command, array $arguments): PendingCommand
    {
        $pending = $this->artisan($command, $arguments);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }
}
