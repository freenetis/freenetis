<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Affiliation;
use LogicException;

/** Refuses an applicant; an optional note says why, kept in the audit log as any note of an archiving. */
final class RefusalForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => "affiliations/{$this->record()->id}/refusal"];
    }

    public function version(): ?string
    {
        return null;
    }

    protected function schema(): array
    {
        // Who is something to another operator too is not archived, so there is nowhere to keep the note.
        $only = $this->record()->member?->affiliations()->count() === 1;

        return [
            Group::make($only ? 'refusal' : 'withdrawal')->fields(
                ...$only ? [Field::textarea('deleted_note')->texts('archive.deleted_note')->stored(null)->rules(['nullable', 'string', 'max:254'])] : [],
            ),
        ];
    }

    private function record(): Affiliation
    {
        return $this->model instanceof Affiliation ? $this->model : throw new LogicException('The form is of one affiliation.');
    }
}
