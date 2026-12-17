<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Two foreign keys from one table to the same target, and the names that
 * tell the two sides apart.
 *
 * Relation coverage cannot judge such a pair: swapped columns are still
 * both covered, once each. This is the brief for a row-level test that can.
 */
final readonly class KeyPair
{
    /**
     * @param  class-string<Model>  $owner  the table holding both keys
     * @param  class-string<Model>  $target  the table they point at
     * @param  array{string, string}  $columns  the columns, in this order
     * @param  array{string, string}  $relations  the relations on the owner
     * @param  array{string, string}  $inverse  the relations on the target
     */
    public function __construct(
        public string $owner,
        public string $target,
        public array $columns,
        public array $relations,
        public array $inverse,
    ) {}
}
