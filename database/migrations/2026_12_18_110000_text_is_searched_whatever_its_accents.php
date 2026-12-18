<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Text is searched whatever its case and accents: `nova` finds `Novák`, `cerna` finds `Černá`.
 *
 * `unaccent()` itself is only stable, as its dictionary may change; the wrapper names the
 * dictionary, so it is immutable and an index may be built over it.
 *
 * `like_literal()` makes what a user typed a literal `LIKE` pattern after its accents are
 * gone: `unaccent` turns `％`, `＿` and `＼` into the wildcards and the escape themselves.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS "unaccent"');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION unaccented(text) RETURNS text
            LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT
            AS $$ SELECT public.unaccent('public.unaccent'::regdictionary, $1) $$
            SQL);
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION like_literal(text) RETURNS text
            LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT
            AS $$ SELECT replace(replace(replace(unaccented($1), '\', '\\'), '%', '\%'), '_', '\_') $$
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS like_literal(text)');
        DB::statement('DROP FUNCTION IF EXISTS unaccented(text)');
    }
};
