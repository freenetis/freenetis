<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Runs first: every later migration needs these extensions to create its columns. */
return new class extends Migration
{
    /** @var list<string> */
    private array $extensions = [
        // coordinates of address points, link routes and municipality borders
        'postgis',
        // identity compares case-insensitively, as it did under utf8_czech_ci
        'citext',
        // search by name regardless of diacritics
        'unaccent',
        // similarity of names and addresses for autocomplete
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
