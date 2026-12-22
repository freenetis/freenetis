<?php

declare(strict_types=1);

/**
 * Counts MySQL syntax in legacy queries for `docs/porting/postgres-traps.md`.
 *
 *     php tools/count-mysql-sql.php            # prints the table
 *     php tools/count-mysql-sql.php --write    # writes it into the catalogue
 *
 * Uses the rules and string reading of the conventions check
 * (`tools/mysql-sql-rules.php`, `tools/sql-strings.php`), so the catalogue
 * and the check measure the same thing. An occurrence is counted per written
 * string: a concatenated query is one string.
 */

use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/sql-strings.php';

/**
 * Files dropped by the scope decision, whose queries are not ported; matched
 * by file name.
 *
 * @var list<string>
 */
const DROPPED = [
    'members_traffic',          // ulogd/traffic module
    'ip_addresses_traffic',     // ulogd table
    'ulog2_ct',                 // ulogd table
    'traffic',                  // ulogd module controller
    'phone_',                   // phone agenda
    'private_phone_contact',    // phone agenda
    'device_autobackup',        // configuration backups
    'eon',                      // E.ON integration
    'vtiger',                   // vTiger integration
    'invoice_template',         // invoice templates
    'api_account_device',       // mobile application
    'acl', 'aco', 'axo', 'aro_group',  // permission administration, replaced by spatie
    'ssh',                      // in-browser console
    'office',                   // merged into keys
    'cgi', 'iptv', 'bth', 'cash',  // dropped without a decision
    'stats',                    // rewritten from scratch
    'network_map',              // rewritten on Leaflet
    'js.php', 'json.php',       // dropped automatically
    'ExcelWriterXML',           // XLS writer for exports that are dropped
    'SqlScriptParser',          // runs `db_upgrades`, which are dropped
    'installation.php',         // installer, replaced by `freenetis:install`
    'setup_config.php',         // installer
    'unit_tester',              // dropped automatically
];

/**
 * Lists features that go away, not files that merely move: `Filter_form` and
 * `Settings` are absent because their queries have a successor and are ported.
 */

/** Markers the table sits between in the catalogue. */
const TABLE_BEGIN = '<!-- tabulka: php tools/count-mysql-sql.php --write -->';

const TABLE_END = '<!-- /tabulka -->';

/** The legacy code opens PHP with `<?` too, which PHP reads only where `short_open_tag` is on. */
function withLongTags(string $code): string
{
    return (string) preg_replace('/<\?(?!php|=|xml)/i', '<?php ', $code);
}

$rules = require __DIR__.'/mysql-sql-rules.php';
$parser = (new ParserFactory)->createForNewestSupportedVersion();
$finder = new NodeFinder;

$legacy = dirname(__DIR__).'/application';
$counts = array_fill_keys(array_keys($rules), ['total' => 0, 'stays' => 0, 'example' => null]);
$unparsed = [];
$files = 0;

$paths = array_keys(iterator_to_array(new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($legacy)), '/\.php$/')));
sort($paths, SORT_STRING);

foreach ($paths as $path) {
    if (str_contains($path, '/vendors/')) {
        continue;
    }

    $name = basename($path);
    $dropped = array_filter(DROPPED, static fn (string $gone): bool => str_contains($name, $gone)) !== [];
    $relative = 'application/'.substr($path, strlen($legacy) + 1);

    try {
        $ast = $parser->parse(withLongTags((string) file_get_contents($path))) ?? [];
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
