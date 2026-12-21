<?php

declare(strict_types=1);

namespace App\Models\Contracts;

/** A model archived rather than deleted (`docs/deleting.md`). */
interface Archivable
{
    /** Archives the record and writes the note beside the `archived` record of the audit log. */
    public function archive(?string $note): bool;
}
