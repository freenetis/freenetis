<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Support\Modules\Module;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Proti staré `Settings::get()` jsou dva rozdíly: vrací typ, ne text,
 * a neznámý klíč ohlásí místo toho, aby vrátil prázdno (5.5).
 */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unset_key_falls_back_to_the_default_from_the_catalogue(): void
    {
        $this->assertSame(60, $this->settings()->int('allowed_subnets_update_interval'));
    }

    public function test_it_reads_back_what_was_stored(): void
    {
        $settings = $this->settings();

        $settings->set('allowed_subnets_update_interval', 120);

        $this->assertSame(120, $settings->int('allowed_subnets_update_interval'));
    }

    public function test_a_boolean_comes_back_as_a_boolean_not_as_a_string(): void
    {
        $settings = $this->settings();

        $settings->set('action_logs_active', true);

        $this->assertTrue($settings->bool('action_logs_active'));
    }

    public function test_a_key_the_catalogue_does_not_know_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->string('neexistujici_klic');
    }

    public function test_asking_for_the_wrong_type_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->string('action_logs_active');
    }

    public function test_storing_the_wrong_type_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->set('allowed_subnets_update_interval', 'sto dvacet');
    }

    public function test_a_secret_is_not_readable_from_the_table(): void
    {
        $settings = $this->settings();

        $settings->set('email_password', 'tajne');

        /** @var string $stored */
        $stored = DB::table('settings')->where('name', 'email_password')->value('value');

        $this->assertNotSame('tajne', $stored);
        $this->assertSame('tajne', $settings->string('email_password'));
    }

    public function test_the_catalogue_knows_the_keys_the_modules_switch_on(): void
    {
        $catalogue = app(SettingCatalogue::class);

        foreach (Module::cases() as $module) {
            $this->assertTrue(
                $catalogue->has($module->setting()),
                "Modul `{$module->value}` zapíná `{$module->setting()}`, ten ale katalog nezná.",
            );
        }
    }

    private function settings(): Settings
    {
        return app(Settings::class);
    }
}
