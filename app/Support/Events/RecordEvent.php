<?php

declare(strict_types=1);

namespace App\Support\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use LogicException;
use Spatie\Activitylog\Support\CauserResolver;

/** An event of one record. It carries keys instead of models, as the record may be archived or gone when it is heard. */
abstract readonly class RecordEvent implements DomainEvent
{
    use Dispatchable;

    public string $subjectType;

    public int $subjectId;

    public ?int $causerId;

    public function __construct(Model $subject)
    {
        $key = $subject->getKey();
        $causer = app(CauserResolver::class)->resolve()?->getKey();

        $this->subjectType = $subject->getMorphClass();
        $this->subjectId = is_int($key) ? $key : throw new LogicException('An event is about a stored record.');
        $this->causerId = is_int($causer) ? $causer : null;
    }
}
