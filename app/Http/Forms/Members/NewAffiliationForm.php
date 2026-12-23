<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Members\Queries\NewMembers;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Affiliation;
use App\Models\Member;
use LogicException;

/** What a member already stored is to become to another operator: the membership part of the form of a new member. */
final class NewAffiliationForm extends Form
{
    protected string $translations = 'members';

    public function submit(): array
    {
        $uri = "members/{$this->member()->id}/affiliations";
        $operator = $this->draft()?->operator_id;

        return ['method' => 'POST', 'uri' => $operator === null ? $uri : $uri.'?operator='.$operator];
    }

    public function version(): ?string
    {
        return null;
    }

    protected function chooseOperator(): array
    {
        return $this->draft() instanceof Affiliation ? [] : app(NewMembers::class)->offeredTo($this->member());
    }

    protected function schema(): array
    {
        $draft = $this->draft();

        if (! $draft instanceof Affiliation) {
            return [];
        }

        $fields = new NewAffiliationFields($draft);

        return array_values(array_filter([
            Group::make('membership')->fields(...$fields->basic(), ...$fields->additional()),
            Group::make('account')->fields(...$fields->account()),
        ], static fn (Group $group): bool => $group->fieldList() !== []));
    }

    /** The affiliation being added is the model; the member is its relation. */
    private function draft(): ?Affiliation
    {
        return $this->model instanceof Affiliation ? $this->model : null;
    }

    private function member(): Member
    {
        $member = $this->draft() instanceof Affiliation ? $this->draft()->member : $this->model;

        return $member instanceof Member ? $member : throw new LogicException('The form affiliates a stored member.');
    }
}
