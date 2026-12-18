<?php
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

use PHPUnit\Framework\TestCase;

/**
 * Checks the merged upgrade to 1.2.0 (#1329): from which versions it may be
 * run, which version it skips and the shape of its query list.
 *
 * The upgrade file is read in another PHP process, so that its callback is
 * not declared in this one, where the database upgrade may require the file.
 */
class Upgrade_1_2_0Test extends TestCase
{
    const VERSION = '1.2.0';

    /**
     * @var array definitions of the upgrade file
     */
    private static $upgrade;

    public static function setUpBeforeClass(): void
    {
        $file = realpath(__DIR__ . '/../../db_upgrades/upgrade_' . self::VERSION . '.php');

        $code = 'define("SYSPATH", 1); function __($t) { return $t; }'
                . ' require ' . var_export($file, TRUE) . ';'
                . ' echo json_encode(array('
                . '"only_from" => $upgrade_enabled_only_from,'
                . '"equal_to" => $upgrade_equal_to,'
                . '"sql" => $upgrade_sql,'
                . '"after" => function_exists("upgrade_1_2_0_after"),'
                . '"before" => function_exists("upgrade_1_2_0_before")));';

        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code));

        self::$upgrade = json_decode((string) $output, TRUE);
    }

    public function testFileDefinesOnlyThisUpgrade(): void
    {
        $this->assertIsArray(self::$upgrade, 'upgrade file cannot be read');
        $this->assertSame(array(self::VERSION), array_keys(self::$upgrade['only_from']));
        $this->assertSame(array(self::VERSION), array_keys(self::$upgrade['equal_to']));
        $this->assertSame(array(self::VERSION), array_keys(self::$upgrade['sql']));
    }

    public function testEnabledFromAll11VersionsAndLastAlpha(): void
    {
        $only_from = self::$upgrade['only_from'][self::VERSION];

        // every released 1.1.* version
        for ($i = 0; $i <= 28; $i++)
        {
            $this->assertContains('1.1.' . $i, $only_from);
        }
        // the last developer release
        $this->assertContains('1.2.0~alpha35', $only_from);

        // older developer releases must go through 1.2.0~alpha35 first
        for ($i = 2; $i <= 34; $i++)
        {
            $this->assertNotContains('1.2.0~alpha' . $i, $only_from);
        }
        // no 1.0.* version (upgrade 1.1.0 comes first)
        foreach ($only_from as $version)
        {
            $this->assertMatchesRegularExpression(
                    '/^(1\.1\.\d+|1\.2\.0~alpha35)$/', $version
            );
        }
    }

    public function testLastAlphaIsEqual(): void
    {
        $this->assertSame(
                array('1.2.0~alpha35'),
                self::$upgrade['equal_to'][self::VERSION]
        );
    }

    public function testQueriesFormOneList(): void
    {
        $sql = self::$upgrade['sql'][self::VERSION];

        $this->assertNotEmpty($sql);
        // an interrupted upgrade continues from the index of a query
        $this->assertSame(range(0, count($sql) - 1), array_keys($sql));

        foreach ($sql as $query)
        {
            $this->assertIsString($query);
            $this->assertNotSame('', trim($query));
        }
    }

    public function testCallbacks(): void
    {
        // escaping of stored comments (#1232), formerly 1.2.0~alpha34
        $this->assertTrue(self::$upgrade['after']);
        $this->assertFalse(self::$upgrade['before']);
    }

    public function testNoDeveloperUpgradeOfThisVersionLeft(): void
    {
        $this->assertSame(
                array(),
                glob(__DIR__ . '/../../db_upgrades/upgrade_' . self::VERSION . '~*.php')
        );
    }
}
