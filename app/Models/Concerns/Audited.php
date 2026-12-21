<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Domain\Activity\ConcealedAttributes;
use App\Models\Activity;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Every change of the model is written to the audit log (`docs/activity.md`) with its old and new values: created,
 * updated, archived (a soft delete), restored and deleted (for good, with the whole row as it was). Hidden and
 * encrypted attributes are said to have changed, never with their value.
 */
trait Audited
{
    use LogsActivity {
        buildChanges as private changesOfEvent;
    }

    /** The reason given for archiving, written beside the `archived` record (`Archives::archive()`). */
    public ?string $archiveNote = null;

    /** @var list<string> */
    private array $concealedChanges = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->concealedAttributes())
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function beforeActivityLogged(Activity $activity, string $event): void
    {
        if ($event === 'deleted' && $this->isArchiving()) {
            $activity->event = 'archived';
            $activity->description = 'archived';

            if ($this->archiveNote !== null) {
                $activity->properties = $activity->properties?->put('note', $this->archiveNote);
            }
        }

        if ($this->concealedChanges !== []) {
            $activity->properties = $activity->properties?->put('concealed', $this->concealedChanges);
            $this->concealedChanges = [];
        }
    }

    /** @return array<string, array<mixed>> */
    protected function buildChanges(string $processingEvent): array
    {
        if ($processingEvent === 'deleted' && $this->isArchiving()) {
            $moment = $this->getAttribute('deleted_at');

            return ['attributes' => ['deleted_at' => $moment instanceof CarbonInterface ? $moment->toIso8601String() : null]];
        }

        if ($processingEvent === 'restored') {
            $archived = $this->oldAttributes['deleted_at'] ?? null;
            $this->oldAttributes = [];

            return ['attributes' => ['deleted_at' => null], 'old' => ['deleted_at' => is_string($archived) ? Carbon::parse($archived)->setTimezone(Config::string('app.timezone'))->toIso8601String() : null]];
        }

        $changes = $this->changesOfEvent($processingEvent);
        $this->concealedChanges = $this->concealedChangesOf($processingEvent);
        $built = [];

        foreach (['old', 'attributes'] as $side) {
            $values = $changes[$side] ?? null;

            if (is_array($values) || in_array($side, $this->sidesOfConcealed($processingEvent), true)) {
                $built[$side] = [...(is_array($values) ? $values : []), ...array_fill_keys($this->concealedChanges, null)];
            }
        }

        return $built;
    }

    /** @return list<string> */
    private function sidesOfConcealed(string $event): array
    {
        if ($this->concealedChanges === []) {
            return [];
        }

        return $event === 'updated' ? ['old', 'attributes'] : ['attributes'];
    }

    private function isArchiving(): bool
    {
        return method_exists($this, 'isForceDeleting') && ! $this->isForceDeleting();
    }

    /** @return list<string> */
    private function concealedChangesOf(string $event): array
    {
        $changed = match ($event) {
            'created' => array_keys(array_filter($this->getAttributes(), static fn (mixed $value): bool => $value !== null)),
            'updated' => array_keys($this->getChanges()),
            default => [],
        };

        return array_values(array_intersect($this->concealedAttributes(), $changed));
    }

    /** @return list<string> */
    private function concealedAttributes(): array
    {
        return ConcealedAttributes::of($this);
    }
}
