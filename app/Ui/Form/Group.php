<?php

declare(strict_types=1);

namespace App\Ui\Form;

use App\Ui\Envelope\UiPayload;

/** Oddíl formuláře s vlastním nadpisem. */
final class Group implements UiPayload
{
    /** @var list<Field> */
    private array $fields = [];

    public function __construct(private readonly string $label) {}

    public function add(Field $field): Field
    {
        $this->fields[] = $field;

        return $field;
    }

    /** @return list<Field> */
    public function fields(): array
    {
        return $this->fields;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            'data' => ['type' => FieldType::Group->value, 'label' => $this->label, 'class' => null],
            'rules' => [],
            'matches' => [],
            'errors' => [],
            'error_messages' => [],
            'is_valid' => true,
            'children' => array_map(static fn (Field $f): array => $f->toUiArray(), $this->fields),
        ];
    }
}
