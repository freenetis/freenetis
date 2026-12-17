<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/**
 * The rows of a legacy table a finding affects: a condition in the legacy
 * database's SQL, evaluated over `FROM <table>` without an alias.
 *
 * Preflight counts by it and the import evaluates it in the very query
 * it reads the data with, so both agree on which rows a decision is
 * about. It does not reach the report.
 */
final readonly class Rows
{
    /** @param  list<string>  $bindings */
    public function __construct(
        public string $where,
        public array $bindings = [],
    ) {}
}
