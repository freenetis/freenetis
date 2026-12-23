<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Affiliation;
use LogicException;

/** Legacy `members/end_membership`, which let the last day come before the first. */
final class TerminationForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => "affiliations/{$this->record()->id}/termination"];
    }

    public function version(): ?string
    {
        return null;
    }

    public function messages(): array
    {
        return [...parent::messages(), ...$this->record()->isCustomer()
            ? ['leaving_date.after_or_equal' => (string) __('memberships.messages.relation_ends_before')]
            : []];
    }

    protected function schema(): array
    {
        $isMembership = ! $this->record()->isCustomer();
        $entered = $this->record()->entrance_date?->toDateString();
        $planned = $this->record()->leaving_date?->toDateString();

        return [
            Group::make($isMembership ? 'termination' : 'relation_termination')->fields(
                Field::date('leaving_date')->texts($isMembership ? 'memberships.leaving_date' : 'memberships.relation_leaving_date')
                    ->stored($planned ?? now()->toDateString())
                    ->rules(['required', 'date_format:Y-m-d', ...$entered === null ? [] : ['after_or_equal:'.$entered], 'before:2100-01-01']),
            ),
        ];
    }

    private function record(): Affiliation
    {
        return $this->model instanceof Affiliation ? $this->model : throw new LogicException('The form is of one affiliation.');
    }
}
