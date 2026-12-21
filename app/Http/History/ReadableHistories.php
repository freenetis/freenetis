<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Models\Activity;
use App\Models\User;
use App\Support\Database\MorphMap;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;

/**
 * Which records of a page of the audit log the reader may read the history of: the agenda writes a `History` and
 * its Policy allows `viewHistory` on the record, archived or not. A record deleted for good has no one to ask, so
 * its values stay unshown. One query for each kind of record on the page.
 */
final class ReadableHistories
{
    /** @var array<string, true> */
    private array $readable = [];

    /** @param  iterable<mixed>  $activities */
    public function prepare(iterable $activities, User $reader): void
    {
        $this->readable = [];
        $ids = [];

        foreach ($activities as $activity) {
            if ($activity instanceof Activity && $activity->subject_id !== null && Histories::of((string) $activity->subject_type) !== null) {
                $ids[(string) $activity->subject_type][] = $activity->subject_id;
            }
        }

        foreach ($ids as $type => $of) {
            foreach (self::records($type, array_values(array_unique($of))) as $record) {
                if (Gate::forUser($reader)->allows('viewHistory', $record)) {
                    $this->readable[self::key($type, $record->getKey())] = true;
                }
            }
        }
    }

    public function allows(Activity $activity): bool
    {
        return isset($this->readable[self::key((string) $activity->subject_type, $activity->subject_id)]);
    }

    private static function key(string $type, mixed $id): string
    {
        return $type.':'.(is_scalar($id) ? (string) $id : '');
    }

    /**
     * @param  list<int|string>  $ids
     * @return iterable<Model>
     */
    private static function records(string $type, array $ids): iterable
    {
        $class = MorphMap::MODELS[$type] ?? null;

        if ($class === null) {
            return [];
        }

        $query = $class::query();

        if (in_array(SoftDeletes::class, class_uses_recursive($class), true)) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        return $query->whereKey($ids)->get();
    }
}
