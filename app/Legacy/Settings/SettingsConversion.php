<?php

declare(strict_types=1);

namespace App\Legacy\Settings;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\StepResult;
use App\Legacy\Schema\LegacySchema;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\Settings;
use App\Support\Settings\SettingType;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Nastavení staré verze do typované tabulky (F2b.8, 5.5).
 *
 * Stará verze drží `config` jako k/v tabulku, kde je všechno text a typ se
 * nehlídá. Nová má katalog (`docs/settings/`, 154 klíčů): typ, výchozí
 * hodnotu a jestli je klíč tajemství. V `settings` proto stojí jen to, co
 * instalace doopravdy nastavila — co tam není, platí z katalogu.
 *
 * **Nese se uložený text, i když je prázdný.** `Settings::init()` natáhne
 * celou tabulku do cache (`libraries/Settings.php:332`) a `get()` do té
 * cache sahá **dřív** než na `!empty($value) ? $value : $default`
 * (`:357`, `:376`). Klíč, který v `config` řádek má, se tedy čte přesně
 * tak, jak je uložený — `''` i `'0'`. Vypnutý přepínač proto musí přijít
 * vypnutý: `Settings::set($key, 0)` je ve staré verzi způsob, jak se modul
 * vypíná (`controllers/settings.php:196`), a nechat ho dojít na výchozí
 * hodnotu by moduly nad penězi a osobními údaji zapnulo zpátky.
 *
 * **Výjimka jsou klíče s `pass` v názvu.** Ty `Config_Model::get_all_values()`
 * do cache nebere (`models/config.php:62`, `name not like '%pass%'`), takže
 * se u nich na `!empty()` dojde — a prázdné heslo tam doopravdy znamená
 * výchozí hodnotu.
 *
 * **Prázdný přepínač je nepravda.** `get()` vrátí `''`, což každé čtení
 * bere jako vypnuto; `monitoring_notification` je v produkci prázdné, takže
 * se monitorovací e-maily dnes neposílají a po převodu se posílat nezačnou.
 *
 * **Klíč mimo katalog se nepřevádí** — patří modulu, který se ruší, nebo
 * provoznímu stavu, který si nová verze vede jinak (`docs/settings/rules.py`).
 * Protokol je spočítá, aby se na to nepřišlo až za provozu.
 *
 * **Zapisuje se typovaným setterem, ne vložkou do tabulky.** Tajemství
 * (hesla, tokeny) leží v `settings` zašifrovaná a čtení je dešifruje;
 * jediná hodnota uložená v čistém textu by `Settings::load()` shodila
 * výjimkou, a tím pádem čtení **všech** nastavení.
 */
final readonly class SettingsConversion
{
    public const string STEP = '@settings';

    public const string TABLE = 'config';

    public function __construct(private SettingCatalogue $catalogue, private Settings $settings) {}

    /** Hodnota, kterou PHP nad textem vidí jako prázdnou: `''` a `'0'`. */
    public static function isEmpty(string $value): bool
    {
        return $value === '' || $value === '0';
    }

    /**
     * Klíč, u kterého stará verze při prázdné hodnotě opravdu čte výchozí:
     * do cache se nedostane (`models/config.php:62`), takže `get()` jde na
     * `!empty($value) ? $value : $default`.
     */
    public static function fallsBackToDefault(string $name): bool
    {
        return str_contains($name, 'pass');
    }

    /**
     * Uložený text jako hodnota svého typu. Prázdný přepínač je nepravda:
     * `get()` vrátí `''` a každé čtení ho bere jako vypnuto.
     */
    public static function convert(SettingDefinition $definition, string $value): bool|int|string
    {
        return $definition->type === SettingType::Bool && $value === ''
            ? false
            : $definition->type->fromStorage($value);
    }

    /** @param  array<string, string>  $decided  hodnoty doplněné rozhodnutím správce */
    public function run(array $decided = []): StepResult
    {
        $started = microtime(true);
        $this->refuseIfSettingsExist();

        $values = $this->legacy();
        [$written, $changes] = $this->write($values, $decided);

        return new StepResult(self::STEP, count($values), $written, $changes, microtime(true) - $started);
    }

    /**
     * @param  array<string, ?string>  $values
     * @param  array<string, string>  $decided
     * @return array{int, array<string, int>} kolik se zapsalo a co se nepřeneslo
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
     * Co se s jedním klíčem stalo.
     *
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
            // Nález `setting.not_its_type` s rozhodnutím `keep`: hodnota se
            // nepřevede a platí výchozí. Bez rozhodnutí by import nezačal.
            return 'kept';
        }

        $this->settings->set($name, $typed);

        return 'written';
    }

    /**
     * Hodnota, kterou doplnil správce. Rozhodnutí, které se neprovede, je
     * horší než žádné, takže když se do typu nevejde, převod se zastaví
     * a řekne u kterého klíče — hodnotu nevypisuje, klíč může být
     * tajemství. Pravidlo o prázdné hodnotě se na ni nevztahuje: tohle
     * správce napsal, není to pozůstatek ve staré tabulce.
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
     * Nastavení nahrává jen do instalace, která žádné nemá — jinak by se
     * k převedeným přimíchala ta, která si mezitím někdo nastavil.
     */
    private function refuseIfSettingsExist(): void
    {
        if (DB::table('settings')->exists()) {
            throw new ImportFailure('Cílová databáze už má nastavení. Převod nahrává jen do instalace, kde žádné není.');
        }
    }

    /** @return array<string, ?string> klíč => hodnota ve staré `config` */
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
