<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

use App\Domain\Addresses\CountryName;
use App\Domain\Contacts\NationalNumbers;
use App\Http\Tables\Schema\Options;
use App\Models\Country;
use Illuminate\Database\Eloquent\Model;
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

    /** @var list<array{value: int|string, label: string, tone?: string, country?: string, phone?: array{code: string, trunk: string|null, pattern: string}}>|null */
    private ?array $options = null;

    private int|Span|null $span = null;

    private mixed $default = null;

    private bool $stepper = false;

    private bool $withoutSpaces = false;

    private bool $readonly = false;

    private ?string $searchedVia = null;

    private ?string $createdVia = null;

    /** @var array<string, string> */
    private array $searchedWith = [];

    /** @var list<array{value: int|string, label: string, tone?: string}> */
    private array $selected = [];

    /** @var array{uri: string, params: array<string, string>}|null */
    private ?array $derivedFrom = null;

    /** @var array{uri: string, label: string, params: array<string, string>, any_of: list<list<string>>, fills: array<string, string>}|null */
    private ?array $filledFrom = null;

    private ?string $dialledBy = null;

    private ?int $strength = null;

    /** @var array{mixed}|null */
    private ?array $stored = null;

    private ?string $texts = null;

    private ?string $help = null;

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
        return new self($name, FieldType::Checkbox)->default(false);
    }

    /** A day, `2026-03-01`. */
    public static function date(string $name): self
    {
        return new self($name, FieldType::Date);
    }

    /** A place on the map as one text, `49.0880, 17.8735`: the latitude, then the longitude. */
    public static function coordinates(string $name): self
    {
        return new self($name, FieldType::Coordinates);
    }

    public static function email(string $name): self
    {
        return new self($name, FieldType::Email);
    }

    /**
     * A national number; the country whose prefix stands before it is chosen in another field, one of `countries()`
     * with the prefixes.
     */
    public static function phone(string $name, string $country): self
    {
        $field = new self($name, FieldType::Phone);
        $field->dialledBy = $country;

        return $field;
    }

    /** Never sent out: `data` holds null for it. */
    public static function password(string $name): self
    {
        return new self($name, FieldType::Password);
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

    /**
     * Countries drawn with their flags, and with the prefix of a phone number where one is chosen by them.
     *
     * @param  iterable<Country>  $countries
     */
    public function countries(iterable $countries, bool $dialled = false): self
    {
        $this->options = [];

        foreach ($countries as $country) {
            $flag = NationalNumbers::flagOf($country);
            $this->options[] = [
                'value' => $country->id,
                'label' => CountryName::of($country),
                ...$flag === null ? [] : ['country' => $flag],
                ...$dialled ? ['phone' => NationalNumbers::describe($country)] : [],
            ];
        }

        return $this;
    }

    /**
     * Options searched for by `GET {resource}/options?search=`.
     *
     * @param  array<string, string>  $with  parameter of the search => the field it is read from; a change of that field empties this one
     * @param  array<int|string, string>  $selected  what the field holds now, `value => label`
     */
    public function searchVia(string $resource, array $with = [], array $selected = []): self
    {
        $this->searchedVia = $resource;
        $this->searchedWith = $with;
        $this->selected = Options::from($selected);

        return $this;
    }

    /** The options may be added to: the frontend opens the form of `GET {resource}/create`, given what the search is given. */
    public function creatable(string $resource): self
    {
        $this->createdVia = $resource;

        return $this;
    }

    /**
     * The value follows other fields: once the reader changes one of them, `GET {uri}` says the new one.
     *
     * @param  array<string, string>  $params  parameter of the question => the field it is read from
     */
    public function deriveFrom(string $uri, array $params): self
    {
        $this->derivedFrom = ['uri' => $uri, 'params' => $params];

        return $this;
    }

    /**
     * A button beside the field that fills several fields with what `GET {uri}` finds for others.
     *
     * @param  array<string, string>  $params  parameter of the question => the field it is read from
     * @param  list<list<string>>  $anyOf  the sets of parameters one of which has to be filled in before it is asked
     * @param  array<string, string>  $fills  key of a found value => the field it goes to
     */
    public function fillFrom(string $uri, string $label, array $params, array $anyOf, array $fills): self
    {
        $this->filledFrom = ['uri' => $uri, 'label' => $label, 'params' => $params, 'any_of' => $anyOf, 'fills' => $fills];

        return $this;
    }

    /** The frontend rates the password while it is typed and refuses one below the level (`StrongPassword`). */
    public function strength(int $level): self
    {
        $this->strength = $level;

        return $this;
    }

    /** What the record holds for a field that is no attribute of it. */
    public function stored(mixed $value): self
    {
        $this->stored = [$value];

        return $this;
    }

    /** The key of the label and the help where they are not the form's own: `addresses.town_id`. */
    public function texts(string $key): self
    {
        $this->texts = $key;

        return $this;
    }

    /** A help worked out by the form, in place of the one of the language file. */
    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function ownHelp(): ?string
    {
        return $this->help;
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

    /** Spaces people group digits by (`763 21`) are dropped before the value is checked and saved. */
    public function withoutSpaces(): self
    {
        $this->withoutSpaces = true;

        return $this;
    }

    /** @param  array<array-key, mixed>  $input */
    public function tidied(mixed $value, array $input): mixed
    {
        if ($this->type === FieldType::Phone && is_scalar($value)) {
            return NationalNumbers::tidy((string) $value, $input[(string) $this->dialledBy] ?? null);
        }

        return $this->withoutSpaces && is_string($value) ? preg_replace('/\s+/u', '', $value) : $value;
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

    public function storedBy(Model $record): mixed
    {
        if ($this->type === FieldType::Password) {
            return null;
        }

        return $this->stored === null ? $record->getAttribute($this->name) : $this->stored[0];
    }

    /**
     * Where the field finds its label and its help.
     *
     * @return array{string, string}
     */
    public function textKeys(string $translations): array
    {
        [$file, $name] = $this->texts === null ? [$translations, $this->name] : explode('.', $this->texts, 2);

        return ["{$file}.fields.{$name}", "{$file}.help.{$name}"];
    }

    /**
     * The other fields the search, the derived value, the phone and the button that fills several name.
     *
     * @return list<string>
     */
    public function sources(): array
    {
        return array_values([
            ...$this->searchedWith,
            ...$this->derivedFrom['params'] ?? [],
            ...$this->filledFrom['params'] ?? [],
            ...$this->filledFrom['fills'] ?? [],
            ...array_filter(['dialled_by' => $this->dialledBy]),
        ]);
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
            'options_from' => $this->searchedVia,
            'options_with' => $this->searchedWith ?: null,
            'create_via' => $this->createdVia,
            'selected' => $this->searchedVia === null ? null : $this->selected,
            'derive_from' => $this->derivedFrom,
            'fill_from' => $this->filledFrom,
            'dialled_by' => $this->dialledBy,
            'strength' => $this->strength,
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
