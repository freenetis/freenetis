<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rozšíření, na kterých baseline stojí. První migrace — všechno ostatní je
 * potřebuje už při zakládání sloupců.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $extensions = [
        // souřadnice adresních bodů, tras spojů a hranic obcí (5.8, K10)
        'postgis',
        // identita se porovnává bez ohledu na velikost písmen, jako pod utf8_czech_ci (F1.3)
        'citext',
        // hledání podle jména bez diakritiky
        'unaccent',
        // podobnost jmen a adres v našeptávačích
        'pg_trgm',
    ];

    public function up(): void
    {
        foreach ($this->extensions as $extension) {
            DB::statement("CREATE EXTENSION IF NOT EXISTS \"{$extension}\"");
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->extensions) as $extension) {
            DB::statement("DROP EXTENSION IF EXISTS \"{$extension}\"");
        }
    }
};
