<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\BaselineBrief;
use Tests\Support\ModelRelations;

/**
 * Každá tabulka baseline má model, nebo je to spojovací tabulka, kterou
 * Eloquent obslouží vazbou `belongsToMany` (vztahy drží
 * `BaselineRelationsTest`). Seznam spojovacích tabulek je jeden pro oba
 * testy, aby tabulka nemohla vypadnout z obou tím, že se připíše sem.
 *
 * Továrna, která neuloží řádek, je k ničemu — proto se tu každá opravdu
 * spustí proti databázi, včetně povinných cizích klíčů, které si dotáhne.
 */
dataset('baseline models', fn (): array => array_map(
    static fn (string $name): array => ['App\\Models\\'.Str::studly(Str::singular($name))],
    array_values(array_diff(BaselineBrief::tableNames(), ModelRelations::PIVOTS)),
));

it('has a model for every table that is not a pivot', function (string $class): void {
    expect(class_exists($class))->toBeTrue();
})->with('baseline models');

it('persists a record from every factory and reads it back', function (string $class): void {
    /** @var class-string<Model> $class */
    $model = Factory::factoryForModel($class)->createOne();

    expect($model->getKey())->not->toBeNull()
        ->and($model->fresh())->not->toBeNull();
})->with('baseline models');

/**
 * A naopak: model nad tabulkou, která v cílovém schématu není. Dva takové
 * zůstaly po migraci, která jejich tabulky zrušila (F2b.4), a nikomu
 * nechyběly — zadání tabulku bez sloupců vynechává, takže test výše se po
 * nich neptal.
 */
it('gives every model a table the schema has', function (): void {
    $without = [];
    foreach (ModelRelations::classes() as $class) {
        $table = (new $class)->getTable();
        if (! Schema::hasTable($table)) {
            $without[] = class_basename($class).' -> '.$table;
        }
    }

    expect($without)->toBe([]);
});
