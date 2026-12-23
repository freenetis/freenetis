<?php

declare(strict_types=1);

namespace App\Support\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Something that happened and that somebody else may want to answer (`docs/events.md`), heard only once the change is
 * committed. It is an interface, as Laravel gives an event to who listens to its interfaces, not to its parents.
 */
interface DomainEvent extends ShouldDispatchAfterCommit
{
    /** The table of the record it is about, its name in the morph map. */
    public string $subjectType { get; }

    public int $subjectId { get; }

    /** Who did it, the same person as in the audit log; null for the system. */
    public ?int $causerId { get; }
}
