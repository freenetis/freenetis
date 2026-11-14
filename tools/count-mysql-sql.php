<?php

declare(strict_types=1);

/**
 * Spočítá syntaxi MySQL v dotazech staré verze a vypíše tabulku pro
 * `docs/porting/postgres-traps.md`.
 *
 *     php tools/count-mysql-sql.php            # vypíše tabulku
 *     php tools/count-mysql-sql.php --write    # zapíše ji do katalogu
 *
 * Měří **touž** sadou pravidel a týmž čtením řetězců, jakými kontrola
 * konvencí hlídá nový kód (`tools/mysql-sql-rules.php`,
 * `tools/sql-strings.php`) — jinak by čísla v katalogu a to, co kontrola
 * zakazuje, mluvily o dvou různých věcech.
 *
 * Počítá se **výskyt v napsaném řetězci**, ne řádek a ne komentář: dotaz
 * sestavený konkatenací se bere jako jeden řetězec, takže `LIMIT ".$a.",
 * ".$b` se počítá jednou.
 */

use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/sql-strings.php';

/**
 * Soubory, které zanikají s rozhodnutím o rozsahu (kapitola 8), takže
 * jejich dotazy se nikam neportují. Porovnává se jméno souboru.
 *
 * @var list<string>
 */
const DROPPED = [
    'members_traffic',          // modul ulogd/traffic (8.2)
    'ip_addresses_traffic',     // tabulka ulogd (8.2)
    'ulog2_ct',                 // tabulka ulogd (8.2)
    'traffic',                  // controller modulu ulogd (8.2)
    'phone_',                   // telefonní agenda (8.2)
    'private_phone_contact',    // telefonní agenda (8.2)
    'device_autobackup',        // zálohování konfigurací (8.2)
    'eon',                      // integrace E.ON (8.2)
    'vtiger',                   // integrace vTiger (8.2)
    'invoice_template',         // šablony faktur (8.2)
    'api_account_device',       // mobilní aplikace (8.2)
    'acl', 'aco', 'axo', 'aro_group',  // správa oprávnění → spatie (8.2)
    'ssh',                      // konzole v prohlížeči (8.2)
    'office',                   // slučuje se do keys (8.1)
    'cgi', 'iptv', 'bth', 'cash',  // zaniká bez rozhodnutí (8.2, 8.4)
    'stats',                    // přepisuje se od nuly (8.1)
    'network_map',              // přepisuje se na Leaflet (8.1)
    'js.php', 'json.php',       // zaniká automaticky (8.4)
    'ExcelWriterXML',           // zápis XLS pro exporty, které se ruší (8.2, 8.4)
    'SqlScriptParser',          // pouští `db_upgrades`, které zanikají (8.4)
    'installation.php',         // instalátor → `freenetis:install` (8.4, fáze 8)
    'setup_config.php',         // instalátor (8.4)
    'unit_tester',              // zaniká automaticky (8.4)
];

/**
 * Pozor na smysl seznamu: jde o **funkci, která zaniká**, ne o soubor, který
 * se jen přesune. `Filter_form` nebo `Settings` v něm proto nejsou — jejich
 * dotazy mají v nové verzi následovníka (gridový filtr, tabulka `settings`),
 * takže se portují, i když ta třída zmizí.
 */

/** Značky, mezi které tabulka v katalogu patří. */
const TABLE_BEGIN = '<!-- tabulka: php tools/count-mysql-sql.php --write -->';

const TABLE_END = '<!-- /tabulka -->';

$rules = require __DIR__.'/mysql-sql-rules.php';
$parser = (new ParserFactory)->createForNewestSupportedVersion();
$finder = new NodeFinder;

$legacy = dirname(__DIR__).'/application';
$counts = array_fill_keys(array_keys($rules), ['total' => 0, 'stays' => 0, 'example' => null]);
$unparsed = [];
$files = 0;

/** @var SplFileInfo $file */
foreach (new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($legacy)), '/\.php$/') as $file) {
    $path = $file->getPathname();
    if (str_contains($path, '/vendors/')) {
        continue;
    }

    $name = basename($path);
    $dropped = array_filter(DROPPED, static fn (string $gone): bool => str_contains($name, $gone)) !== [];
    $relative = 'application/'.substr($path, strlen($legacy) + 1);

    try {
        $ast = $parser->parse((string) file_get_contents($path)) ?? [];
    } catch (Throwable) {
        $unparsed[] = $relative;

        continue;
    }

    $files++;

    foreach (writtenStrings($ast, $finder) as $expression) {
        $text = written($expression);
        $sql = looksLikeSql($text);

        foreach ($rules as $rule => $definition) {
            if (($definition['ambiguous'] ?? false) && ! $sql) {
                continue;
            }

            $hits = preg_match_all($definition['pattern'], $text);
            if ($hits < 1) {
                continue;
            }

            $counts[$rule]['total'] += $hits;

            if (! $dropped) {
                $counts[$rule]['stays'] += $hits;
                $counts[$rule]['example'] ??= $relative.':'.$expression->getStartLine();
            }
        }
    }
}

uasort($counts, static fn (array $a, array $b): int => $b['stays'] <=> $a['stays'] ?: $b['total'] <=> $a['total']);

$table = "| vzor staré verze | v Postgresu | celkem | zůstává | dotaz od řádku |\n| --- | --- | --- | --- | --- |\n";

foreach ($counts as $rule => $count) {
    $table .= sprintf(
        "| `%s` | %s | %d | **%d** | %s |\n",
        $rule,
        $rules[$rule]['instead'],
        $count['total'],
        $count['stays'],
        $count['example'] === null ? '—' : '`'.$count['example'].'`',
    );
}

$table .= sprintf("\nMěřeno nad %d soubory `application/` (bez `vendors/`)", $files);
$table .= $unparsed === []
    ? ".\n"
    : sprintf(", %d se nepodařilo přečíst (`%s`).\n", count($unparsed), implode('`, `', $unparsed));

$catalogue = dirname(__DIR__).'/docs/porting/postgres-traps.md';
$write = in_array('--write', $argv, true);

if (! $write) {
    echo $table;

    exit(0);
}

$text = (string) file_get_contents($catalogue);
$updated = preg_replace(
    '/(?<='.preg_quote(TABLE_BEGIN, '/').'\n)[\s\S]*?(?='.preg_quote(TABLE_END, '/').')/',
    $table,
    $text,
);

if (! is_string($updated) || $updated === $text && ! str_contains($text, $table)) {
    fwrite(STDERR, 'V katalogu chybí značky '.TABLE_BEGIN.' a '.TABLE_END.".\n");

    exit(1);
}

file_put_contents($catalogue, $updated);
echo "zapsáno do docs/porting/postgres-traps.md\n";
