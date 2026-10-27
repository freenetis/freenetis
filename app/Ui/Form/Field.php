<?php

declare(strict_types=1);

namespace App\Ui\Form;

use App\Ui\Envelope\UiPayload;

/**
 * Jeden prvek formuláře.
 *
 * Pravidla si nenese sám — překládají se z `FormRequest`, který je
 * jediným zdrojem pravdy o validaci.
 */
class Field implements UiPayload
{
    private ?string $label = null;

    private mixed $value = null;

    private ?string $class = null;

    private ?string $help = null;

    /** @var array<array-key, mixed> */
    private array $options = [];

    /** @var array<string, mixed> Deklarativní konektory, které frontend umí. */
    private array $connectors = [];

    /** @var list<string> */
    private array $rules = [];

    /** @var list<string> */
    private array $matches = [];

    /** @var list<string> Pravidla, která neprošla, jako tokeny frontendu. */
    private array $failedRules = [];

    /** @var list<string> Hlášky k pravidlům, která token nemají. */
    private array $failureMessages = [];

    public function __construct(
        public readonly string $name,
        public readonly FieldType $type,
    ) {}

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function value(mixed $value): static
    {
        $this->value = $value;

        return $this;
    }

    /** Datum a čas se poznají třídou, vlastní typ nemají. */
    public function css(string $class): static
    {
        $this->class = $class;

        return $this;
    }

    public function help(string $help): static
    {
        $this->help = $help;

        return $this;
    }

    /** @param array<array-key, mixed> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    /** Pole se ukáže, jen když jiné má danou hodnotu. */
    public function visibleIf(string $field, mixed $equals): static
    {
        $this->connectors['visible_if'] = ['field' => $field, 'equals' => $equals];

        return $this;
    }

    /** Pole jde vyplnit, jen když jiné má danou hodnotu. */
    public function enabledIf(string $field, mixed $equals): static
    {
        $this->connectors['enabled_if'] = ['field' => $field, 'equals' => $equals];

        return $this;
    }

    /** Volby se dotahují ze serveru podle toho, co uživatel píše. */
    public function searchOptions(string $url, int $minimumInputLength = 2): static
    {
        $this->connectors['search_options'] = [
            'url' => $url,
            'minimum_input_length' => $minimumInputLength,
        ];

        return $this;
    }

    public function confirm(string $question): static
    {
        $this->connectors['confirm'] = $question;

        return $this;
    }

    /**
     * @param  list<string>  $rules
     * @param  list<string>  $matches
     */
    public function validatedBy(array $rules, array $matches): static
    {
        $this->rules = $rules;
        $this->matches = $matches;

        return $this;
    }

    /**
     * Pole, které neprošlo validací. Frontend ukáže hlášku, a když žádná
     * není, přeloží si token pravidla sám — jako u staré verze.
     *
     * @param  list<string>  $rules
     * @param  list<string>  $messages
     */
    public function invalid(array $rules, array $messages): static
    {
        $this->failedRules = $rules;
        $this->failureMessages = $messages;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        $data = [
            'type' => $this->type->value,
            'name' => $this->name,
            'label' => $this->label,
            'class' => $this->class,
            ...$this->connectors,
        ];

        if ($this->value !== null) {
            $data['value'] = $this->value;
        }

        if ($this->help !== null) {
            $data['help'] = $this->help;
        }

        if ($this->options !== []) {
            $data['options'] = $this->options;
        }

        return [
            'data' => $data,
            'rules' => $this->rules,
            'matches' => $this->matches,
            'errors' => $this->failedRules,
            'error_messages' => $this->failureMessages,
            'is_valid' => $this->failedRules === [] && $this->failureMessages === [],
        ];
    }
}
