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

    /** @var list<Field> */
    private array $fields = [];

    private ?When $visibleWhen = null;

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

        return $this->visibleWhen instanceof When ? [...$meta, 'visible_if' => $this->visibleWhen->toMeta()] : $meta;
    }
}
