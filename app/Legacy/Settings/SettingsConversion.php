<?php

declare(strict_types=1);

namespace App\Legacy\Settings;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\StepResult;
use App\Legacy\Schema\EscapedText;
use App\Legacy\Schema\LegacySchema;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\Settings;
use App\Support\Settings\SettingType;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Converts legacy settings into the typed `settings` table.
 *
 * Legacy `config` is a key/value table of untyped text; the new catalogue
 * (`docs/settings/`, 153 keys) knows the type, the default and whether
 * the key is a secret. `settings` holds only what the installation really
 * set; anything else comes from the catalogue.
 *
 * The stored text is carried even when empty. `Settings::init()` loads
 * the whole table into a cache (`libraries/Settings.php`) and `get()`
 * reads that cache before it reaches `!empty($value) ? $value : $default`,
 * so a key with a row in `config` reads exactly as stored, `''` and `'0'`
 * included. A switched-off toggle must arrive switched off:
 * `Settings::set($key, 0)` is how legacy turns a module off
 * (`controllers/settings.php`), and falling back to the default would
 * turn modules over money and personal data back on.
 *
 * Keys with `pass` in the name are the exception:
 * `Config_Model::get_all_values()` keeps them out of the cache
 * (`models/config.php`, `name not like '%pass%'`), so they do reach
 * `!empty()` and an empty password really means the default.
 *
 * An empty toggle is false: `get()` returns `''`, which every reader
 * takes as off. `monitoring_notification` is empty in production, so
 * monitoring e-mails are not sent today and must not start after the
 * conversion.
 *
 * A key outside the catalogue is not converted: it belongs to a dropped
 * module or to operational state the new version keeps differently
 * (`docs/settings/rules.py`). The protocol counts them.
 *
 * Five of the settings forms escaped what they stored; their texts are
 * decoded first (`EscapedText`).
 *
 * Values are written by the typed setter, not inserted: secrets lie
 * encrypted in `settings`, and a single plain-text value would make
 * `Settings::load()` throw and with it the reading of all settings.
 */
final readonly class SettingsConversion
{
    public const string STEP = '@settings';

    public const string TABLE = 'config';

    public function __construct(private SettingCatalogue $catalogue, private Settings $settings) {}

    /** A value PHP sees as empty over text: `''` and `'0'`. */
    public static function isEmpty(string $value): bool
    {
        return $value === '' || $value === '0';
    }

    /**
     * A key legacy really reads as its default when empty: it never enters
     * the cache (`models/config.php`), so `get()` reaches
     * `!empty($value) ? $value : $default`.
     */
    public static function fallsBackToDefault(string $name): bool
    {
        return str_contains($name, 'pass');
    }

    /**
     * An empty toggle is false: legacy `get()` returns `''` and every reader
     * takes it as off.
     */
    public static function convert(SettingDefinition $definition, string $value): bool|int|string
    {
        return $definition->type === SettingType::Bool && $value === ''
            ? false
            : $definition->type->fromStorage($value);
    }

    /**
     * @param  array<string, ?string>  $values  key => value as `config` holds it
     * @return array<string, ?string>
     */
    public static function decoded(array $values): array
    {
        $decoded = [];

        foreach ($values as $name => $value) {
            $decoded[$name] = $value === null ? null : EscapedText::setting($name, $value);
        }

        return $decoded;
    }

    /** @param  array<string, string>  $decided  values supplied by the admin's decision */
    public function run(array $decided = []): StepResult
    {
        $started = microtime(true);
        $this->refuseIfSettingsExist();

        $stored = $this->legacy();
        $values = self::decoded($stored);
        [$written, $changes] = $this->write($values, $decided);
        $unescaped = count(array_diff_assoc($values, $stored));

        return new StepResult(self::STEP, count($values), $written, $unescaped === 0 ? $changes : [...$changes, 'settings.escaped for HTML (unescape-all)' => $unescaped], microtime(true) - $started);
    }

    /**
     * @param  array<string, ?string>  $values
     * @param  array<string, string>  $decided
     * @return array{int, array<string, int>} how many were written, and what was not carried over
     */
    private function write(array $values, array $decided): array
    {
        $counts = ['written' => 0, 'onDefault' => 0, 'outside' => 0, 'kept' => 0];

        foreach ($values as $name => $value) {
            $counts[$this->one($name, $value, $decided)]++;
        }

        return [$counts['written'], array_filter([
            'settings.on the default (empty password)' => $counts['onDefault'],
            'settings.on the default (not its type)' => $counts['kept'],
            'settings.outside the catalogue' => $counts['outside'],
        ])];
    }

    /**
     * @param  array<string, string>  $decided
     * @return 'written'|'onDefault'|'outside'|'kept'
     */
    private function one(string $name, ?string $value, array $decided): string
    {
        if (! $this->catalogue->has($name)) {
            return 'outside';
        }

        $definition = $this->catalogue->get($name);

        if (isset($decided[$name])) {
            $this->settings->set($name, $this->decided($definition, $decided[$name]));

            return 'written';
        }

        if ($value === null || (self::isEmpty($value) && self::fallsBackToDefault($name))) {
            return 'onDefault';
        }

        try {
            $typed = self::convert($definition, $value);
        } catch (InvalidArgumentException) {
            // Finding `setting.not_its_type` decided as `keep`: the default holds.
            // Without a decision the import would not have started.
            return 'kept';
        }

        $this->settings->set($name, $typed);

        return 'written';
    }

    /**
     * A value the admin supplied that does not fit the type stops the
     * conversion and names the key, never the value: the key may be a secret.
     * The empty-value rule does not apply, since the admin wrote this value.
     */
    private function decided(SettingDefinition $definition, string $value): bool|int|string
    {
        try {
            return self::convert($definition, $value);
        } catch (InvalidArgumentException $wrongType) {
            throw new ImportFailure("Rozhodnutí u nastavení `{$definition->key}` nejde provést: hodnota není typu `{$definition->type->value}`.", 0, $wrongType);
        }
    }

    /**
     * Loads only into an installation without settings; otherwise the
     * converted ones would mix with those somebody set meanwhile.
     */
    private function refuseIfSettingsExist(): void
    {
        if (DB::table('settings')->exists()) {
            throw new ImportFailure('Cílová databáze už má nastavení. Převod nahrává jen do instalace, kde žádné není.');
        }
    }

    /** @return array<string, ?string> key => value in the legacy `config` */
    private function legacy(): array
    {
        $values = [];

        foreach (DB::connection(LegacySchema::CONNECTION)->select('SELECT `name`, `value` FROM `config`') as $row) {
            if (! is_object($row) || ! is_string($row->name ?? null)) {
                throw new ImportFailure('Stará tabulka `config` nedrží jméno nastavení jako text.');
            }

            $value = $row->value ?? null;
            $values[$row->name] = is_scalar($value) ? (string) $value : null;
        }

        return $values;
    }
}
