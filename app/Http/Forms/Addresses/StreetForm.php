<?php

declare(strict_types=1);

namespace App\Http\Forms\Addresses;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\Queries\Places;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Models\Town;
use App\Rules\NewStreet;
use App\Rules\TownChoice;

/** Legacy `Streets_Controller::add`; the town is asked for only where the address does not say it. */
final class StreetForm extends Form
{
    protected string $translations = 'addresses';

    private Town|FoundTown|null $town = null;

    /** The value of the choice of the town, an offered one's too. */
    private ?string $choice = null;

    public static function in(string $choice): self
    {
        $form = new self;
        $form->town = app(Places::class)->chosenTown($choice);
        $form->choice = $form->town === null ? null : $choice;

        return $form;
    }

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => $this->choice === null ? 'streets' : 'streets?town='.rawurlencode($this->choice)];
    }

    protected function schema(): array
    {
        return [
            Group::make('street')->fields(
                $this->townField()->span(Span::Full),
                Field::text('street')->span(Span::Full)->rules(['required', 'string', 'max:50', new NewStreet(app(Places::class), $this->town)]),
            ),
        ];
    }

    private function townField(): Field
    {
        $field = Field::select('town_id')->rules(['required', app(TownChoice::class)]);

        if ($this->town === null || $this->choice === null) {
            return $field->searchVia('towns');
        }

        $label = ($this->town instanceof Town ? FoundTown::of($this->town) : $this->town)->label();

        return $field->searchVia('towns', selected: [$this->choice => $label])->stored($this->choice)->default($this->choice)->readonly();
    }
}
