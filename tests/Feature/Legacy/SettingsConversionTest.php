<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\Step;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Report;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Settings\SettingsConversion;
use App\Support\Settings\Settings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use Tests\Support\LegacyTestDatabase;
use Tests\TestCase;

/**
 * Nastavení staré verze do typované tabulky (F2b.8, 5.5).
 *
 * Stará `config` je text bez typů a **prázdnou hodnotu čte jako výchozí**;
 * převod proto nesmí zapsat to, co je uloženo, ale to, co stará instalace
 * doopravdy používala.
 */
class SettingsConversionTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase;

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

    /**
     * Vypnutý přepínač přijde vypnutý.
     *
     * `Settings::init()` natáhne celou tabulku do cache a `get()` do ní sahá
     * dřív než na `!empty($value) ? $value : $default`, takže klíč, který
     * řádek má, se čte tak, jak je uložený. `'0'` je přitom způsob, jakým
     * stará verze modul vypíná (`controllers/settings.php:196`), a prázdno
     * čte každé čtení jako vypnuto. Nechat obojí dojít na výchozí hodnotu
     * by moduly zapnulo zpátky.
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
     * U hesla prázdno výchozí hodnotu opravdu znamená.
     *
     * Klíče s `pass` v názvu `Config_Model::get_all_values()` do cache
     * nebere (`models/config.php:62`), takže se u nich na `!empty()` dojde.
     */
    public function test_an_empty_password_stays_on_its_default(): void
    {
        $this->config(['email_password' => '']);

        $result = app(SettingsConversion::class)->run();

        $this->assertSame(0, DB::table('settings')->count());
        $this->assertSame(1, $result->changes['settings.on the default (empty password)'] ?? null);
    }

    /** Tajemství leží v tabulce zašifrované; v čistém textu by shodilo čtení všech nastavení. */
    public function test_a_secret_is_stored_encrypted_and_reads_back(): void
    {
        $this->config(['email_password' => 'tajne-heslo']);

        app(SettingsConversion::class)->run();

        $this->assertNotSame('tajne-heslo', DB::table('settings')->where('name', 'email_password')->value('value'));
        $this->assertSame('tajne-heslo', app(Settings::class)->string('email_password'));
    }

    /** Klíč zrušeného modulu se nepřevádí, ale spočítá. */
    public function test_a_key_outside_the_catalogue_is_counted_not_converted(): void
    {
        $this->config(['imap_enabled' => '1', 'phone_invoices_enabled' => '1']);

        $result = app(SettingsConversion::class)->run();

        $this->assertSame(0, DB::table('settings')->count());
        // Tři: ještě `db_schema_version`, který zapsal `legacySchemaVersion()`
        // a který katalog taky nezná — verzi schématu si nová verze vede
        // v `migrations`.
        $this->assertSame(3, $result->changes['settings.outside the catalogue'] ?? null);
    }

    /** Hodnota, kterou typ nepřijme, je blokující nález — přetypovat ji potichu nejde. */
    public function test_a_value_that_is_not_its_type_blocks(): void
    {
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $findings = $this->findings();

        $this->assertArrayHasKey('allowed_subnets_default_count', $findings);
        $this->assertSame(Severity::Blocker, $findings['allowed_subnets_default_count']);
    }

    /** Nález nenese hodnotu: klíč může být tajemství. */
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

    /** Rozhodnutí `keep` ponechá výchozí hodnotu, `set-value` zapíše doplněnou. */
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

    /** Nahrává se jen do instalace, která nastavení nemá. */
    public function test_a_target_that_already_has_settings_is_refused(): void
    {
        $this->config(['address_ranges' => '10.0.0.0/8']);
        app(Settings::class)->set('address_ranges', '192.168.0.0/16');

        $this->expectException(ImportFailure::class);
        $this->expectExceptionMessage('už má nastavení');

        app(SettingsConversion::class)->run();
    }

    /** Krok je v plánu, jen když stará instalace `config` má. */
    public function test_the_step_runs_when_the_old_installation_has_a_config_table(): void
    {
        $this->config(['address_ranges' => '']);

        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertContains(SettingsConversion::STEP, $steps);
    }

    /** Rozhodnutí, které se neprovede, je horší než žádné — převod se zastaví. */
    public function test_a_decided_value_that_does_not_fit_stops_the_conversion(): void
    {
        $this->config(['allowed_subnets_default_count' => 'tři']);

        $this->expectException(ImportFailure::class);
        $this->expectExceptionMessage('allowed_subnets_default_count');

        app(SettingsConversion::class)->run(['allowed_subnets_default_count' => 'čtyři']);
    }

    /** Rozhodnutí správce se vezme, i když vypadá jako prázdná hodnota. */
    public function test_a_decided_zero_is_the_value_not_a_fallback(): void
    {
        $this->config(['monitoring_notification' => 'ano']);

        app(SettingsConversion::class)->run(['monitoring_notification' => '0']);

        $this->assertFalse(app(Settings::class)->bool('monitoring_notification'));
    }

    /**
     * Rozhodnutí dojde od souboru až do nastavení.
     *
     * `run($decided)` testuje parametr; tohle testuje cestu
     * `resolutions.json` → preflight → `Importer::settingValues()` → krok.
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

        // `run()` výslovně: `PendingCommand` se jinak spustí až v destruktoru,
        // tedy po asertacích pod ním.
        $this->assertSame(0, $pending->run());
        $this->assertSame(9, app(Settings::class)->int('allowed_subnets_default_count'));
    }

    /**
     * `keep` znamená výchozí hodnotu, i kdyby u něj v souboru hodnota
     * zůstala — provést se má rozhodnutá akce, ne co je po ruce.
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

    /** Instalace, která `config` nemá, ten krok v plánu nemá. */
    public function test_the_step_stays_out_of_the_plan_without_the_old_config_table(): void
    {
        DB::connection('legacy')->statement('DROP TABLE config');

        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertNotContains(SettingsConversion::STEP, $steps);
    }

    /** Kolik nastavení nová verze nepřebírá, se musí dozvědět správce, ne jen protokol. */
    public function test_preflight_counts_the_keys_outside_the_catalogue(): void
    {
        $this->config(['imap_enabled' => '1', 'phone_invoices_enabled' => '1']);

        $counts = [];

        foreach (app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none())->findings as $finding) {
            if ($finding->code === 'setting.left_behind') {
                $counts[] = $finding->count;
            }
        }

        // Tři: ještě `db_schema_version`, který katalog nezná.
        $this->assertSame([3], $counts);
    }

    /** @param  array<string, ?string>  $values */
    private function config(array $values): void
    {
        foreach ($values as $name => $value) {
            $this->legacyRows('config', [['name' => $name, 'value' => $value]]);
        }
    }

    /** @return array<string, Severity> klíč => závažnost nálezu o typu */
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
