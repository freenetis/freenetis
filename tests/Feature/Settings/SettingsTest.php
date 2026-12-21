<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Support\Modules\Module;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/**
 * Two differences from the legacy `Settings::get()`: it returns a type,
 * not text, and reports an unknown key instead of returning nothing.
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

        $settings->set('backup_enabled', true);

        $this->assertTrue($settings->bool('backup_enabled'));
    }

    public function test_a_key_the_catalogue_does_not_know_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->string('neexistujici_klic');
    }

    public function test_asking_for_the_wrong_type_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->string('backup_enabled');
    }

    public function test_storing_the_wrong_type_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->set('allowed_subnets_update_interval', 'sto dvacet');
    }

    /**
     * Values come from the legacy conversion, where `config` guards no types;
     * a silent cast would switch an enabled toggle off and make a limit zero.
     */
    public function test_a_boolean_the_table_holds_in_another_form_is_an_error(): void
    {
        $this->store('backup_enabled', 'yes');

        $this->expectException(InvalidArgumentException::class);

        $this->settings()->bool('backup_enabled');
    }

    public function test_a_number_the_table_holds_in_another_form_is_an_error(): void
    {
        $this->store('allowed_subnets_update_interval', '1 500');

        $this->expectException(InvalidArgumentException::class);

        $this->settings()->int('allowed_subnets_update_interval');
    }

    public function test_a_secret_that_no_longer_decrypts_is_an_error(): void
    {
        $this->store('email_password', 'tohle-neni-sifrovane');

        $this->expectException(RuntimeException::class);

        $this->settings()->string('email_password');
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

    /** A value put into the table directly, as the conversion may leave it. */
    private function store(string $key, string $value): void
    {
        $tenant = app(SettingCatalogue::class)->get($key)->installation ? null : $this->tenant->id;
        DB::table('settings')->insert(['tenant_id' => $tenant, 'name' => $key, 'value' => $value, 'updated_at' => now()]);
    }
}
