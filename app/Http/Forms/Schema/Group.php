<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

use InvalidArgumentException;

/** Fields under one heading, laid out in one to three columns. */
final class Group
{
    /** @var int<1, 3> */
    private int $columns = 2;

    private bool $collapsed = false;

    private ?string $label = null;

    /** @var list<Field> */
    private array $fields = [];

    /** @var list<array{tone: string, text: string}> */
    private array $notices = [];

    private ?When $visibleWhen = null;

    /** @var array{uri: string, label: string, fills: array<string, string>, visible_if?: array<string, mixed>}|null */
    private ?array $lookup = null;

    /** @var array{label: string, fields: array<string, string>, visible_if?: array<string, mixed>}|null */
    private ?array $swap = null;

    private function __construct(public readonly string $name) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function columns(int $columns): self
    {
        if ($columns < 1 || $columns > 3) {
            throw new InvalidArgumentException("A group has 1 to 3 columns, not {$columns}.");
        }

        $this->columns = $columns;

        return $this;
    }

    public function collapsed(): self
    {
        $this->collapsed = true;

        return $this;
    }

    /** The heading where the form's translations do not know it: a group repeated for each of several records. */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function ownLabel(): ?string
    {
        return $this->label;
    }

    /**
     * What the reader should not miss before they save, in a box of its own above the fields.
     *
     * @param  'danger'|'info'|'success'|'warning'  $tone
     */
    public function notice(string $text, string $tone = 'warning'): self
    {
        $this->notices[] = ['tone' => $tone, 'text' => $text];

        return $this;
    }

    public function fields(Field ...$fields): self
    {
        $this->fields = array_values($fields);

        return $this;
    }

    /** Applies to every field of the group. */
    public function visibleWhen(When $when): self
    {
        $this->visibleWhen = $when;

        return $this;
    }

    /**
     * A search above the fields that fills several of them at once: `GET {uri}?search=` answers what was found, each
     * with the values it brings.
     *
     * @param  array<string, string>  $fills  key of a found value => the field it goes to
     */
    public function lookup(string $uri, string $label, array $fills, ?When $when = null): self
    {
        $this->lookup = ['uri' => $uri, 'label' => $label, 'fills' => $fills, ...$when instanceof When ? ['visible_if' => $when->toMeta()] : []];

        return $this;
    }

    /**
     * A button that exchanges the values of pairs of fields.
     *
     * @param  array<string, string>  $fields
     */
    public function swap(string $label, array $fields, ?When $when = null): self
    {
        $this->swap = ['label' => $label, 'fields' => $fields, ...$when instanceof When ? ['visible_if' => $when->toMeta()] : []];

        return $this;
    }

    /**
     * The fields the lookup and the swap write to.
     *
     * @return list<string>
     */
    public function written(): array
    {
        return array_values([
            ...$this->lookup['fills'] ?? [],
            ...$this->swap === null ? [] : [...array_keys($this->swap['fields']), ...array_values($this->swap['fields'])],
        ]);
    }

    /** @return list<Field> */
    public function fieldList(): array
    {
        return $this->fields;
    }

    public function condition(): ?When
    {
        return $this->visibleWhen;
    }

    /** @param  array<array-key, mixed>  $values */
    public function isVisible(array $values): bool
    {
        return $this->visibleWhen?->holds($values) ?? true;
    }

    /**
     * @param  callable(Field): array{string, string|null}  $texts  the label and help of a field
     * @return array<string, mixed>
     */
    public function toMeta(string $label, ?string $description, callable $texts): array
    {
        $meta = [
            'name' => $this->name,
            'label' => $label,
            'description' => $description,
            'columns' => $this->columns,
            'collapsed' => $this->collapsed,
            'fields' => array_map(function (Field $field) use ($texts): array {
                [$label, $help] = $texts($field);

                return $field->toMeta($label, $help, $this->columns);
            }, $this->fields),
        ];

        return [...$meta, ...array_filter([
            'visible_if' => $this->visibleWhen?->toMeta(),
            'lookup' => $this->lookup,
            'swap' => $this->swap,
            'notices' => $this->notices === [] ? null : $this->notices,
        ], static fn (?array $value): bool => $value !== null)];
    }
}
