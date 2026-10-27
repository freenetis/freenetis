<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

/**
 * Co si uživatel na úvodní stránce nastavil: pořadí widgetů a které skryl.
 *
 * Nese i widgety, které uživatel zrovna nevidí — když se modul znovu
 * zapne, jeho volba platí dál. Neznámé nebo poškozené položky se při
 * čtení zahodí: rozložení je pohodlí, ne data, a kvůli němu nesmí úvodní
 * stránka spadnout.
 */
final readonly class DashboardLayout
{
    public const int VERSION = 1;

    /** @param  list<array{id: string, hidden: bool}>  $widgets */
    public function __construct(public array $widgets) {}

    public static function empty(): self
    {
        return new self([]);
    }

    /** @param  array<mixed>  $stored */
    public static function fromArray(array $stored): self
    {
        $widgets = [];
        $seen = [];

        foreach (is_array($stored['widgets'] ?? null) ? $stored['widgets'] : [] as $entry) {
            $id = is_array($entry) ? ($entry['id'] ?? null) : null;

            if (is_string($id) && ! isset($seen[$id])) {
                $seen[$id] = true;
                $widgets[] = ['id' => $id, 'hidden' => ($entry['hidden'] ?? false) === true];
            }
        }

        return new self($widgets);
    }

    /** @return array{v: int, widgets: list<array{id: string, hidden: bool}>} */
    public function toArray(): array
    {
        return ['v' => self::VERSION, 'widgets' => $this->widgets];
    }

    public function position(string $id): ?int
    {
        $position = array_search($id, array_column($this->widgets, 'id'), true);

        return is_int($position) ? $position : null;
    }

    public function hides(string $id): bool
    {
        $position = $this->position($id);

        return $position !== null && $this->widgets[$position]['hidden'];
    }
}
