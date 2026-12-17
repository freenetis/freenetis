<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

/**
 * It keeps widgets the user cannot see right now, so their choice holds when the module is switched back on.
 * Unknown or damaged entries are dropped on read: a layout is a convenience and must not break the dashboard.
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
