<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Každé pravidlo v `tools/mysql-sql-rules.php` musí na něčem zabrat
 * (F3.3). Bez toho jde pravidlo napsat špatně — nebo ho smazat — a nikdo
 * si toho nevšimne: kontrola je zelená, protože v `app/` ta syntaxe není.
 *
 * Vzorek je tu u každého pravidla jmenovitě, takže nové pravidlo bez
 * vzorku tenhle test shodí.
 */
class MysqlSqlRulesTest extends TestCase
{
    /** @var array<string, string> pravidlo => dotaz, na kterém má zabrat */
    private const array SAMPLES = [
        'IFNULL()' => 'SELECT IFNULL(a, b) FROM t',
        'GROUP_CONCAT()' => 'SELECT GROUP_CONCAT(a) FROM t',
        'INET_ATON()/INET_NTOA()' => 'SELECT INET_ATON(a) FROM t',
        'CURDATE()' => 'SELECT CURDATE() FROM t',
        'SUBSTRING_INDEX()' => "SELECT SUBSTRING_INDEX(a, ',', 1) FROM t",
        'UNIX_TIMESTAMP()' => 'SELECT UNIX_TIMESTAMP(a) FROM t',
        'FROM_UNIXTIME()' => 'SELECT FROM_UNIXTIME(a) FROM t',
        'DATE_FORMAT()' => "SELECT DATE_FORMAT(a, '%Y') FROM t",
        'STR_TO_DATE()' => "SELECT STR_TO_DATE(a, '%Y') FROM t",
        'DATEDIFF()' => 'SELECT DATEDIFF(a, b) FROM t',
        'DATE_ADD()/DATE_SUB()' => 'SELECT DATE_ADD(a, 1) FROM t',
        'FIND_IN_SET()' => 'SELECT FIND_IN_SET(a, b) FROM t',
        'ON DUPLICATE KEY UPDATE' => 'INSERT INTO t VALUES (1) ON DUPLICATE KEY UPDATE a = 1',
        'AUTO_INCREMENT' => 'CREATE TABLE t (id INT AUTO_INCREMENT)',
        'LAST_INSERT_ID()' => 'SELECT LAST_INSERT_ID() FROM t',
        'proměnná @x :=' => 'SELECT @pv := 1 FROM t',
        'COLLATE utf8_*' => "SELECT a FROM t WHERE a COLLATE utf8_bin LIKE 'x'",
        'MONTH()/YEAR()' => 'SELECT MONTH(a) FROM t',
        'RAND()' => 'SELECT a FROM t ORDER BY RAND()',
        'IF(a, b, c)' => 'SELECT IF(a, 1, 0) FROM t',
        'LIMIT a, b' => 'SELECT a FROM t LIMIT 0, 10',
        'INTERVAL n UNIT' => 'SELECT a FROM t WHERE d > NOW() - INTERVAL 7 DAY',
        'zpětný apostrof' => 'SELECT a FROM `t`',
    ];

    private string $scratch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scratch = sys_get_temp_dir().'/freenetis-mysql-sql-'.bin2hex(random_bytes(6));
        mkdir($this->scratch.'/Domain', 0o777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->scratch));

        parent::tearDown();
    }

    public function test_every_rule_has_a_sample_and_catches_it(): void
    {
        /** @var array<string, array{pattern: string, instead: string}> $rules */
        $rules = require base_path('tools/mysql-sql-rules.php');

        $this->assertSame(array_keys($rules), array_keys(self::SAMPLES), 'Vzorky a pravidla se rozešly.');

        $lines = [];
        foreach (self::SAMPLES as $sample) {
            $lines[] = '            '.var_export($sample, true).',';
        }

        file_put_contents(
            $this->scratch.'/Domain/Samples.php',
            "<?php\n\nnamespace App\\Domain;\n\nclass Samples\n{\n    /** @return list<string> */\n    public function all(): array\n    {\n        return [\n"
            .implode("\n", $lines)
            ."\n        ];\n    }\n}\n",
        );

        $output = [];
        exec(sprintf('php %s %s 2>&1', escapeshellarg(base_path('tools/check-conventions.php')), escapeshellarg($this->scratch)), $output);
        $report = implode("\n", $output);

        foreach (array_keys($rules) as $rule) {
            $this->assertStringContainsString($rule.' je syntaxe MySQL', $report, 'Pravidlo nezabralo: '.$rule);
        }
    }

    /**
     * Tabulka v katalogu se generuje z týchž pravidel; když se rozejde,
     * čtou plán a kontrola dvě různá čísla.
     */
    public function test_the_catalogue_table_is_what_the_counter_measures(): void
    {
        $measured = [];
        exec(sprintf('php %s 2>&1', escapeshellarg(base_path('tools/count-mysql-sql.php'))), $measured);

        $catalogue = (string) file_get_contents(base_path('docs/porting/postgres-traps.md'));

        $this->assertStringContainsString(implode("\n", $measured), $catalogue);
    }
}
