<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/**
 * Posune sekvenci za ručně dosazená id.
 *
 * Řádek, jehož id říká kód (`Member_Model::ASSOCIATION`, číselníky), se
 * zakládá s vlastním id — a vložení s vlastním id sekvenci nehne, takže
 * další řádek sáhne na id, které už je obsazené. V testech to navíc
 * nevrací ani rollback: sekvence transakci nezná.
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
