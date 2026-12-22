<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\FirstTenant;
use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\Step;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Report;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Settings\SettingsConversion;
use App\Models\Tenant;
use App\Support\Settings\Settings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Legacy settings into the typed table.
 *
 * The legacy `config` is untyped text and reads an empty value as the
 * default, so the conversion must write what the legacy installation
 * really used, not what is stored.
 */
class SettingsConversionTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
    }

    public function test_a_value_arrives_as_its_type(): void
    {
        $this->config(['allowed_subnets_default_count' => '3', 'address_ranges' => '10.0.0.0/8']);

        app(SettingsConversion::class)->run();

        $settings = app(Settings::class);
        $this->assertSame(3, $settings->int('allowed_subnets_default_count'));
        $this->assertSame('10.0.0.0/8', $settings->string('address_ranges'));
    }

    public function test_a_text_of_a_form_that_escapes_arrives_plain_and_another_as_it_is(): void
    {
        $this->config([
            'title' => 'Sdružení A &amp;amp; B',
            'ruian_url' => 'https://ruian.example/?a=1&amp;amp;b=2',
            'address_ranges' => '10.0.0.0/8 &amp; 192.168.0.0/16',
        ]);

        $result = app(SettingsConversion::class)->run();

        $settings = app(Settings::class);
        $this->assertSame('Sdružení A & B', $settings->string('title'));
        $this->assertSame('https://ruian.example/?a=1&b=2', $settings->string('ruian_url'));
        $this->assertSame('10.0.0.0/8 &amp; 192.168.0.0/16', $settings->string('address_ranges'));
        $this->assertSame(2, $result->changes['settings.escaped for HTML (unescape-all)'] ?? null);
    }

    public function test_the_first_tenant_is_named_as_the_installation_reads(): void
    {
        $this->config(['title' => 'Sdružení A &amp; B']);
        Tenant::query()->where('slug', FirstTenant::SLUG)->update(['slug' => 'jiny']);

        $this->assertSame('Sdružení A & B', app(FirstTenant::class)->ensure()->name);
    }

    /**
     * A switched-off toggle arrives switched off.
     *
     * `Settings::init()` caches the whole table and `get()` reads the cache
     * before `!empty($value) ? $value : $default`, so a key with a row reads as
     * stored. `'0'` is how the legacy app switches a module off and every read
     * takes empty as off; falling back to the default would switch the
     * modules back on.
     */
    public function test_a_switch_the_old_version_reads_as_off_arrives_off(): void
    {
        $this->config(['monitoring_notification' => '', 'allowed_subnets_enabled' => '0']);

        $result = app(SettingsConversion::class)->run();

        $this->assertFalse(app(Settings::class)->bool('monitoring_notification'));
        $this->assertFalse(app(Settings::class)->bool('allowed_subnets_enabled'));
        $this->assertSame(2, $result->written);
    }

    /**
     * For a password, empty really means the default: keys with `pass` in the
     * name are kept out of the cache by `Config_Model::get_all_values()`, so
     * `!empty()` is reached.
     */
    public function test_an_empty_password_stays_on_its_default(): void
    {
        $this->config(['email_password' => '']);

        $result = app(SettingsConversion::class)->run();

        $this->assertSame(0, DB::table('settings')->count());
        $this->assertSame(1, $result->changes['settings.on the default (empty password)'] ?? null);
    }

    /** A secret lies encrypted in the table; in plain text it would break reading all settings. */
    public function test_a_secret_is_stored_encrypted_and_reads_back(): void
    {
        $this->config(['email_password' => 'tajne-heslo']);

        app(SettingsConversion::class)->run();

        $this->assertNotSame('tajne-heslo', DB::table('settings')->where('name', 'email_password')->value('value'));
        $this->assertSame('tajne-heslo', app(Settings::class)->string('email_password'));
    }

    /** The key of an abolished module is not converted, but it is counted. */
    public function test_a_key_outside_the_catalogue_is_counted_not_converted(): void
    {
        $this->config(['imap_enabled' => '1', 'phone_invoices_enabled' => '1']);

        $result = app(SettingsConversion::class)->run();

        $this->assertSame(0, DB::table('settings')->count());
        // Three: also `db_schema_version`, written by `legacySchemaVersion()` and
        // unknown to the catalogue; the new version keeps its schema version in
        // `migrations`.
        $this->assertSame(3, $result->changes['settings.outside the catalogue'] ?? null);
    }

    /** No `db_upgrades` added these, so the lock would not notice their absence. */
    public function test_keys_the_old_line_added_without_an_upgrade_are_converted(): void
    {
        $this->config(['default_member_type' => '4', 'former_member_auto_device_remove_delay' => '6', 'registration_document' => 'media/upload/registration_document.pdf']);

        app(SettingsConversion::class)->run();

        $settings = app(Settings::class);
        $this->assertSame(4, $settings->int('default_member_type'));
        $this->assertSame(6, $settings->int('former_member_auto_device_remove_delay'));
        $this->assertSame('media/upload/registration_document.pdf', $settings->string('registration_document'));
    }

    /** `alpha35` deletes them; a database left before it must not bring them along. */
    public function test_settings_of_the_removed_mobile_app_are_not_converted(): void
    {
        $this->config(['mobile_app' => '1', 'notification_phone_enabled' => '1', 'notification_server_url' => 'https://example.org', 'notification_server_token' => 'x', 'last_mobile_app_version_notified' => '0.5.2']);

        app(SettingsConversion::class)->run();

        $this->assertSame(0, DB::table('settings')->count());
    }

    /** A value the type refuses is a blocking finding; it cannot be cast silently. */
    public function test_a_value_that_is_not_its_type_blocks(): void
    {
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $findings = $this->findings();

        $this->assertArrayHasKey('allowed_subnets_default_count', $findings);
        $this->assertSame(Severity::Blocker, $findings['allowed_subnets_default_count']);
    }

    /** The finding carries no value: the key may be a secret. */
    public function test_the_finding_names_the_key_and_the_type_but_not_the_value(): void
    {
        $this->config(['email_password' => 'x', 'allowed_subnets_default_count' => 'tři']);

        foreach (app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none())->findings as $finding) {
            if ($finding->code === 'setting.not_its_type') {
                $this->assertStringContainsString('allowed_subnets_default_count', $finding->message);
                $this->assertStringContainsString('`int`', $finding->message);
                $this->assertStringNotContainsString('tři', $finding->message);
            }
        }
    }

    /** The `keep` decision leaves the default, `set-value` writes the supplied value. */
    public function test_a_decision_either_keeps_the_default_or_sets_a_value(): void
    {
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $kept = app(SettingsConversion::class)->run();

        $this->assertSame(1, $kept->changes['settings.on the default (not its type)'] ?? null);
        $this->assertSame(1, app(Settings::class)->int('allowed_subnets_default_count'));

        DB::table('settings')->delete();
        app(Settings::class)->forget();
        app(SettingsConversion::class)->run(['allowed_subnets_default_count' => '7']);

        $this->assertSame(7, app(Settings::class)->int('allowed_subnets_default_count'));
    }

    /** Settings are loaded only into an installation that has none. */
    public function test_a_target_that_already_has_settings_is_refused(): void
    {
        $this->config(['address_ranges' => '10.0.0.0/8']);
        app(Settings::class)->set('address_ranges', '192.168.0.0/16');

        $this->expectException(ImportFailure::class);
        $this->expectExceptionMessage('už má nastavení');

        app(SettingsConversion::class)->run();
    }

    /** The step is planned only when the legacy installation has `config`. */
    public function test_the_step_runs_when_the_old_installation_has_a_config_table(): void
    {
        $this->config(['address_ranges' => '']);

        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertContains(SettingsConversion::STEP, $steps);
    }

    /** A decision that is not carried out is worse than none; the conversion stops. */
    public function test_a_decided_value_that_does_not_fit_stops_the_conversion(): void
    {
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $this->expectException(ImportFailure::class);
        $this->expectExceptionMessage('allowed_subnets_default_count');

        app(SettingsConversion::class)->run(['allowed_subnets_default_count' => 'čtyři']);
    }

    /** The administrator's decision is taken even when it looks like an empty value. */
    public function test_a_decided_zero_is_the_value_not_a_fallback(): void
    {
        $this->config(['monitoring_notification' => 'ano']);

        app(SettingsConversion::class)->run(['monitoring_notification' => '0']);

        $this->assertFalse(app(Settings::class)->bool('monitoring_notification'));
    }

    /**
     * A decision gets from the file all the way into the settings:
     * `resolutions.json` → preflight → `Importer::settingValues()` → the step,
     * where `run($decided)` tests only the parameter.
     */
    public function test_a_decision_from_the_file_reaches_the_setting(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY)');
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $path = (string) tempnam(sys_get_temp_dir(), 'resolutions');
        file_put_contents($path, (string) json_encode(['resolutions' => [[
            'code' => 'setting.not_its_type',
            'table' => 'config',
            'column' => 'allowed_subnets_default_count',
            'action' => 'set-value',
            'value' => '9',
        ]]]));
        config(['freenetis.legacy_protocol' => $path.'.protocol.json']);

        $pending = $this->artisan('freenetis:legacy:import', ['--resolutions' => $path]);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        // `run()` explicitly: a `PendingCommand` otherwise runs in its destructor,
        // after the assertions below.
        $this->assertSame(0, $pending->run());
        $this->assertSame(9, app(Settings::class)->int('allowed_subnets_default_count'));
    }

    /**
     * `keep` means the default even if a value stayed with it in the file:
     * the decided action is carried out, not whatever is at hand.
     */
    public function test_a_kept_decision_does_not_set_a_value(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY)');
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $path = (string) tempnam(sys_get_temp_dir(), 'resolutions');
        file_put_contents($path, (string) json_encode(['resolutions' => [[
            'code' => 'setting.not_its_type',
            'table' => 'config',
            'column' => 'allowed_subnets_default_count',
            'action' => 'keep',
            'value' => '9',
        ]]]));
        config(['freenetis.legacy_protocol' => $path.'.protocol.json']);

        $pending = $this->artisan('freenetis:legacy:import', ['--resolutions' => $path]);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        $this->assertSame(0, $pending->run());
        $this->assertSame(1, app(Settings::class)->int('allowed_subnets_default_count'));
    }

    /** An installation without `config` has no such step in its plan. */
    public function test_the_step_stays_out_of_the_plan_without_the_old_config_table(): void
    {
        DB::connection('legacy')->statement('DROP TABLE config');

        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertNotContains(SettingsConversion::STEP, $steps);
    }

    /** The administrator, not just the log, must learn how many settings are not taken over. */
    public function test_preflight_counts_the_keys_outside_the_catalogue(): void
    {
        $this->config(['imap_enabled' => '1', 'phone_invoices_enabled' => '1']);

        $counts = [];

        foreach (app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none())->findings as $finding) {
            if ($finding->code === 'setting.left_behind') {
                $counts[] = $finding->count;
            }
        }

        // Three: also `db_schema_version`, unknown to the catalogue.
        $this->assertSame([3], $counts);
    }

    /** @param  array<string, ?string>  $values */
    private function config(array $values): void
    {
        foreach ($values as $name => $value) {
            $this->legacyRows('config', [['name' => $name, 'value' => $value]]);
        }
    }

    /** @return array<string, Severity> key => severity of the type finding */
    private function findings(): array
    {
        $findings = [];

        foreach (app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none())->findings as $finding) {
            if ($finding->code === 'setting.not_its_type' && $finding->column !== null) {
                $findings[$finding->column] = $finding->severity;
            }
        }

        return $findings;
    }
}
