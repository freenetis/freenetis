<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Kontrola konvencí (kapitola 6) hlídá, co žádný hotový nástroj nezná,
 * a shazuje build — takže musí být vidět, že opravdu vidí.
 *
 * Měřila jen `ClassMethod` a porovnávala jména tříd tak, jak jsou
 * napsaná: dlouhá uzávěrka, plně kvalifikované jméno fasády a dotaz
 * modelem v controlleru jí tím procházely.
 *
 * Od F3.3 hlídá i syntaxi MySQL v dotazech, a tam se musí poznat, co je
 * dotaz a co česká věta.
 */
class ConventionsCheckTest extends TestCase
{
    private string $scratch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scratch = sys_get_temp_dir().'/freenetis-conventions-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->scratch));

        parent::tearDown();
    }

    public function test_it_measures_a_closure_as_well_as_a_method(): void
    {
        $body = str_repeat("    \$x = 1;\n", 45);
        $this->file('Domain/Long.php', "<?php\n\nnamespace App\\Domain;\n\nclass Long\n{\n    public function run(): void\n    {\n        \$f = function (): void {\n{$body}        };\n    }\n}\n");

        $this->assertStringContainsString('uzávěrka', $this->check());
    }

    public function test_it_sees_a_facade_written_out_in_full(): void
    {
        $this->file('Domain/Full.php', "<?php\n\nnamespace App\\Domain;\n\nclass Full\n{\n    public function run(): void\n    {\n        \\Illuminate\\Support\\Facades\\Session::get('user');\n    }\n}\n");

        $this->assertStringContainsString('Illuminate\Support\Facades\Session::', $this->check());
    }

    /** Do databáze se z controlleru chodí přes modely a vazby — ale ne přes `DB`. */
    public function test_a_controller_may_ask_a_model_for_a_query(): void
    {
        $this->file('Http/Controllers/Probe.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Models\\User;\n\nclass Probe\n{\n    public function show(): void\n    {\n        User::query()->first();\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    public function test_it_sees_raw_sql_a_controller_writes_itself(): void
    {
        $this->file('Http/Controllers/Raw.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse Illuminate\\Support\\Facades\\DB;\n\nclass Raw\n{\n    public function show(): void\n    {\n        DB::table('users')->first();\n    }\n}\n");

        $this->assertStringContainsString('Facades\DB', $this->check());
    }

    public function test_a_controller_may_still_name_a_model_for_its_type_and_its_class(): void
    {
        $this->file('Http/Controllers/Typed.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Models\\User;\n\nclass Typed\n{\n    public function show(User \$user): string\n    {\n        return User::class;\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    public function test_it_sees_mysql_syntax_in_a_query(): void
    {
        $this->file('Domain/Queries/Old.php', "<?php\n\nnamespace App\\Domain\\Queries;\n\nclass Old\n{\n    public function sql(): string\n    {\n        return 'SELECT IFNULL(a, b) FROM t';\n    }\n}\n");

        $this->assertStringContainsString('IFNULL() je syntaxe MySQL', $this->check());
    }

    public function test_it_sees_mysql_syntax_in_a_query_that_has_a_variable_in_it(): void
    {
        $this->file('Domain/Queries/Built.php', "<?php\n\nnamespace App\\Domain\\Queries;\n\nclass Built\n{\n    public function sql(string \$table): string\n    {\n        return \"SELECT GROUP_CONCAT(name) FROM `{\$table}` LIMIT 0, 10\";\n    }\n}\n");

        $output = $this->check();

        $this->assertStringContainsString('GROUP_CONCAT()', $output);
        $this->assertStringContainsString('zpětný apostrof', $output);
        $this->assertStringContainsString('LIMIT a, b', $output);
    }

    /**
     * `IF(` i zpětný apostrof se v hlášce pro uživatele nebo v dokumentaci
     * objeví běžně; chyba je to jen v dotazu.
     */
    public function test_it_leaves_prose_alone(): void
    {
        $this->file('Domain/Prose.php', "<?php\n\nnamespace App\\Domain;\n\nclass Prose\n{\n    public function says(): string\n    {\n        return 'Rozhodni o tom v průvodci `freenetis:migrate-from-legacy`, IF(ten průvodce, doběhl, jinak znovu).';\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    /** Vrstva převodu se ptá staré databáze, takže tam je to správná syntaxe. */
    public function test_the_conversion_may_quote_an_identifier_the_mysql_way(): void
    {
        $this->file('Legacy/Checks/Asks.php', "<?php\n\nnamespace App\\Legacy\\Checks;\n\nclass Asks\n{\n    public function sql(): string\n    {\n        return 'SELECT COUNT(*) FROM `members` WHERE name COLLATE utf8_bin LIKE ?';\n    }\n}\n");

        $this->assertStringContainsString('0 chyb', $this->check());
    }

    /**
     * Výjimka je jen na syntaxi, kterou to spojení potřebuje. `app/Legacy`
     * píše syrové SQL i do Postgresu (`Import`, `Verify`), takže `IFNULL`
     * nebo `CURDATE()` jsou chyba i tam.
     */
    public function test_the_conversion_may_not_write_mysql_for_postgres(): void
    {
        $this->file('Legacy/Import/Writes.php', "<?php\n\nnamespace App\\Legacy\\Import;\n\nclass Writes\n{\n    public function sql(): string\n    {\n        return 'UPDATE accounts SET balance = IFNULL(s.total, 0) FROM s WHERE s.id = accounts.id';\n    }\n}\n");

        $this->assertStringContainsString('IFNULL() je syntaxe MySQL', $this->check());
    }

    private function file(string $path, string $contents): void
    {
        $full = $this->scratch.'/'.$path;

        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0o777, true);
        }

        file_put_contents($full, $contents);
    }

    private function check(): string
    {
        $output = [];
        exec(sprintf('php %s %s 2>&1', escapeshellarg(base_path('tools/check-conventions.php')), escapeshellarg($this->scratch)), $output);

        return implode("\n", $output);
    }
}
