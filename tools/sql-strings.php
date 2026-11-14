<?php

declare(strict_types=1);

/**
 * Čtení SQL z napsaného kódu — společné pro kontrolu konvencí a pro
 * počítání vzorů ve staré verzi, aby obě měřily totéž.
 */

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;

/** Začátek příkazu: jedno slovo stačí na to, aby řetězec byl dotaz nebo DDL. */
const SQL_STATEMENT = '/\b(?:SELECT|INSERT\s+INTO|DELETE\s+FROM|UPDATE\b[\s\S]*\bSET|CREATE\s+(?:TABLE|INDEX|VIEW)|ALTER\s+TABLE|DROP\s+(?:TABLE|INDEX|VIEW))\b/i';

/**
 * Části dotazu. Jedna sama o sobě nic neznamená — „from" je i v české větě
 * a `freenetis:migrate-from-legacy` je jméno příkazu —, dvě různé už ano.
 */
const SQL_CLAUSES = '/\b(?:FROM|WHERE|JOIN|GROUP\s+BY|ORDER\s+BY|HAVING|LIMIT|VALUES)\b/i';

/**
 * Napsaná podoba řetězce: literál, interpolovaný řetězec i konkatenace.
 * Za dosazený výraz se dá `?`, takže `"LIMIT ".$a.", ".$b` vypadá jako
 * `LIMIT ?, ?` — a to je právě ta podoba, ve které stará verze stránkuje.
 */
function written(Node $node): string
{
    if ($node instanceof String_) {
        return $node->value;
    }

    if ($node instanceof InterpolatedString) {
        $text = '';
        foreach ($node->parts as $part) {
            $text .= $part instanceof InterpolatedStringPart ? $part->value : '?';
        }

        return $text;
    }

    if ($node instanceof Concat) {
        return written($node->left).written($node->right);
    }

    return '?';
}

/** Vypadá řetězec jako dotaz? Viz `SQL_STATEMENT` a `SQL_CLAUSES`. */
function looksLikeSql(string $text): bool
{
    if (preg_match(SQL_STATEMENT, $text) === 1) {
        return true;
    }

    preg_match_all(SQL_CLAUSES, $text, $found);

    return count(array_unique(array_map('strtoupper', $found[0]))) >= 2;
}

/**
 * Napsané řetězce souboru, každý jen jednou: konkatenace se bere celá
 * a její části se už nevracejí.
 *
 * @param  list<Node>  $ast
 * @return list<Node>
 */
function writtenStrings(array $ast, NodeFinder $finder): array
{
    /** @var list<Node> $found */
    $found = $finder->find($ast, static fn (Node $node): bool => $node instanceof String_
        || $node instanceof InterpolatedString
        || $node instanceof Concat);

    foreach ($found as $expression) {
        if (! $expression instanceof Concat) {
            continue;
        }

        foreach ([$expression->left, $expression->right] as $side) {
            foreach ($finder->findInstanceOf($side, Node::class) as $inner) {
                $inner->setAttribute('inConcat', true);
            }
        }
    }

    return array_values(array_filter(
        $found,
        static fn (Node $node): bool => $node->getAttribute('inConcat', false) !== true,
    ));
}
