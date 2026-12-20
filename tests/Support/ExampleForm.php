<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\When;

/** A form with every condition the layer knows, over a model the test builds; its texts are added by the test. */
final class ExampleForm extends Form
{
    protected string $translations = 'example_form';

    public function submit(): array
    {
        $key = $this->model?->getKey();

        return is_int($key) ? ['method' => 'PUT', 'uri' => 'examples/'.$key] : ['method' => 'POST', 'uri' => 'examples'];
    }

    protected function schema(): array
    {
        return [
            Group::make('basic')->fields(
                Field::select('kind')->options([1 => 'one', 2 => 'two', 3 => 'three'])->rules(['required', 'in:1,2,3']),
                Field::text('name')->rules(['required', 'string', 'min:3', 'max:20']),
                Field::number('count')->stepper()->rules(['nullable', 'integer', 'between:1,4094']),
                Field::textarea('note')->rules(['nullable', 'string', 'max:254'])
                    ->visibleWhen(When::field('kind')->equals(2)),
                Field::text('code')->default('X')->rules(['required', 'string'])
                    ->enabledWhen(When::field('kind')->in([2, 3])),
                Field::text('locked')->readonly()->default('L')->rules(['required', 'string']),
                Field::text('mirror')->rules(['nullable', 'string'])->visibleWhen(When::field('locked')->equals('Z')),
                Field::checkbox('permanent')->rules(['boolean']),
                Field::text('frozen')->rules(['nullable', 'string'])->readonlyWhen(When::field('permanent')->equals(true)),
                Field::number('until')->rules(['nullable'])
                    ->rulesWhen(['required', 'integer', 'min:1'], When::field('permanent')->notEquals(true)),
                Field::text('revealed')->rules(['nullable', 'string'])->revealWhen(When::field('kind')->equals(1)),
            ),
            Group::make('more')->columns(1)->collapsed()->visibleWhen(When::field('kind')->equals(3))->fields(
                Field::text('detail')->rules(['required', 'string']),
            ),
        ];
    }
}
