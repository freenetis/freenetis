<?php

declare(strict_types=1);

/**
 * Hlídá tři pravidla, která žádný hotový nástroj nezná: délku metody,
 * hranice mezi vrstvami (kapitola 6) a syntaxi MySQL v dotazech (F3.3).
 *
 *     php tools/check-conventions.php [adresář]
 *
 * Bez argumentu kontroluje `app/` a `database/migrations/` — v migracích
 * stojí syrové SQL a `AUTO_INCREMENT` nebo `COLLATE utf8` by se tam dostaly
 * nejsnáz. Délku metody a hranice vrstev měří jen `app/`. Adresář v argumentu
 * bere test, který kontrolu samotnou zkouší na nastrčených souborech; tam
 * platí všechna pravidla.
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
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/sql-strings.php';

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
 * Vrstva, která se ptá staré databáze MySQL. Neplatí tam pravidla označená
 * `legacyOk` — zpětné apostrofy a `COLLATE utf8_bin` jsou pro to spojení
 * správná syntaxe. Ostatní platí: `app/Legacy/Import` i `Verify` píšou
 * syrové SQL taky do Postgresu.
 */
const ASKS_MYSQL = 'Legacy/';

$root = dirname(__DIR__);

/** @var array<string, bool> adresář => platí v něm i délka a vrstvy? */
$roots = isset($argv[1]) && is_string($argv[1])
    ? [rtrim($argv[1], '/') => true]
    : [$root.'/app' => true, $root.'/database/migrations' => false];

$rules = require __DIR__.'/mysql-sql-rules.php';
$parser = (new ParserFactory)->createForNewestSupportedVersion();
$finder = new NodeFinder;

$errors = [];
$warnings = [];

$files = [];
foreach ($roots as $scanned => $codeRules) {
    if (! is_dir($scanned)) {
        continue;
    }

    /** @var SplFileInfo $file */
    foreach (new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scanned)), '/\.php$/') as $file) {
        $files[] = [$file->getPathname(), substr($file->getPathname(), strlen($scanned) + 1), $codeRules];
    }
}

foreach ($files as [$path, $inside, $codeRules]) {
    $relative = str_starts_with($path, $root.'/') ? substr($path, strlen($root) + 1) : $path;
    $code = (string) file_get_contents($path);

    // Aliasy se rozpustí na plná jména, takže `Session::get()` po `use`
    // i `\Illuminate\Support\Facades\Session::get()` zapsané rovnou ve
    // volání vypadají pro kontrolu stejně.
    $traverser = new NodeTraverser(new NameResolver);
    $ast = $traverser->traverse($parser->parse($code) ?? []);

    $lines = substr_count($code, "\n") + 1;
    if ($codeRules && $lines > FILE_LINES_WARNING) {
        $warnings[] = sprintf('%s má %d řádků (cíl je %d)', $relative, $lines, FILE_LINES_WARNING);
    }

    // Uzávěrky se měří taky: dvousetřádková uzávěrka uvnitř pětiřádkové
    // metody je přesně `callback.php`, kvůli kterému se přepisuje.
    /** @var list<FunctionLike> $functions */
    $functions = $codeRules ? $finder->find($ast, static fn (Node $node): bool => $node instanceof ClassMethod
        || $node instanceof Closure
        || $node instanceof ArrowFunction) : [];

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

    $asksMysql = str_starts_with($inside, ASKS_MYSQL);

    foreach (writtenStrings($ast, $finder) as $expression) {
        $text = written($expression);
        $sql = looksLikeSql($text);

        foreach ($rules as $name => $rule) {
            if ($asksMysql && ($rule['legacyOk'] ?? false)) {
                continue;
            }

            if (($rule['ambiguous'] ?? false) && ! $sql) {
                continue;
            }

            if (preg_match($rule['pattern'], $text) === 1) {
                $errors[] = sprintf('%s:%d — %s je syntaxe MySQL; v Postgresu %s (docs/porting/postgres-traps.md)',
                    $relative, $expression->getStartLine(), $name, $rule['instead']);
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
