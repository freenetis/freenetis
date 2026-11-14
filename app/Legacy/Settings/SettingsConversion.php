<?php

declare(strict_types=1);

namespace App\Legacy\Settings;

use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\StepResult;
use App\Legacy\Schema\LegacySchema;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Nastavení staré verze do typované tabulky (F2b.8, 5.5).
 *
 * Stará verze drží `config` jako k/v tabulku, kde je všechno text a typ se
 * nehlídá. Nová má katalog (`docs/settings/`, 155 klíčů): typ, výchozí
 * hodnotu a jestli je klíč tajemství. V `settings` proto stojí jen to, co
 * instalace doopravdy nastavila — co tam není, platí z katalogu.
 *
 * **Prázdná hodnota znamená výchozí.** Stará verze čte
 * `!empty($value) ? $value : $default` (`libraries/Settings.php:376`),
 * a `empty('0')` je v PHP pravda — takže `''`, `NULL` i `'0'` znamenají, že
 * instalace jela na výchozí hodnotě z kódu. Katalog je z téhož kódu, takže
 * se takový klíč nepřenáší a chová se stejně. Zapsat `false` tam, kde stará
 * verze čte `true`, by chování změnilo: u `monitoring_notification` (v
 * produkci prázdné, výchozí zapnuto) by to rozeslalo e-maily, které dosud
 * nikdo neposílal.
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

    /**
     * Hodnota, kterou stará verze přečte jako prázdnou — tedy instalace
     * jela na výchozí hodnotě z kódu. Je to `empty()` nad textem: prázdný
     * řetězec a `'0'`. Chybějící klíč a `NULL` jsou vlastní případ a řeší
     * se u volání.
     */
    public static function isEmpty(string $value): bool
    {
        return $value === '' || $value === '0';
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
        $written = 0;
        $onDefault = 0;
        $outside = 0;
        $kept = 0;

        foreach ($values as $name => $value) {
            $value = $decided[$name] ?? $value;

            if (! $this->catalogue->has($name)) {
                $outside++;

                continue;
            }

            if ($value === null || self::isEmpty($value)) {
                $onDefault++;

                continue;
            }

            try {
                $this->settings->set($name, $this->catalogue->get($name)->type->fromStorage($value));
                $written++;
            } catch (InvalidArgumentException) {
                // Rozhodnutí `keep`: hodnota se nepřevede a platí výchozí.
                $kept++;
            }
        }

        return [$written, array_filter([
            'settings.on the default (empty in config)' => $onDefault,
            'settings.on the default (not its type)' => $kept,
            'settings.outside the catalogue' => $outside,
        ])];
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
