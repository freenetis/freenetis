<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline sahá na typy, které bez rozšíření neexistují. Bez tohohle testu
 * by se chybějící `postgis` ukázal až tím, že spadne migrace uprostřed —
 * a na cizí instalaci až při převodu.
 */
it('installs every extension the baseline needs', function (string $extension): void {
    $installed = DB::select(
        'SELECT 1 FROM pg_extension WHERE extname = ?', [$extension]
    );

    expect($installed)->not->toBeEmpty();
})->with(['postgis', 'citext', 'unaccent', 'pg_trgm']);

it('builds the Postgres types Blueprint does not know', function (): void {
    Schema::create('type_macro_probe', function (Blueprint $table): void {
        $table->citext('login');
        $table->cidr('network');
    });

    $types = DB::select(<<<'SQL'
        SELECT a.attname AS name, format_type(a.atttypid, a.atttypmod) AS type
        FROM pg_attribute a
        JOIN pg_class c ON c.oid = a.attrelid
        WHERE c.relname = 'type_macro_probe' AND a.attnum > 0
    SQL);

    expect(collect($types)->pluck('type', 'name')->all())
        ->toBe(['login' => 'citext', 'network' => 'cidr']);

    Schema::drop('type_macro_probe');
});
