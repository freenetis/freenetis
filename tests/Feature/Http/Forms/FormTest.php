<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Forms;

use App\Http\Resources\FormResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Tests\Support\ContractSchema;
use Tests\Support\ExampleForm;
use Tests\TestCase;

/** One declaration gives the rules and the description, and the backend enforces every condition it describes. */
class FormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('cs');
        Lang::addLines([
            'example_form.groups.basic' => 'Základní údaje',
            'example_form.groups.more' => 'Další',
            'example_form.groups.more_description' => 'Jen u třetího druhu.',
            'example_form.help.name' => 'Jak se záznam jmenuje.',
            'example_form.validation.name.min' => 'Jméno je krátké.',
            ...array_combine(
                array_map(static fn (string $field): string => "example_form.fields.{$field}", self::FIELDS),
                array_map(static fn (string $field): string => 'Štítek '.$field, self::FIELDS),
            ),
        ], 'cs');
    }

    /** What the frontend sends for a record of the first kind. */
    private const array COMPLETE = ['kind' => 1, 'name' => 'Záznam', 'until' => 1, 'permanent' => false];

    private const array FIELDS = ['kind', 'name', 'count', 'note', 'code', 'locked', 'mirror', 'permanent', 'frozen', 'until', 'revealed', 'detail'];

    public function test_it_describes_its_groups_fields_and_the_rules_the_frontend_checks(): void
    {
        $meta = ExampleForm::for()->describe();

        $this->assertSame(['method' => 'POST', 'uri' => 'examples'], $meta['submit']);
        $this->assertSame(['basic', 'more'], array_column($meta['groups'], 'name'));

        [$basic, $more] = $meta['groups'];
        $this->assertSame(['Základní údaje', null, 2, false], [$basic['label'], $basic['description'], $basic['columns'], $basic['collapsed']]);
        $this->assertSame(['Další', 'Jen u třetího druhu.', 1, true, ['field' => 'kind', 'equals' => 3]], [
            $more['label'], $more['description'], $more['columns'], $more['collapsed'], $more['visible_if'],
        ]);

        $fields = array_column((array) $basic['fields'], null, 'name');
        $this->assertSame([
            'name' => 'name', 'type' => 'text', 'label' => 'Štítek name', 'help' => 'Jak se záznam jmenuje.', 'span' => 1,
            'required' => true, 'min_length' => 3, 'max_length' => 20,
        ], $fields['name']);
        $this->assertSame([
            'name' => 'count', 'type' => 'number', 'label' => 'Štítek count', 'span' => 1, 'required' => false, 'min' => 1, 'max' => 4094, 'stepper' => true,
        ], $fields['count']);
        $this->assertSame([['value' => 1, 'label' => 'one'], ['value' => 2, 'label' => 'two'], ['value' => 3, 'label' => 'three']], data_get($fields, 'kind.options'));
        $this->assertSame(['full', 254, ['field' => 'kind', 'equals' => 2]], [data_get($fields, 'note.span'), data_get($fields, 'note.max_length'), data_get($fields, 'note.visible_if')]);
        $this->assertSame(['field' => 'kind', 'in' => [2, 3]], data_get($fields, 'code.enabled_if'));
        $this->assertTrue(data_get($fields, 'locked.readonly'));
        $this->assertSame(['field' => 'permanent', 'equals' => true], data_get($fields, 'frozen.readonly_if'));
        $this->assertSame(['field' => 'kind', 'equals' => 1], data_get($fields, 'revealed.reveal_if'));
        $this->assertSame([['when' => ['field' => 'permanent', 'not_equals' => true], 'required' => true, 'min' => 1]], data_get($fields, 'until.rules_if'));
        $this->assertArrayNotHasKey('rules_if', $fields['name']);
    }

    /** Every condition and rule the layer writes is one the frontend's schema reads. */
    public function test_the_description_has_the_shape_the_frontend_reads(): void
    {
        ContractSchema::assertMatches('app/formMeta', ExampleForm::for()->describe());
        ContractSchema::assertMatches('app/formMeta', ExampleForm::for($this->stored(['kind' => 2]))->describe());
    }

    public function test_a_new_record_opens_with_the_defaults_and_a_stored_one_with_its_values(): void
    {
        $data = ExampleForm::for()->data();

        $this->assertSame(['X', 'L', false, null], [$data['code'], $data['locked'], $data['permanent'], $data['name']]);

        $answer = FormResource::make(ExampleForm::for($this->stored(['name' => 'Uložený', 'kind' => 2])))
            ->toResponse(Request::create('/'))->getData(true);

        $this->assertSame('Uložený', data_get($answer, 'data.name'));
        $this->assertSame(['method' => 'PUT', 'uri' => 'examples/7'], data_get($answer, 'meta.submit'));
    }

    public function test_a_hidden_field_is_saved_as_null_even_when_it_is_sent(): void
    {
        $saved = $this->saved(ExampleForm::for($this->stored(['kind' => 2, 'note' => 'stará'])), ['kind' => 1, 'note' => 'nová']);

        $this->assertArrayHasKey('note', $saved);
        $this->assertNull($saved['note']);
        $this->assertNull($saved['detail']);
    }

    public function test_a_visible_field_is_saved_as_sent(): void
    {
        $saved = $this->saved(ExampleForm::for($this->stored(['kind' => 1])), ['kind' => 2, 'note' => 'nová', 'code' => 'K']);

        $this->assertSame('nová', $saved['note']);
    }

    public function test_a_locked_or_readonly_field_keeps_what_is_stored_whatever_is_sent(): void
    {
        $saved = $this->saved(
            ExampleForm::for($this->stored(['kind' => 1, 'code' => 'A', 'locked' => 'B', 'permanent' => true, 'frozen' => 'C'])),
            ['permanent' => true, 'code' => 'jiný', 'locked' => 'jiný', 'frozen' => 'jiný'],
        );

        $this->assertArrayNotHasKey('code', $saved);
        $this->assertArrayNotHasKey('locked', $saved);
        $this->assertArrayNotHasKey('frozen', $saved);
    }

    public function test_a_new_record_gets_the_default_of_a_locked_field(): void
    {
        $saved = $this->saved(ExampleForm::for(), ['kind' => 1, 'name' => 'Nový', 'code' => 'jiný', 'locked' => 'jiný', 'until' => 3]);

        $this->assertSame(['X', 'L'], [$saved['code'], $saved['locked']]);
    }

    /** A read-only field is not sent, so the condition that asks it reads the stored value. */
    public function test_a_condition_sees_the_stored_value_of_a_field_that_was_not_sent(): void
    {
        $this->assertSame('y', $this->saved(ExampleForm::for($this->stored(['locked' => 'Z'])), ['mirror' => 'y'])['mirror']);
        $this->assertNull($this->saved(ExampleForm::for($this->stored(['locked' => 'L'])), ['mirror' => 'y'])['mirror']);
    }

    public function test_a_readonly_field_sent_anyway_decides_no_condition(): void
    {
        $saved = $this->saved(ExampleForm::for($this->stored(['kind' => 1, 'locked' => 'L', 'mirror' => 'x'])), ['locked' => 'Z', 'mirror' => 'y']);

        $this->assertNull($saved['mirror']);
    }

    public function test_conditional_rules_apply_only_while_their_condition_holds(): void
    {
        $form = ExampleForm::for($this->stored(['kind' => 1]));

        $this->assertArrayHasKey('until', $this->errors($form, ['permanent' => false, 'until' => null]));
        $this->assertArrayNotHasKey('until', $this->errors($form, ['permanent' => true]));
        $this->assertArrayNotHasKey('until', $this->errors($form, ['permanent' => false, 'until' => 5]));
    }

    public function test_a_hidden_or_locked_field_is_not_validated(): void
    {
        $errors = $this->errors(ExampleForm::for($this->stored(['kind' => 1])), ['note' => str_repeat('x', 300), 'code' => '']);

        $this->assertArrayNotHasKey('note', $errors);
        $this->assertArrayNotHasKey('code', $errors);
        $this->assertArrayHasKey('detail', $this->errors(ExampleForm::for($this->stored(['kind' => 3])), ['kind' => 3]));
    }

    public function test_a_failure_names_the_field_by_its_label_or_says_the_forms_own_message(): void
    {
        $form = ExampleForm::for($this->stored(['kind' => 1]));

        $this->assertSame(['Jméno je krátké.'], $this->errors($form, ['name' => 'ab'])['name']);
        $this->assertStringContainsString('Štítek until', $this->errors($form, ['until' => 'x'])['until'][0]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function stored(array $attributes): Model
    {
        $model = new class extends Model
        {
            protected $guarded = [];
        };
        $model->forceFill(['id' => 7, 'name' => 'Záznam', 'locked' => 'L', 'until' => 1, ...$attributes]);
        $model->exists = true;

        return $model;
    }

    /**
     * @param  array<string, mixed>  $input  laid over a complete answer of the form
     * @return array<string, mixed>
     */
    private function saved(ExampleForm $form, array $input): array
    {
        $input = [...self::COMPLETE, ...$input];
        $validator = Validator::make($input, $form->rules($input), $form->messages(), $form->attributes());

        return $form->values($validator->validate());
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, array<string>>
     */
    private function errors(ExampleForm $form, array $input): array
    {
        $input = [...self::COMPLETE, ...$input];

        return Validator::make($input, $form->rules($input), $form->messages(), $form->attributes())->errors()->toArray();
    }
}
