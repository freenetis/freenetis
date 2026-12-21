<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\History\Changes;
use App\Http\History\Histories;
use App\Http\History\History;
use App\Http\History\ReadableHistories;
use App\Http\Resources\Concerns\FormatsMoments;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `ActivityOverview`: when, who, what record and which fields changed, by their label where the agenda's
 * history knows the field and the reader may see it. The old and new values and the note only where the reader may
 * read the record's history (`ReadableHistories`).
 *
 * @property Activity $resource
 */
final class ActivityRowResource extends JsonResource
{
    use FormatsMoments;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $activity = $this->resource;
        $name = $activity->getAttribute('causer_name');
        $member = $activity->getAttribute('causer_member');
        $reader = $request->user();
        $readable = $reader instanceof User && app(ReadableHistories::class)->allows($activity);
        $note = $readable ? $activity->getProperty('note') : null;

        return [
            'id' => $activity->id,
            'created_at' => $this->moment($activity->created_at),
            'causer_name' => is_string($name) ? $name : null,
            'causer_member' => is_string($member) ? $member : null,
            'event' => $activity->event,
            'subject_type' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'fields' => $this->fields($activity, $reader),
            'changed' => $readable ? Changes::of($activity, $reader) : [],
            'note' => is_string($note) ? $note : null,
        ];
    }

    /** The changed fields the reader may know of: by their label, or by their column where no history is written. */
    private function fields(Activity $activity, mixed $reader): ?string
    {
        $changed = array_keys(array_merge(
            (array) ($activity->attribute_changes?->get('old') ?? []),
            (array) ($activity->attribute_changes?->get('attributes') ?? []),
        ));
        $history = Histories::of((string) $activity->subject_type);

        if ($history instanceof History && $reader instanceof User) {
            $changed = array_values(array_intersect_key($history->fields($reader), array_flip($changed)));
        }

        return $changed === [] ? null : implode(', ', $changed);
    }
}
