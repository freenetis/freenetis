<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Forms;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\When;
use Illuminate\Support\Facades\Validator;
use LogicException;
use Tests\TestCase;

/** A field's state can turn on another's: the rules and the saved values are judged over the same settled values. */
class SettledValuesTest extends TestCase
{
    public function test_a_field_hidden_by_one_condition_decides_another_as_it_will_be_saved(): void
    {
        $form = $this->form(
            Field::select('kind')->rules(['required']),
            Field::text('note')->rules(['nullable'])->visibleWhen(When::field('kind')->equals(2)),
            Field::text('dep')->rules(['required', 'string'])->visibleWhen(When::field('note')->empty()),
        );

        $this->assertSame(['kind' => 1, 'note' => null, 'dep' => 'd'], $this->saved($form, ['kind' => 1, 'note' => 'x', 'dep' => 'd']));
        $this->assertSame(['dep'], array_keys($this->errors($form, ['kind' => 1, 'note' => 'x'])));
    }

    public function test_a_field_locked_by_one_condition_decides_another_as_it_is_stored(): void
    {
        $form = $this->form(
            Field::select('kind')->rules(['required']),
            Field::text('code')->default('a')->rules(['required'])->enabledWhen(When::field('kind')->equals(2)),
            Field::text('extra')->rules(['required'])->visibleWhen(When::field('code')->equals('b')),
        );

        $this->assertSame(['kind' => 1, 'code' => 'a', 'extra' => null], $this->saved($form, ['kind' => 1, 'code' => 'b', 'extra' => 'e']));
        $this->assertSame(['kind' => 2, 'code' => 'b', 'extra' => 'e'], $this->saved($form, ['kind' => 2, 'code' => 'b', 'extra' => 'e']));
        $this->assertSame(['extra'], array_keys($this->errors($form, ['kind' => 2, 'code' => 'b'])));
    }

    public function test_a_condition_on_a_field_the_form_does_not_have_is_refused(): void
    {
        $form = $this->form(Field::text('name')->visibleWhen(When::field('nmae')->notEquals('')));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('nmae');

        $form->describe();
    }

    public function test_conditions_that_go_round_in_a_circle_are_refused(): void
    {
        $form = $this->form(
            Field::text('a')->visibleWhen(When::field('b')->empty()),
            Field::text('b')->enabledWhen(When::field('a')->empty()),
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('circle');

        $form->rules([]);
    }

    public function test_a_condition_of_a_field_on_its_own_value_only_for_its_rules_is_no_circle(): void
    {
        $form = $this->form(Field::text('a')->rules(['nullable'])->rulesWhen(['min:3'], When::field('a')->empty(false)));

        $this->assertSame(['a'], array_keys($this->errors($form, ['a' => 'x'])));
    }

    public function test_a_list_or_an_object_sent_for_a_field_is_refused_rather_than_read_as_any_item(): void
    {
        $form = $this->form(
            Field::text('a')->rules(['nullable']),
            Field::text('b')->rules(['required'])->visibleWhen(When::field('a')->notEquals(1)),
        );

        $this->assertSame(['a'], array_keys($this->errors($form, ['a' => [1, 2]])));
        $this->assertSame(['a'], array_keys($this->errors($form, ['a' => ['id' => 1]])));
    }

    public function test_a_field_placed_twice_is_refused(): void
    {
        $form = $this->form(Field::text('n'), Field::text('n'));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('more than once');

        $form->describe();
    }

    public function test_a_rule_that_leaves_the_request_on_its_own_is_refused(): void
    {
        $form = $this->form(Field::text('a')->rules(['exclude_if:z,1', 'nullable']));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('exclude_if');

        $form->rules([]);
    }

    private function form(Field ...$fields): Form
    {
        $form = new class extends Form
        {
            /** @var list<Field> */
            public array $fields = [];

            protected string $translations = 'settled';

            public function submit(): array
            {
                return ['method' => 'POST', 'uri' => 'settled'];
            }

            protected function schema(): array
            {
                return [Group::make('basic')->fields(...$this->fields)];
            }
        };
        $form->fields = array_values($fields);

        return $form;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function saved(Form $form, array $input): array
    {
        return $form->values(Validator::make($input, $form->rules($input))->validate());
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, array<string>>
     */
    private function errors(Form $form, array $input): array
    {
        return Validator::make($input, $form->rules($input))->errors()->toArray();
    }
}
