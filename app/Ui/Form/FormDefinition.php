<?php

declare(strict_types=1);

namespace App\Ui\Form;

use App\Ui\Envelope\UiPayload;
use Illuminate\Foundation\Http\FormRequest;
use stdClass;

/**
 * Popis formuláře, který frontend vykreslí (kapitola 5.2).
 *
 * Pravidla validace se **neopisují** — berou se z `FormRequest`, který
 * jediný o nich rozhoduje. Stará verze je má ručně psané v controlleru
 * a ještě jednou ve frontendu, takže se tiše rozcházejí.
 */
final class FormDefinition implements UiPayload
{
    /** @var list<Field|Group> */
    private array $items = [];

    /** @var list<Field> */
    private array $hidden = [];

    private ?Group $openGroup = null;

    private string $submitLabel = '';

    /** @param array<string, list<string>> $rules */
    private function __construct(
        private readonly string $action,
        private readonly array $rules,
        private readonly string $method = 'post',
    ) {}

    /**
     * @param  class-string<FormRequest&ProvidesRules>  $request
     */
    public static function for(string $request, string $action): self
    {
        return new self($action, self::rulesOf($request));
    }

    /** @param array<string, list<string>> $rules */
    public static function withRules(array $rules, string $action): self
    {
        return new self($action, $rules);
    }

    public function group(string $label): self
    {
        $group = new Group($label);
        $this->items[] = $group;
        $this->openGroup = $group;

        return $this;
    }

    public function field(string $name, FieldType $type = FieldType::Text): Field
    {
        $field = new Field($name, $type);
        $translated = RuleTranslator::of($this->rules[$name] ?? []);
        $field->validatedBy($translated['rules'], $translated['matches']);

        if ($this->openGroup instanceof Group) {
            return $this->openGroup->add($field);
        }

        $this->items[] = $field;

        return $field;
    }

    public function hidden(string $name, mixed $value): Field
    {
        $field = (new Field($name, FieldType::Hidden))->value($value);
        $this->hidden[] = $field;

        return $field;
    }

    public function submit(string $label): self
    {
        $this->submitLabel = $label;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        $inputs = array_map(
            static fn (Field|Group $item): array => $item->toUiArray(),
            $this->items,
        );

        if ($this->submitLabel !== '') {
            $inputs[] = (new Field('submit', FieldType::Submit))->value($this->submitLabel)->toUiArray();
        }

        return [
            'attr' => ['action' => $this->action, 'method' => $this->method, 'class' => 'form'],
            'data' => new stdClass,
            'inputs' => $inputs,
            'hidden' => array_map(static fn (Field $f): array => $f->toUiArray(), $this->hidden),
        ];
    }

    /** Obálka, podle které frontend pozná formulář od jiného objektu. */
    public function wrapped(): UiPayload
    {
        return new WrappedForm($this);
    }

    /**
     * @param  class-string<FormRequest&ProvidesRules>  $request
     * @return array<string, list<string>>
     */
    private static function rulesOf(string $request): array
    {
        $normalized = [];

        foreach ((new $request)->rules() as $field => $rule) {
            $list = is_array($rule) ? $rule : explode('|', $rule);

            $normalized[$field] = array_values(array_filter($list));
        }

        return $normalized;
    }
}
