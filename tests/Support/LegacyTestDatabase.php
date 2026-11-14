<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use App\Legacy\Schema\LegacySchema;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Stará databáze pro testy převodu: prázdná MariaDB `*_test`, do které si
 * test postaví jen tabulky, které potřebuje.
 *
 * **Jinou databázi neotevře.** Na stejném serveru leží kopie produkce
 * (`freenetis`) a tahle pomůcka na začátku každého testu maže všechny
 * tabulky.
 */
trait LegacyTestDatabase
{
    protected function setUpLegacyDatabase(): void
    {
        $name = Config::string('database.connections.'.LegacySchema::CONNECTION.'.database');

        if (! str_ends_with($name, '_test')) {
            throw new RuntimeException("Testy převodu smí jen do databáze *_test, ne do `{$name}`.");
        }

        // Manifest souborů a protokol importu patří vývojové instanci; test
        // si je založí stranou.
        $scratch = sys_get_temp_dir().'/freenetis-legacy-'.bin2hex(random_bytes(6));
        Config::set('freenetis.legacy_files_manifest', $scratch.'/files.json');
        Config::set('freenetis.legacy_protocol', $scratch.'/import-protocol.json');

        $this->server()->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8 COLLATE utf8_czech_ci");
        DB::purge(LegacySchema::CONNECTION);

        $legacy = DB::connection(LegacySchema::CONNECTION);
        $legacy->statement('SET FOREIGN_KEY_CHECKS = 0');

        // Výpis jen této databáze a mazání plně kvalifikovaným jménem v ní:
        // `getTableListing()` bez schématu vrací tabulky všech databází na
        // serveru — i kopie produkce.
        foreach ($legacy->getSchemaBuilder()->getTableListing($name, schemaQualified: false) as $table) {
            $legacy->statement("DROP TABLE `{$name}`.`{$table}`");
        }
    }

    /**
     * Soubor s rozhodnutími v dočasném adresáři, ne ten skutečný ve
     * `storage/` — ten patří vývojové instanci a test ho nesmí číst ani psát.
     */
    protected function scratchResolutions(): string
    {
        $path = sys_get_temp_dir().'/freenetis-resolutions-'.bin2hex(random_bytes(6)).'/resolutions.json';
        Config::set('freenetis.legacy_resolutions', $path);

        return $path;
    }

    /** Tabulka staré databáze, jak ji zakládá stará verze — `CREATE TABLE …`. */
    protected function legacyTable(string $definition): void
    {
        DB::connection(LegacySchema::CONNECTION)->statement($definition.' ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci');
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function legacyRows(string $table, array $rows): void
    {
        DB::connection(LegacySchema::CONNECTION)->table($table)->insert($rows);
    }

    protected function legacySchemaVersion(string $version = SchemaVersionCheck::EXPECTED): void
    {
        $this->legacyTable('CREATE TABLE config (name varchar(200) NOT NULL PRIMARY KEY, value text)');
        $this->legacyRows('config', [['name' => 'db_schema_version', 'value' => $version]]);
    }

    private function server(): PDO
    {
        $prefix = 'database.connections.'.LegacySchema::CONNECTION.'.';

        return new PDO(
            sprintf('mysql:host=%s;port=%s', Config::string($prefix.'host'), Config::string($prefix.'port')),
            Config::string($prefix.'username'),
            Config::string($prefix.'password'),
        );
    }
}
