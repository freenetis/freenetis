<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\TenantType;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** A setting is a tenant's own unless it is the installation's; a module is offered by the type and switched by the tenant. */
class TenantSettingsTest extends TestCase
{
    use RefreshDatabase, UserWithPermissions;

    private Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->other = Tenant::factory()->createOne(['slug' => 'firma']);
    }

    public function test_a_setting_of_a_tenant_holds_in_that_tenant_only(): void
    {
        $this->settings()->set('currency', 'EUR');

        $this->assertSame('EUR', $this->settings()->string('currency'));
        $this->assertSame('CZK', $this->tenancy()->within($this->other, fn (): string => $this->settings()->string('currency')));
    }

    public function test_a_setting_of_the_installation_holds_in_every_tenant(): void
    {
        $this->settings()->set('security_password_length', 12);

        $this->assertSame(12, $this->tenancy()->within($this->other, fn (): int => $this->settings()->int('security_password_length')));
        $this->assertSame(12, $this->tenancy()->among([], fn (): int => $this->settings()->int('security_password_length')));
    }

    public function test_in_every_tenant_a_setting_of_a_tenant_reads_its_default_and_is_not_written(): void
    {
        $this->settings()->set('currency', 'EUR');

        $this->tenancy()->among([$this->tenant->id, $this->other->id], function (): void {
            $this->assertSame('CZK', $this->settings()->string('currency'));

            $this->expectException(TenantMissing::class);
            $this->settings()->set('currency', 'USD');
        });
    }

    public function test_a_module_the_type_does_not_offer_is_off_whatever_the_tenant_switched(): void
    {
        $firm = Tenant::factory()->for(TenantType::factory()->offering(Module::Finance), 'type')->createOne();

        $this->tenancy()->within($firm, function (): void {
            $this->settings()->set(Module::Networks->setting(), true);

            $this->assertFalse($this->modules()->enabled(Module::Networks));
            $this->assertTrue($this->modules()->enabled(Module::Finance));
        });
    }

    public function test_a_module_the_tenant_switched_off_is_off_where_the_type_offers_it(): void
    {
        $this->tenancy()->within($this->other, fn () => $this->settings()->set(Module::Networks->setting(), false));

        $networks = fn (): bool => $this->modules()->enabled(Module::Networks);

        $this->assertSame(['own' => true, 'other' => false, 'both' => false], [
            'own' => $networks(),
            'other' => $this->tenancy()->within($this->other, $networks),
            'both' => $this->tenancy()->among([$this->tenant->id, $this->other->id], $networks),
        ]);
    }

    /** A feature of the installation answers to a guest too, who reads no tenant. */
    public function test_a_feature_of_the_installation_is_switched_for_all(): void
    {
        $this->settings()->set(Module::Email->setting(), true);
        $this->settings()->set(Module::ForgottenPassword->setting(), true);

        $this->assertTrue($this->tenancy()->among([], fn (): bool => $this->modules()->enabled(Module::ForgottenPassword)));
    }

    public function test_a_record_in_every_tenant_is_behind_the_modules_of_its_tenant(): void
    {
        $this->tenancy()->within($this->other, fn () => $this->settings()->set(Module::Networks->setting(), false));
        $reader = $this->userWith('vlans.vlan.view');
        $this->tenancy()->within($this->other, fn (): User => $this->grant($reader, 'vlans.vlan.view'));
        $theirs = $this->tenancy()->within($this->other, static fn (): Vlan => Vlan::factory()->createOne());
        $mine = Vlan::factory()->createOne();

        $this->actingAs($reader)->getJson("/app/v1/vlans/{$theirs->id}")->assertNotFound();
        $this->actingAs($reader)->getJson("/app/v1/vlans/{$mine->id}")->assertOk();
    }

    private function settings(): Settings
    {
        return app(Settings::class);
    }

    private function modules(): Modules
    {
        return app(Modules::class);
    }

    private function tenancy(): Tenancy
    {
        return app(Tenancy::class);
    }
}
