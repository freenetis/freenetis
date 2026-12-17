<?php

declare(strict_types=1);

/**
 * Guards the rules no ready-made tool knows: the length of a method, the
 * borders between layers, MySQL syntax in queries, where a permission name
 * may be written and which controllers the frontend's routes may name.
 *
 *     php tools/check-conventions.php [directory]
 *
 * Without an argument it checks `app/`, `database/migrations/` and
 * `routes/`; the length of a method and the layers are measured in `app/`
 * only. The directory in the argument is for the test that tries the check
 * on planted files, and every rule holds there.
 */

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/sql-strings.php';

/** A method fits on a screen. */
const MAX_METHOD_LINES = 40;

/** A target, not a bar: going over it is a warning. */
const FILE_LINES_WARNING = 300;

/**
 * What each layer may not know, keyed by the path prefix under `app/`.
 *
 * `imports` are forbidden `use` statements, `classes` class names in a
 * static call and `functions` global functions; a controller may import a
 * model for a type and `::class`, which is why the first two differ.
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
        'classes' => ['Illuminate\\Support\\Facades\\DB'],
        'functions' => [],
        'why' => 'controller nedělá SQL — do databáze se chodí přes modely, jejich metody a vazby',
    ],
    'Ui' => [
        'imports' => ['App\\Domain\\'],
        'classes' => ['App\\Domain\\'],
        'functions' => [],
        'why' => 'app/Ui staví tvar odpovědi, doménová pravidla do něj nepatří',
    ],
];

/**
 * The layer that asks the old MySQL database, where the rules marked
 * `legacyOk` do not hold because that syntax is right for its connection.
 * The other rules hold there too: `app/Legacy/Import` and `Verify` write raw SQL to Postgres as well.
 */
const ASKS_MYSQL = 'Legacy/';

/** What a permission name looks like: `members.edit`, `members.fees.view.own`. */
const PERMISSION_NAME = '/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/';

/** The only place a permission name may be asked for by name. */
const POLICIES = 'Policies/';

/**
 * Controllers of the old listing layer that still ask for a permission by
 * name; the list ends with task F4.12, which removes them.
 */
const ASKS_PERMISSIONS_UNTIL_F4_12 = [
    'Http/Controllers/Members/MemberController.php',
    'Http/Controllers/Members/MemberApplicantController.php',
    'Http/Controllers/Users/UserController.php',
    'Http/Controllers/Network/VlanController.php',
];

/** `Api\` means the external API, so the routes of the frontend may not lead there. */
const EXTERNAL_API_CONTROLLERS = 'App\\Http\\Controllers\\Api\\';

$root = dirname(__DIR__);

/** @var array<string, bool> directory => do the length and the layers hold in it? */
$roots = isset($argv[1]) && is_string($argv[1])
    ? [rtrim($argv[1], '/') => true]
    : [$root.'/app' => true, $root.'/database/migrations' => false, $root.'/routes' => false];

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

    // Aliases are resolved, so a facade imported and one written out in full look the same.
    $traverser = new NodeTraverser(new NameResolver);
    $ast = $traverser->traverse($parser->parse($code) ?? []);

    $lines = substr_count($code, "\n") + 1;
    if ($codeRules && $lines > FILE_LINES_WARNING) {
        $warnings[] = sprintf('%s má %d řádků (cíl je %d)', $relative, $lines, FILE_LINES_WARNING);
    }

    // A closure is measured too, or a long one would hide inside a short method.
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

    if (($codeRules || isRoutes($path)) && ! mayAskPermissions($inside)) {
        foreach (permissionsAsked($ast, $finder) as [$line, $permission]) {
            $errors[] = sprintf('%s:%d — oprávnění `%s` se jmenuje jen v app/Policies; tady se ptej metody Policy',
                $relative, $line, $permission);
        }
    }

    if (str_ends_with($path, '/routes/app.php')) {
        /** @var list<Name> $names */
        $names = $finder->findInstanceOf($ast, Name::class);
        foreach ($names as $name) {
            if (str_starts_with($name->toString(), EXTERNAL_API_CONTROLLERS)) {
                $errors[] = sprintf('%s:%d — routa frontendu míří na %s; `Api\\` je externí API, controller pro frontend patří do své agendy',
                    $relative, $name->getStartLine(), $name->toString());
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

            if (! $name instanceof Name) {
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

function isRoutes(string $path): bool
{
    return str_contains($path, '/routes/');
}

function mayAskPermissions(string $inside): bool
{
    return str_starts_with($inside, POLICIES) || in_array($inside, ASKS_PERMISSIONS_UNTIL_F4_12, true);
}

/**
 * Permission names passed first to `can()`, `->can()` and its kin or to the `Gate` facade.
 *
 * @param  array<Node>  $ast
 * @return list<array{int, string}> the line and the name
 */
function permissionsAsked(array $ast, NodeFinder $finder): array
{
    $asked = [];

    /** @var list<FuncCall|MethodCall|NullsafeMethodCall|StaticCall> $calls */
    $calls = $finder->find($ast, static fn (Node $node): bool => asksAbility($node));

    foreach ($calls as $call) {
        $first = $call->isFirstClassCallable() ? null : ($call->getArgs()[0] ?? null)?->value;
        $named = $first instanceof Node\Expr\Array_
            ? array_map(static fn (?Node\ArrayItem $item): ?Node => $item?->value, $first->items)
            : [$first];

        foreach ($named as $value) {
            if ($value instanceof String_ && preg_match(PERMISSION_NAME, $value->value) === 1) {
                $asked[] = [$value->getStartLine(), $value->value];
            }
        }
    }

    return $asked;
}

function asksAbility(Node $node): bool
{
    if ($node instanceof StaticCall) {
        return $node->class instanceof Name && $node->class->toString() === 'Illuminate\\Support\\Facades\\Gate';
    }

    if ($node instanceof FuncCall) {
        return $node->name instanceof Name && $node->name->toString() === 'can';
    }

    return ($node instanceof MethodCall || $node instanceof NullsafeMethodCall)
        && $node->name instanceof Node\Identifier
        && in_array($node->name->toString(), ['can', 'cannot', 'cant', 'canAny'], true);
}
