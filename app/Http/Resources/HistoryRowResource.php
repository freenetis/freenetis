<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Operators\Queries\OperatorsRead;
use App\Http\History\Changes;
use App\Http\Resources\Concerns\FormatsMoments;
use App\Http\Resources\Concerns\ListsColumns;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of a record's history: when, who, what happened and each field the reader may see that changed, with its
 * label and its old and new value (`Changes`).
 *
 * @property Activity $resource
 */
final class HistoryRowResource extends JsonResource
{
    use FormatsMoments, ListsColumns;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $activity = $this->resource;
        $name = $activity->getAttribute('causer_name');
        $note = $activity->getProperty('note');
        $reader = $request->user();
        $changed = $reader instanceof User ? Changes::of($activity, $reader) : [];

        return [
            'id' => $activity->id,
            'created_at' => $this->moment($activity->created_at),
            'causer_name' => is_string($name) ? $name : null,
            'event' => $activity->event,
            'subject' => $this->when($this->declares('subject'), fn (): string => $this->subject()),
            'changes' => $changed === [] ? null : implode(', ', array_column($changed, 'label')),
            'changed' => $changed,
            'note' => is_string($note) ? $note : null,
        ];
    }

    /** What the record is of, and of whose affiliation where the tenant has several operators. */
    private function subject(): string
    {
        $subject = $this->resource->subject;
        $name = (string) __('activities.subjects.'.$this->resource->subject_type);
        $operators = app(OperatorsRead::class);

        return $subject instanceof Affiliation && $operators->severalInATenant($subject->tenant_id)
            ? $name.': '.($operators->names()[$subject->operator_id] ?? '')
            : $name;
    }
}
