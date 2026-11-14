<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Dvojice cizích klíčů z jedné tabulky do téže cílové — a jména, kterými
 * se obě strany rozlišují.
 *
 * Kontrola pokrytí vztahů takovou dvojici nerozsoudí: prohozené sloupce
 * jsou pořád oba pokryté, každý jednou. Tohle je zadání pro test nad řádky,
 * který to rozsoudí.
 */
final readonly class KeyPair
{
    /**
     * @param  class-string<Model>  $owner  tabulka, která oba klíče nese
     * @param  class-string<Model>  $target  tabulka, do které míří
     * @param  array{string, string}  $columns  sloupce v tomto pořadí
     * @param  array{string, string}  $relations  vztahy na vlastníkovi
     * @param  array{string, string}  $inverse  vztahy na cíli
     */
    public function __construct(
        public string $owner,
        public string $target,
        public array $columns,
        public array $relations,
        public array $inverse,
    ) {}
}
