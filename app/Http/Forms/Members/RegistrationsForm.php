<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Affiliation;
use App\Models\Operator;
use LogicException;

/** The column "Reg" of legacy `members/show_all` ticked row by row; here one answer for the rows picked. */
final class RegistrationsForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'PUT', 'uri' => 'registrations?affiliations='.implode(',', $this->operator()->affiliations->modelKeys())];
    }

    public function version(): ?string
    {
        return null;
    }

    public function describe(): array
    {
        $described = parent::describe();
        $picked = $this->operator()->affiliations;
        $described['groups'][0]['description'] = __('memberships.bulk.registrations', [
            'count' => $picked->count(),
            'names' => $picked->map(static fn (Affiliation $one): string => $one->member->name ?? '')->implode(', '),
        ]);

        return $described;
    }

    protected function schema(): array
    {
        return [
            Group::make('registrations')->fields(
                Field::select('registration')->texts('memberships.registration')
                    ->options(['1' => (string) __('memberships.registrations.yes'), '0' => (string) __('memberships.registrations.no')])
                    ->stored('1')->rules(['required', 'in:0,1']),
            ),
        ];
    }

    private function operator(): Operator
    {
        return $this->model instanceof Operator ? $this->model : throw new LogicException('The form marks memberships of one operator.');
    }
}
