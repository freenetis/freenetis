<?php

declare(strict_types=1);

namespace App\Http\Forms\Addresses;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Rules\NewTown;

/** Legacy `Towns_Controller::add`. */
final class TownForm extends Form
{
    protected string $translations = 'addresses';

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => 'towns'];
    }

    protected function schema(): array
    {
        return [
            Group::make('town')->fields(
                Field::text('town')->span(Span::Full)->rules(['required', 'string', 'max:50', app(NewTown::class)]),
                Field::text('quarter')->rules(['nullable', 'string', 'max:50']),
                Field::text('zip_code')->withoutSpaces()->rules(['required', 'string', 'digits:5']),
            ),
        ];
    }
}
