<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Decision;
use App\Legacy\Preflight\Checks\SettingsCheck;
use App\Legacy\Preflight\Finding;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\TargetColumn;
use App\Legacy\Settings\SettingsConversion;
use App\Support\Settings\SettingCatalogue;
use InvalidArgumentException;

use function Laravel\Prompts\note;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * The wizard's question on one blocking finding: what it means, how many
 * rows it affects and a few of their ids, never row content.
 */
final readonly class DecisionPrompt
{
    public function __construct(private SchemaMap $map, private SettingCatalogue $catalogue) {}

    /** @return Decision|null null means decide later, or keep the earlier decision */
    public function ask(Finding $finding, string $position, ?Decision $current = null): ?Decision
    {
        $column = $this->map->targetColumn($finding->table, $finding->column);

        // A composite-key finding names several columns (`a,b`), which match
        // no single target column; only what may be empty can be emptied, so
        // all of them are asked.
        $columns = array_map(
            fn (string $name): ?TargetColumn => $this->map->targetColumn($finding->table, $name),
            $finding->columns(),
        );

        note($this->describe($finding, $position));

        $action = (string) select(
            label: 'Co s tím má převod udělat?',
            options: Choices::for($finding, $columns, $current instanceof Decision),
            default: $current?->action,
            scroll: 10,
        );

        if ($action === Choices::LATER) {
            return null;
        }

        $value = match (true) {
            $action !== Resolutions::SET_VALUE => null,
            $finding->code === SettingsCheck::CODE => $this->settingValue($finding, $current?->value),
            default => $this->value($column, $current?->value),
        };

        return Decision::about($finding, $action, $value);
    }

    private function describe(Finding $finding, string $position): string
    {
        $lines = [
            "{$position}  {$finding->place()} — ".number_format($finding->count, 0, ',', ' ').' řádků',
            $finding->message,
        ];

        if ($finding->sample !== []) {
            $lines[] = 'Ukázka id: '.implode(', ', $finding->sample);
        }

        return implode(PHP_EOL, $lines);
    }

    /**
     * A setting has no target column to ask: `config` is not in the target.
     * The catalogue knows the type, and a value it rejects would otherwise
     * stop the conversion only in the last import step.
     */
    private function settingValue(Finding $finding, ?string $current): string
    {
        $definition = $this->catalogue->get((string) $finding->column);

        return text(
            label: 'Jakou hodnotu doplnit?',
            default: $current ?? '',
            required: true,
            validate: static function (string $value) use ($definition): ?string {
                try {
                    SettingsConversion::convert($definition, $value);

                    return null;
                } catch (InvalidArgumentException) {
                    return "Nastavení {$definition->key} je typu {$definition->type->value}; tuhle hodnotu nevezme.";
                }
            },
            hint: "Typ nastavení: {$definition->type->value}",
        );
    }

    private function value(?TargetColumn $column, ?string $current): string
    {
        return text(
            label: 'Jakou hodnotu doplnit?',
            default: $current ?? '',
            required: true,
            validate: fn (string $value): ?string => ! $column instanceof TargetColumn || $this->map->target->accepts($column, $value)
                ? null
                : "Sloupec {$column->name} ({$column->type}) tuhle hodnotu nepřijme.",
            hint: $column instanceof TargetColumn ? "Typ sloupce: {$column->type}" : '',
        );
    }
}
