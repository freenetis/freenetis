<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/**
 * Moves a sequence past ids inserted by hand.
 *
 * A row whose id the code names (`Member_Model::ASSOCIATION`, lookup tables)
 * is inserted with that id, which does not advance the sequence, so the next
 * row would take an occupied id. A test rollback does not undo it either:
 * sequences are not transactional.
 */
trait ContinuesSequences
{
    private function continueAfter(string $table): void
    {
        DB::statement(
            'select setval(pg_get_serial_sequence(?, \'id\'), coalesce((select max(id) from '.$table.'), 1))',
            [$table],
        );
    }
}
