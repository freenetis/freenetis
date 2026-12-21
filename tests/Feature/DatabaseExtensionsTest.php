<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Without this test a missing extension would show only as a migration
 * failing halfway, and on somebody else's installation only at the conversion.
 */
final class DatabaseExtensionsTest extends TestCase
{
    use RefreshDatabase, RunsAsMaintenance;

    #[DataProvider('extensions')]
    public function test_it_installs_every_extension_the_baseline_needs(string $extension): void
    {
        $installed = DB::select(
            'SELECT 1 FROM pg_extension WHERE extname = ?', [$extension]
        );

        $this->assertNotEmpty($installed);
    }

    /** @return array<string, array{string}> */
    public static function extensions(): array
    {
        return [
            'postgis' => ['postgis'],
            'citext' => ['citext'],
            'unaccent' => ['unaccent'],
            'pg_trgm' => ['pg_trgm'],
        ];
    }

    public function test_it_builds_the_postgres_types_blueprint_does_not_know(): void
    {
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

        $this->assertSame(
            ['login' => 'citext', 'network' => 'cidr'],
            collect($types)->pluck('type', 'name')->all(),
        );

        Schema::drop('type_macro_probe');
    }
}
