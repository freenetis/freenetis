<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Decision;
use App\Legacy\Preflight\Finding;
use App\Legacy\Resolutions;
use App\Legacy\Schema\TargetColumn;
use App\Legacy\Schema\TargetSchema;

use function Laravel\Prompts\note;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Otázka průvodce k jednomu blokujícímu nálezu. Ukáže, co nález znamená,
 * kolik řádků postihuje a pár jejich id (obsah řádků nikdy — 5.8), a nabídne
 * jen akce, které dávají smysl.
 */
final readonly class DecisionPrompt
{
    public function __construct(private TargetSchema $target) {}

    /** @return Decision|null null = rozhodne později, nebo nechá dřívější rozhodnutí */
    public function ask(Finding $finding, string $position, ?Decision $current = null): ?Decision
    {
        $column = $this->target->column($finding->table, $finding->column);

        // U složeného klíče nese nález sloupců víc (`a,b`) a jako jedno
        // jméno se v cíli nenajde žádný; vyprázdnit jde jen to, co prázdné
        // smí být, takže se ptáme na všechny.
        $columns = array_map(
            fn (string $name): ?TargetColumn => $this->target->column($finding->table, $name),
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

        $value = $action === Resolutions::SET_VALUE ? $this->value($column, $current?->value) : null;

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

    private function value(?TargetColumn $column, ?string $current): string
    {
        return text(
            label: 'Jakou hodnotu doplnit?',
            default: $current ?? '',
            required: true,
            validate: fn (string $value): ?string => ! $column instanceof TargetColumn || $this->target->accepts($column, $value)
                ? null
                : "Sloupec {$column->name} ({$column->type}) tuhle hodnotu nepřijme.",
            hint: $column instanceof TargetColumn ? "Typ sloupce: {$column->type}" : '',
        );
    }
}
