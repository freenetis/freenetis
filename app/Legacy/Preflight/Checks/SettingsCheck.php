<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Settings\SettingsConversion;
use App\Support\Settings\SettingCatalogue;
use InvalidArgumentException;

/**
 * A setting that does not fit its type.
 *
 * Legacy `config` is an untyped key/value table; the new catalogue knows
 * each key's type. What legacy reads as empty and what as a value is
 * known to `SettingsConversion`, which this check asks. What does not fit
 * the admin must decide: supply a value, or leave the key on its default.
 * A silent cast will not do: `'ano'` would turn into off and nobody
 * would learn of it.
 *
 * The finding carries only key and type, never the value: the key may be
 * a secret (`SettingType`), and the report is read, forwarded and stored.
 */
final readonly class SettingsCheck implements Check
{
    public const string CODE = 'setting.not_its_type';

    public function __construct(private SettingCatalogue $catalogue) {}

    public function findings(SchemaMap $map): iterable
    {
        if (! in_array(SettingsConversion::TABLE, $map->legacy->tables(), true)) {
            return;
        }

        $outside = 0;

        foreach ($this->values($map) as $name => $value) {
            if (! $this->catalogue->has($name)) {
                $outside++;

                continue;
            }

            if ($value === null || (SettingsConversion::isEmpty($value) && SettingsConversion::fallsBackToDefault($name))) {
                continue;
            }

            if (! $this->fits($name, $value)) {
                yield $this->notItsType($name);
            }
        }

        if ($outside > 0) {
            yield new Finding(
                'setting.left_behind',
                Severity::Info,
                'Nastavení, pro která nová verze místo nemá — patří zrušeným modulům nebo provoznímu stavu, který si vede jinak (`docs/settings/`).',
                SettingsConversion::TABLE,
                count: $outside,
            );
        }
    }

    /** Asks the conversion itself, so that check and conversion cannot measure differently. */
    private function fits(string $name, string $value): bool
    {
        try {
            SettingsConversion::convert($this->catalogue->get($name), $value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    private function notItsType(string $name): Finding
    {
        return new Finding(
            self::CODE,
            Severity::Blocker,
            sprintf('Nastavení `%s` má být typu `%s`, ale drží něco jiného.', $name, $this->catalogue->get($name)->type->value),
            SettingsConversion::TABLE,
            $name,
            1,
        );
    }

    /** @return array<string, ?string> */
    private function values(SchemaMap $map): array
    {
        $values = [];

        foreach ($map->legacy->connection()->select('SELECT `name`, `value` FROM `config`') as $row) {
            if (is_object($row) && is_string($row->name ?? null)) {
                $value = $row->value ?? null;
                $values[$row->name] = is_scalar($value) ? (string) $value : null;
            }
        }

        return SettingsConversion::decoded($values);
    }
}
