<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\TenantType;
use App\Models\User;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Tenants and their types are managed by commands until their pages come with the settings. */
class TenantCommandsTest extends TestCase
{
    use RefreshDatabase, UserWithPermissions;

    public function test_a_tenant_is_created_with_a_free_slug_and_a_type(): void
    {
        $this->artisan('freenetis:tenant:create', ['slug' => 'firma', 'name' => 'Vnitřní síť'])->assertSuccessful();

        $created = Tenant::query()->where('slug', 'firma')->firstOrFail();
        $this->assertSame('Vnitřní síť', $created->name);
        $this->assertSame(TenantType::query()->orderBy('id')->value('id'), $created->tenant_type_id);

        $this->artisan('freenetis:tenant:create', ['slug' => 'firma', 'name' => 'Druhá'])->assertFailed();
        $this->artisan('freenetis:tenant:create', ['slug' => 'Firma s.r.o.', 'name' => 'Třetí'])->assertFailed();
        $this->artisan('freenetis:tenant:create', ['slug' => 'dalsi', 'name' => 'Další', '--type' => 'Neexistuje'])->assertFailed();
    }

    public function test_a_tenant_is_renamed_and_its_slug_stays_its_own(): void
    {
        Tenant::factory()->createOne(['slug' => 'firma']);

        $this->artisan('freenetis:tenant:rename', ['tenant' => 'firma', '--slug' => $this->tenant->slug])->assertFailed();
        $this->artisan('freenetis:tenant:rename', ['tenant' => 'firma', '--slug' => 'sit', '--name' => 'Síť'])->assertSuccessful();

        $this->assertSame('Síť', Tenant::query()->where('slug', 'sit')->value('name'));
    }

    public function test_an_archived_tenant_comes_back_with_its_data(): void
    {
        $other = Tenant::factory()->createOne(['slug' => 'firma']);

        $this->artisan('freenetis:tenant:archive', ['tenant' => 'firma'])->assertSuccessful();
        $this->assertSoftDeleted($other);

        $this->artisan('freenetis:tenant:archive', ['tenant' => 'firma', '--restore' => true])->assertSuccessful();
        $this->assertNotSoftDeleted($other);
        $this->artisan('freenetis:tenant:archive', ['tenant' => 'neni'])->assertFailed();
    }

    public function test_a_role_is_given_in_one_tenant(): void
    {
        $other = Tenant::factory()->createOne(['slug' => 'firma']);
        $user = User::factory()->createOne(['login' => 'novak']);
        Role::findOrCreate('Technik');

        $this->artisan('freenetis:tenant:grant', ['tenant' => 'firma', 'login' => 'novak', 'role' => 'Technik'])->assertSuccessful();
        $this->assertSame([$other->id], app(TenantPermissions::class)->tenants($user));

        $this->artisan('freenetis:tenant:grant', ['tenant' => 'firma', 'login' => 'novak', 'role' => 'Technik', '--revoke' => true])->assertSuccessful();
        app(TenantPermissions::class)->forget();
        $this->assertSame([], app(TenantPermissions::class)->tenants($user));

        $this->artisan('freenetis:tenant:grant', ['tenant' => 'firma', 'login' => 'novak', 'role' => 'Neexistuje'])->assertFailed();
    }

    public function test_a_type_offers_the_modules_of_a_tenant_only(): void
    {
        $this->artisan('freenetis:tenant:type', ['name' => 'Firma', '--module' => ['networks', 'monitoring']])->assertSuccessful();
        $this->assertSame(['networks', 'monitoring'], TenantType::query()->where('name', 'Firma')->value('modules'));

        $this->artisan('freenetis:tenant:type', ['name' => 'Firma', '--module' => ['sms']])->assertFailed();
    }
}
