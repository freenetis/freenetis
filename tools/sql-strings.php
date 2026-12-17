<?php

declare(strict_types=1);

/**
 * Shared by the conventions check and the legacy pattern count, so that both
 * measure the same thing.
 */

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;

/** Start of a statement: one word is enough to make a string a query or DDL. */
const SQL_STATEMENT = '/\b(?:SELECT|INSERT\s+INTO|DELETE\s+FROM|UPDATE\b[\s\S]*\bSET|CREATE\s+(?:TABLE|INDEX|VIEW)|ALTER\s+TABLE|DROP\s+(?:TABLE|INDEX|VIEW))\b/i';

/**
 * Query clauses. One alone means nothing ("from" occurs in
 * `freenetis:migrate-from-legacy` too), two different ones do.
 */
const SQL_CLAUSES = '/\b(?:FROM|WHERE|JOIN|GROUP\s+BY|ORDER\s+BY|HAVING|LIMIT|VALUES)\b/i';

/**
 * Literal, interpolated string or concatenation; an inserted expression
 * becomes `?`, so `"LIMIT ".$a.", ".$b` reads `LIMIT ?, ?`, the way legacy
 * paginates.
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

/** See `SQL_STATEMENT` and `SQL_CLAUSES`. */
function looksLikeSql(string $text): bool
{
    if (preg_match(SQL_STATEMENT, $text) === 1) {
        return true;
    }

    preg_match_all(SQL_CLAUSES, $text, $found);

    return count(array_unique(array_map('strtoupper', $found[0]))) >= 2;
}

/**
 * Each written string once: a concatenation is taken whole and its parts are
 * not returned again.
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
