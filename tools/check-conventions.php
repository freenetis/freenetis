<?php

declare(strict_types=1);

/**
 * Hlídá tři pravidla, která žádný hotový nástroj nezná: délku metody,
 * hranice mezi vrstvami (kapitola 6) a syntaxi MySQL v dotazech (F3.3).
 *
 *     php tools/check-conventions.php [adresář]
 *
 * Bez argumentu kontroluje `app/`; adresář bere test, který kontrolu
 * samotnou zkouší na nastrčených souborech.
 *
 * Pravidlo, které hlídá jen dohoda, se do roka přestane dodržovat — proto
 * tohle běží v CI a shazuje build.
 */

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

require __DIR__.'/../vendor/autoload.php';

/** Metoda se vejde na obrazovku. Číslo potvrdí nebo posune fáze 4. */
const MAX_METHOD_LINES = 40;

/** Cíl, ne závora: překročení je upozornění, ne chyba. */
const FILE_LINES_WARNING = 300;

/**
 * Co která vrstva nesmí znát. Klíč je prefix cesty pod `app/`.
 *
 * `imports` jsou zakázané `use`, `classes` jména tříd ve statickém volání
 * (po rozpuštění aliasů, takže zabírají i plně kvalifikovaná jména zapsaná
 * rovnou ve volání) a `functions` globální funkce. Rozdíl mezi `imports`
 * a `classes` je potřeba: controller model importovat smí — pro typ
 * parametru a `::class` —, ale dotaz jím položit ne.
 *
 * @var array<string, array{imports: list<string>, classes: list<string>, functions: list<string>, why: string}>
 */
const LAYERS = [
    'Domain' => [
        'imports' => [
            'Illuminate\\Http\\',
            'Illuminate\\Support\\Facades\\Request',
            'Illuminate\\Support\\Facades\\Session',
            'Illuminate\\Support\\Facades\\Auth',
            'Illuminate\\Support\\Facades\\Cookie',
        ],
        'classes' => [
            'Illuminate\\Http\\',
            'Illuminate\\Support\\Facades\\Request',
            'Illuminate\\Support\\Facades\\Session',
            'Illuminate\\Support\\Facades\\Auth',
            'Illuminate\\Support\\Facades\\Cookie',
        ],
        'functions' => ['request', 'session', 'auth', 'cookie'],
        'why' => 'doména o HTTP neví, jinak ji nejde testovat bez bootování aplikace',
    ],
    'Http' => [
        'imports' => ['Illuminate\\Support\\Facades\\DB'],
        'classes' => ['Illuminate\\Support\\Facades\\DB', 'App\\Models\\'],
        'functions' => [],
        'why' => 'controller nedělá SQL — čtení patří do query objektu, zápis do doménové akce',
    ],
    'Ui' => [
        'imports' => ['App\\Domain\\'],
        'classes' => ['App\\Domain\\'],
        'functions' => [],
        'why' => 'app/Ui staví tvar odpovědi, doménová pravidla do něj nepatří',
    ],
];

/**
 * Syntaxe, která v Postgresu neexistuje, nebo tam znamená něco jiného.
 * Katalog s čísly a s tím, co se píše místo toho, je
 * `docs/porting/postgres-traps.md`.
 *
 * `sql` říká, že vzor se hlásí jen v řetězci, který vypadá jako dotaz —
 * `IF(`, `LIMIT 1, 2` ani zpětný apostrof samy o sobě chyba nejsou.
 *
 * @var array<string, array{pattern: string, instead: string, sql?: true}>
 */
const MYSQL_SQL = [
    'IFNULL()' => ['pattern' => '/IFNULL\s*\(/i', 'instead' => 'COALESCE()'],
    'GROUP_CONCAT()' => ['pattern' => '/GROUP_CONCAT\s*\(/i', 'instead' => 'string_agg() s ORDER BY'],
    'INET_ATON()/INET_NTOA()' => ['pattern' => '/INET_[AN]TO[NA]\s*\(/i', 'instead' => 'nic — adresa je `inet`'],
    'CURDATE()' => ['pattern' => '/CURDATE\s*\(/i', 'instead' => 'CURRENT_DATE'],
    'SUBSTRING_INDEX()' => ['pattern' => '/SUBSTRING_INDEX\s*\(/i', 'instead' => 'split_part()'],
    'UNIX_TIMESTAMP()' => ['pattern' => '/UNIX_TIMESTAMP\s*\(/i', 'instead' => 'EXTRACT(EPOCH FROM …)'],
    'DATE_FORMAT()' => ['pattern' => '/DATE_FORMAT\s*\(/i', 'instead' => 'to_char() — jiný jazyk formátu'],
    'STR_TO_DATE()' => ['pattern' => '/STR_TO_DATE\s*\(/i', 'instead' => 'to_date()'],
    'DATEDIFF()' => ['pattern' => '/DATEDIFF\s*\(/i', 'instead' => 'rozdíl dat (`a::date - b::date`)'],
    'DATE_ADD()/DATE_SUB()' => ['pattern' => '/DATE_(?:ADD|SUB)\s*\(/i', 'instead' => "± INTERVAL '…'"],
    'FIND_IN_SET()' => ['pattern' => '/FIND_IN_SET\s*\(/i', 'instead' => 'x = ANY(string_to_array(s, \',\'))'],
    'RAND()' => ['pattern' => '/\bRAND\s*\(\s*\)/i', 'instead' => 'random()'],
    'MONTH()/YEAR()' => ['pattern' => '/\b(?:MONTH|YEAR)\s*\(/i', 'instead' => 'EXTRACT(MONTH FROM …)'],
    'ON DUPLICATE KEY UPDATE' => ['pattern' => '/ON\s+DUPLICATE\s+KEY/i', 'instead' => 'ON CONFLICT (…) DO UPDATE'],
    'COLLATE utf8_*' => ['pattern' => '/COLLATE\s+utf8/i', 'instead' => 'kolace `cs-CZ-x-icu`, nebo typ `citext`'],
    'AUTO_INCREMENT' => ['pattern' => '/AUTO_INCREMENT/i', 'instead' => 'identita sloupce, hodnotu vrací RETURNING'],
    'IF(a, b, c)' => ['pattern' => '/(?<![_A-Za-z])IF\s*\([^();]{0,200},/i', 'instead' => 'CASE WHEN a THEN b ELSE c END', 'sql' => true],
    'LIMIT a, b' => ['pattern' => '/LIMIT\s+[^\s,;]+\s*,/i', 'instead' => 'LIMIT b OFFSET a', 'sql' => true],
    'INTERVAL n UNIT' => ['pattern' => '/INTERVAL\s+[^\s\']+\s+(?:DAY|MONTH|YEAR|HOUR|MINUTE|SECOND|WEEK)/i', 'instead' => "INTERVAL 'n unit'", 'sql' => true],
    'zpětný apostrof' => ['pattern' => '/`/', 'instead' => 'dvojité uvozovky', 'sql' => true],
];

/** Vrstva, která se ptá staré databáze MySQL — tam je ta syntaxe správná. */
const ASKS_MYSQL = 'Legacy/';

/**
 * Poznají dotaz od ostatních řetězců. Velká písmena jsou součást vzoru:
 * SQL se v tomhle repozitáři píše velkými, zatímco „from" v české větě
 * nebo ve jménu příkazu (`freenetis:migrate-from-legacy`) malými — jinak
 * by se do kontroly pletly hlášky pro uživatele.
 */
const SQL_WORDS = '/\b(?:SELECT|INSERT\s+INTO|UPDATE|DELETE\s+FROM|FROM|WHERE|JOIN|GROUP\s+BY|ORDER\s+BY|HAVING)\b/';

/**
 * Literální části interpolovaného řetězce slepené k sobě; dosazené výrazy
 * kontrolu nezajímají, jde o napsanou syntaxi.
 */
function literal(InterpolatedString $string): string
{
    $text = '';
    foreach ($string->parts as $part) {
        if ($part instanceof InterpolatedStringPart) {
            $text .= $part->value;
        }
    }

    return $text;
}

$root = dirname(__DIR__);
$scanned = isset($argv[1]) && is_string($argv[1]) ? rtrim($argv[1], '/') : $root.'/app';
$parser = (new ParserFactory)->createForNewestSupportedVersion();
$finder = new NodeFinder;

$errors = [];
$warnings = [];

$files = new RegexIterator(
    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scanned)),
    '/\.php$/'
);

/** @var SplFileInfo $file */
foreach ($files as $file) {
    $path = $file->getPathname();
    $relative = str_starts_with($path, $root.'/') ? substr($path, strlen($root) + 1) : $path;
    $inside = substr($path, strlen($scanned) + 1);
    $code = (string) file_get_contents($path);

    // Aliasy se rozpustí na plná jména, takže `Session::get()` po `use`
    // i `\Illuminate\Support\Facades\Session::get()` zapsané rovnou ve
    // volání vypadají pro kontrolu stejně.
    $traverser = new NodeTraverser(new NameResolver);
    $ast = $traverser->traverse($parser->parse($code) ?? []);

    $lines = substr_count($code, "\n") + 1;
    if ($lines > FILE_LINES_WARNING) {
        $warnings[] = sprintf('%s má %d řádků (cíl je %d)', $relative, $lines, FILE_LINES_WARNING);
    }

    // Uzávěrky se měří taky: dvousetřádková uzávěrka uvnitř pětiřádkové
    // metody je přesně `callback.php`, kvůli kterému se přepisuje.
    /** @var list<FunctionLike> $functions */
    $functions = $finder->find($ast, static fn (Node $node): bool => $node instanceof ClassMethod
        || $node instanceof Closure
        || $node instanceof ArrowFunction);

    foreach ($functions as $function) {
        $length = $function->getEndLine() - $function->getStartLine() + 1;

        if ($length <= MAX_METHOD_LINES) {
            continue;
        }

        $errors[] = sprintf(
            '%s:%d — %s má %d řádků, limit je %d. Co se nevejde, patří do doménové akce nebo query objektu.',
            $relative,
            $function->getStartLine(),
            $function instanceof ClassMethod ? 'metoda '.$function->name->toString().'()' : 'uzávěrka',
            $length,
            MAX_METHOD_LINES,
        );
    }

    if (! str_starts_with($inside, ASKS_MYSQL)) {
        /** @var list<String_|InterpolatedString> $strings */
        $strings = $finder->find($ast, static fn (Node $node): bool => $node instanceof String_
            || $node instanceof InterpolatedString);

        foreach ($strings as $string) {
            $text = $string instanceof String_ ? $string->value : literal($string);
            $looksLikeSql = preg_match(SQL_WORDS, $text) === 1;

            foreach (MYSQL_SQL as $name => $rule) {
                if (($rule['sql'] ?? false) && ! $looksLikeSql) {
                    continue;
                }

                if (preg_match($rule['pattern'], $text) === 1) {
                    $errors[] = sprintf('%s:%d — %s je syntaxe MySQL; v Postgresu %s (docs/porting/postgres-traps.md)',
                        $relative, $string->getStartLine(), $name, $rule['instead']);
                }
            }
        }
    }

    foreach (LAYERS as $layer => $rule) {
        if (! str_starts_with($inside, $layer.'/')) {
            continue;
        }

        /** @var list<Use_> $uses */
        $uses = $finder->findInstanceOf($ast, Use_::class);
        foreach ($uses as $use) {
            foreach ($use->uses as $useUse) {
                $name = $useUse->name->toString();
                foreach ($rule['imports'] as $forbidden) {
                    if (str_starts_with($name, $forbidden)) {
                        $errors[] = sprintf('%s:%d — %s importuje %s; %s',
                            $relative, $use->getStartLine(), $layer, $name, $rule['why']);
                    }
                }
            }
        }

        /** @var list<FuncCall|StaticCall> $calls */
        $calls = $finder->find($ast, static fn (Node $node): bool => $node instanceof FuncCall || $node instanceof StaticCall);
        foreach ($calls as $call) {
            $name = $call instanceof FuncCall ? $call->name : $call->class;

            if (! $name instanceof Node\Name) {
                continue;
            }

            $used = $name->toString();
            $forbidden = $call instanceof FuncCall
                ? in_array($used, $rule['functions'], true)
                : array_filter($rule['classes'], static fn (string $prefix): bool => $used === $prefix || str_starts_with($used, $prefix)) !== [];

            if ($forbidden) {
                $errors[] = sprintf('%s:%d — %s používá %s; %s',
                    $relative, $call->getStartLine(), $layer,
                    $call instanceof StaticCall ? $used.'::' : $used.'()',
                    $rule['why']);
            }
        }
    }
}

sort($errors);
sort($warnings);

foreach ($warnings as $warning) {
    echo "upozornění: {$warning}\n";
}

foreach ($errors as $error) {
    echo "CHYBA: {$error}\n";
}

echo sprintf("\nkontrola konvencí: %d chyb, %d upozornění\n", count($errors), count($warnings));

exit($errors === [] ? 0 : 1);
