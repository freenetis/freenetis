<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

use App\Domain\Tenants\Queries\TenantsToChoose;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * One declaration read twice: the rules of the requests that save it and the description the frontend draws.
 * Conditions are judged over what each field will hold once saved ({@see settled()}), so the rules and the
 * saved values never disagree, and the frontend's `when.ts` comes to the same.
 */
abstract class Form
{
    /** The language file of the labels, help, group headings and messages. */
    protected string $translations;

    /** @var list<Group>|null */
    private ?array $groups = null;

    final public function __construct(protected readonly ?Model $model = null) {}

    /** A new record is a model that does not exist yet, so the form knows what it creates. */
    public static function for(?Model $model = null): static
    {
        return new static($model);
    }

    /** @return list<Group> */
    abstract protected function schema(): array;

    /** @return array{method: 'POST'|'PUT'|'DELETE', uri: string} */
    abstract public function submit(): array;

    /**
     * @param  array<array-key, mixed>  $input  what the request carries
     * @return array<string, list<mixed>>
     */
    public function rules(array $input): array
    {
        $values = $this->settled($input);
        $rules = [];

        foreach ($this->placed() as [$group, $field]) {
            $rules[$field->name] = $this->applies($group, $field, $values)
                ? [$this->oneValue(...), ...$field->rulesFor($values)]
                : ['exclude'];
        }

        return $rules;
    }

    /**
     * The input as the rules read it.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    public function tidied(array $input): array
    {
        $tidied = [];

        foreach ($this->placed() as [, $field]) {
            if (array_key_exists($field->name, $input)) {
                $tidied[$field->name] = $field->tidied($input[$field->name], $input);
            }
        }

        return $tidied;
    }

    /**
     * What to save: a field hidden by its condition is saved as `null`, a locked one keeps what is stored (a new
     * record gets its default), and what was not sent stays as stored.
     *
     * @param  array<array-key, mixed>  $validated
     * @return array<string, mixed>
     */
    public function values(array $validated): array
    {
        $values = $this->settled($validated);
        $creating = ! $this->existing() instanceof Model;
        $saved = [];

        foreach ($this->placed() as [$group, $field]) {
            if (! $group->isVisible($values) || ! $field->isVisible($values)) {
                $saved[$field->name] = null;
            } elseif ($field->takesInput($values) && array_key_exists($field->name, $validated)) {
                $saved[$field->name] = $validated[$field->name];
            } elseif ($creating) {
                $saved[$field->name] = $field->defaultValue();
            }
        }

        return $saved;
    }

    /**
     * The values the form opens with: the record's, or the defaults of a new one.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->stored();
    }

    /**
     * The fingerprint of the stored values an edit opens with, which `update` asks back in `If-Match`; null for a form
     * that edits no stored record. Keyed, so it tells nothing of a value the reader is not sent.
     */
    public function version(): ?string
    {
        if (! $this->existing() instanceof Model) {
            return null;
        }

        $key = hash_hmac('sha256', 'form-version', config()->string('app.key'));

        return substr(hash_hmac('sha256', json_encode($this->stored(), JSON_THROW_ON_ERROR), $key), 0, 32);
    }

    /**
     * `choose_tenant` lists where a new record of a tenant may go when it has nowhere yet (`TenantsToChoose`).
     *
     * @return array{groups: list<array<string, mixed>>, submit: array{method: 'POST'|'PUT'|'DELETE', uri: string}, version?: string, choose_tenant?: list<array{slug: string, name: string}>, choose_operator?: list<array{id: int, name: string}>}
     */
    public function describe(): array
    {
        $version = $this->version();
        $chooseTenant = app(TenantsToChoose::class)->for($this->model);
        $operators = $chooseTenant === [] ? $this->chooseOperator() : [];

        return [
            'groups' => array_map(fn (Group $group): array => $group->toMeta(
                $group->ownLabel() ?? $this->text("groups.{$group->name}"),
                $this->optional("groups.{$group->name}_description"),
                $this->textsOf(...),
            ), $this->groups()),
            'submit' => $this->submit(),
            ...($version !== null ? ['version' => $version] : []),
            ...($chooseTenant !== [] ? ['choose_tenant' => $chooseTenant] : []),
            ...($operators !== [] ? ['choose_operator' => array_map(
                static fn (int $id, string $name): array => ['id' => $id, 'name' => $name],
                array_keys($operators),
                $operators,
            )] : []),
        ];
    }

    /**
     * The operators a new record has to be told one of before its form means anything; the form is then asked for with
     * `?operator=`.
     *
     * @return array<int, string>
     */
    protected function chooseOperator(): array
    {
        return [];
    }

    /**
     * The messages of `{agenda}.validation.{field}.{rule}`.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];
        $own = __("{$this->translations}.validation");

        foreach (is_array($own) ? $own : [] as $field => $rules) {
            foreach (is_array($rules) ? $rules : [] as $rule => $message) {
                if (is_string($message)) {
                    $messages["{$field}.{$rule}"] = $message;
                }
            }
        }

        return $messages;
    }

    /**
     * The labels a 422 names the fields by.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $labels = [];

        foreach ($this->placed() as [, $field]) {
            $labels[$field->name] = $this->textsOf($field)[0];
        }

        return $labels;
    }

    /**
     * The schema, once its conditions name only fields of the form and those that decide what a field holds form no
     * cycle, so {@see settled()} has one answer.
     *
     * @return list<Group>
     */
    private function groups(): array
    {
        if ($this->groups !== null) {
            return $this->groups;
        }

        $groups = $this->schema();
        $placed = [];

        foreach ($groups as $group) {
            foreach ($group->fieldList() as $field) {
                $placed[] = [$group, $field];
            }
        }

        SchemaCheck::of($placed, $groups);

        return $this->groups = $groups;
    }

    /** @return list<array{Group, Field}> */
    private function placed(): array
    {
        $placed = [];

        foreach ($this->groups() as $group) {
            foreach ($group->fieldList() as $field) {
                $placed[] = [$group, $field];
            }
        }

        return $placed;
    }

    /**
     * Every field holds one value; a list or an object would slip past the conditions, which read them as any item.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    private function oneValue(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) || is_object($value)) {
            $fail('validation.string')->translate();
        }
    }

    /** @param  array<array-key, mixed>  $values */
    private function applies(Group $group, Field $field, array $values): bool
    {
        return $group->isVisible($values) && $field->isVisible($values) && $field->takesInput($values);
    }

    /**
     * What each field will hold once saved: a hidden one `null`, one that takes input what was sent, any other what
     * is stored (a new record its default). A field's state can turn on another's, so it is worked out again until
     * nothing changes; with no cycle among the conditions that takes at most one round a field.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    private function settled(array $input): array
    {
        $stored = $this->stored();
        $placed = $this->placed();
        $values = [...$stored, ...array_intersect_key($input, $stored)];
        $counter = count($placed);

        for ($round = 0; $round <= $counter; $round++) {
            $next = [];

            foreach ($placed as [$group, $field]) {
                $next[$field->name] = match (true) {
                    ! $group->isVisible($values) || ! $field->isVisible($values) => null,
                    $field->takesInput($values) && array_key_exists($field->name, $input) => $input[$field->name],
                    default => $stored[$field->name],
                };
            }

            if ($next === $values) {
                break;
            }

            $values = $next;
        }

        return $values;
    }

    /** @return array<string, mixed> */
    private function stored(): array
    {
        $record = $this->existing();
        $values = [];

        foreach ($this->placed() as [, $field]) {
            $value = $record instanceof Model ? $field->storedBy($record) : $field->defaultValue();
            $values[$field->name] = match (true) {
                $value instanceof BackedEnum => $value->value,
                $value instanceof DateTimeInterface && $field->type === FieldType::Date => $value->format('Y-m-d'),
                is_object($value) => json_decode((string) json_encode($value), true),
                default => $value,
            };
        }

        return $values;
    }

    private function existing(): ?Model
    {
        return $this->model instanceof Model && $this->model->exists ? $this->model : null;
    }

    /** @return array{string, string|null} the label and the help */
    private function textsOf(Field $field): array
    {
        [$label, $help] = $field->textKeys($this->translations);

        return [(string) __($label), $field->ownHelp() ?? (Lang::has($help) ? (string) __($help) : null)];
    }

    private function text(string $key): string
    {
        return (string) __("{$this->translations}.{$key}");
    }

    private function optional(string $key): ?string
    {
        return Lang::has("{$this->translations}.{$key}") ? $this->text($key) : null;
    }
}
