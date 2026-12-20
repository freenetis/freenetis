<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

use App\Http\Tables\Schema\Options;
use InvalidArgumentException;

/**
 * One field: its type, its rules and when it applies. The label and the help come from the form's translations.
 */
final class Field
{
    /** @var list<mixed> */
    private array $rules = [];

    /** @var list<array{rules: list<mixed>, when: When}> */
    private array $rulesWhen = [];

    /** @var list<array{value: int|string, label: string, tone?: string}>|null */
    private ?array $options = null;

    private int|Span|null $span = null;

    private mixed $default = null;

    private bool $stepper = false;

    private bool $readonly = false;

    private ?When $visibleWhen = null;

    private ?When $enabledWhen = null;

    private ?When $readonlyWhen = null;

    private ?When $revealWhen = null;

    private function __construct(public readonly string $name, public readonly FieldType $type) {}

    public static function text(string $name): self
    {
        return new self($name, FieldType::Text);
    }

    public static function number(string $name): self
    {
        return new self($name, FieldType::Number);
    }

    public static function textarea(string $name): self
    {
        return new self($name, FieldType::Textarea);
    }

    public static function select(string $name): self
    {
        return new self($name, FieldType::Select);
    }

    public static function checkbox(string $name): self
    {
        return (new self($name, FieldType::Checkbox))->default(false);
    }

    /** @param  list<mixed>  $rules  the field's only rules: the request adds none of its own */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /** @param  list<mixed>  $rules */
    public function rulesWhen(array $rules, When $when): self
    {
        $this->rulesWhen[] = ['rules' => $rules, 'when' => $when];

        return $this;
    }

    /** @param  class-string|array<int|string, string>  $source  an enum implementing `Labelled`, or `value => label` */
    public function options(string|array $source): self
    {
        $this->options = Options::from($source);

        return $this;
    }

    public function span(int|Span $span): self
    {
        if (is_int($span) && ($span < 1 || $span > 3)) {
            throw new InvalidArgumentException("A field spans 1 to 3 columns, not {$span}.");
        }

        $this->span = $span;

        return $this;
    }

    /** The value a new record starts with, and a locked field is saved with. */
    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /** Buttons beside a number that raise and lower it. */
    public function stepper(): self
    {
        $this->stepper = true;

        return $this;
    }

    public function readonly(): self
    {
        $this->readonly = true;

        return $this;
    }

    public function visibleWhen(When $when): self
    {
        $this->visibleWhen = $when;

        return $this;
    }

    public function enabledWhen(When $when): self
    {
        $this->enabledWhen = $when;

        return $this;
    }

    public function readonlyWhen(When $when): self
    {
        $this->readonlyWhen = $when;

        return $this;
    }

    public function revealWhen(When $when): self
    {
        $this->revealWhen = $when;

        return $this;
    }

    public function defaultValue(): mixed
    {
        return $this->default;
    }

    /** @param  array<array-key, mixed>  $values */
    public function isVisible(array $values): bool
    {
        return $this->visibleWhen?->holds($values) ?? true;
    }

    /**
     * Whether what was sent for the field is kept, the stored value staying otherwise.
     *
     * @param  array<array-key, mixed>  $values
     */
    public function takesInput(array $values): bool
    {
        if ($this->readonly || ($this->readonlyWhen?->holds($values) ?? false)) {
            return false;
        }

        return $this->enabledWhen?->holds($values) ?? true;
    }

    /**
     * The conditions that decide what the field holds: whether it is shown and whether it takes input.
     *
     * @return list<When>
     */
    public function holdingConditions(): array
    {
        return array_values(array_filter([$this->visibleWhen, $this->enabledWhen, $this->readonlyWhen]));
    }

    /**
     * Every rule the field can carry, those of `rulesWhen` included.
     *
     * @return list<mixed>
     */
    public function declaredRules(): array
    {
        return [...$this->rules, ...array_merge(...array_map(static fn (array $conditional): array => $conditional['rules'], $this->rulesWhen))];
    }

    /** @return list<When> */
    public function conditions(): array
    {
        return [
            ...$this->holdingConditions(),
            ...array_filter([$this->revealWhen]),
            ...array_map(static fn (array $conditional): When => $conditional['when'], $this->rulesWhen),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<mixed>
     */
    public function rulesFor(array $values): array
    {
        $rules = $this->rules;

        foreach ($this->rulesWhen as $conditional) {
            if ($conditional['when']->holds($values)) {
                $rules = [...$rules, ...$conditional['rules']];
            }
        }

        return $rules;
    }

    /**
     * @param  int<1, 3>  $columns  of the group the field stands in
     * @return array<string, mixed>
     */
    public function toMeta(string $label, ?string $help, int $columns): array
    {
        $span = $this->span ?? ($this->type === FieldType::Textarea ? Span::Full : 1);

        if (is_int($span) && $span > $columns) {
            throw new InvalidArgumentException("Field {$this->name} spans {$span} of {$columns} columns.");
        }

        return array_filter([
            'name' => $this->name,
            'type' => $this->type->value,
            'label' => $label,
            'help' => $help,
            'span' => $span instanceof Span ? $span->value : $span,
            ...RuleDescription::of($this->rules, $this->counted()),
            'stepper' => $this->stepper ?: null,
            'options' => $this->options,
            'readonly' => $this->readonly ?: null,
            'visible_if' => $this->visibleWhen?->toMeta(),
            'enabled_if' => $this->enabledWhen?->toMeta(),
            'readonly_if' => $this->readonlyWhen?->toMeta(),
            'reveal_if' => $this->revealWhen?->toMeta(),
            'rules_if' => $this->rulesWhen === [] ? null : array_map(
                fn (array $conditional): array => [
                    'when' => $conditional['when']->toMeta(),
                    ...RuleDescription::of($conditional['rules'], $this->counted(), alwaysRequired: false),
                ],
                $this->rulesWhen,
            ),
        ], static fn (mixed $value): bool => $value !== null);
    }

    /** Whether min and max count characters: Laravel reads them as a number once a numeric rule stands. */
    private function counted(): bool
    {
        $numeric = array_any(
            $this->declaredRules(),
            static fn (mixed $rule): bool => in_array($rule, ['numeric', 'integer', 'decimal'], true) || (is_string($rule) && str_starts_with($rule, 'decimal:')),
        );

        return $this->type->isTextual() && ! $numeric;
    }
}
