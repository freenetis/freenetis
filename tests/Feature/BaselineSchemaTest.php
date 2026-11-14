<?php

declare(strict_types=1);

use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use Illuminate\Support\Facades\Schema;
use Tests\Support\BaselineBrief;

/**
 * Baseline je zdroj pravdy pro převod (5.8); zadání v `docs/schema-baseline/`
 * jsou rozhodnutí, ze kterých vznikla (F1.2). Tenhle test hlídá, že se
 * nerozejdou — jinak by se rozdíl ukázal až na produkčním dumpu.
 *
 * Výchozí hodnoty sloupců test neporovnává: zadání je nese v zápisu MySQL
 * a převod je stejně nepoužije, protože `legacy:import` píše každý sloupec.
 */
/**
 * Indexy ze zadání, které v databázi nestojí.
 *
 * @param  list<list<string>>  $expected
 * @param  list<list<string>>  $actual
 * @return list<string>
 */
function missingIndexes(array $expected, array $actual): array
{
    $built = array_map(static fn (array $columns): string => implode(', ', $columns), $actual);

    $missing = [];
    foreach ($expected as $columns) {
        $index = implode(', ', $columns);
        if (! in_array($index, $built, true)) {
            $missing[] = $index;
        }
    }

    return $missing;
}

dataset('baseline tables', fn (): array => array_map(
    static fn (string $name): array => [$name],
    BaselineBrief::tableNames(),
));

it('builds every table the brief describes', function (string $name): void {
    expect(Schema::hasTable($name))->toBeTrue();
})->with('baseline tables');

it('gives every column the type and nullability the brief decided', function (string $name): void {
    expect(BaselineBrief::columnsInDatabase($name))->toBe(BaselineBrief::columns($name));
})->with('baseline tables');

it('gives every table the primary key the brief decided', function (string $name): void {
    expect(BaselineBrief::primaryKeyInDatabase($name))->toBe(BaselineBrief::primaryKey($name));
})->with('baseline tables');

it('declares every foreign key the brief lists', function (string $name): void {
    expect(BaselineBrief::foreignKeyColumnsInDatabase($name))
        ->toEqualCanonicalizing(BaselineBrief::foreignKeyColumns($name));
})->with('baseline tables');

/**
 * Nejen že klíč stojí, ale že míří tam, kam říká zadání. Bez toho by
 * záměna cílové tabulky prošla oběma stranami: `requests.comments_thread_id`
 * ukazovala na `comments` (F3.1).
 */
it('points every foreign key at the table the brief names', function (string $name): void {
    expect(BaselineBrief::foreignKeyTargetsInDatabase($name))
        ->toBe(BaselineBrief::foreignKeyTargets($name));
})->with('baseline tables');

it('keeps every index the brief lists', function (string $name): void {
    expect(missingIndexes(BaselineBrief::indexes($name), BaselineBrief::indexesInDatabase($name)))
        ->toBe([]);
})->with('baseline tables');

/**
 * A tím, že se index nestaví navíc, se pozná i ten, který nic nepřidává:
 * `logs` nesla ve staré verzi obyčejný index nad `id`, které je v baseline
 * primární klíč — dva indexy nad týmž sloupcem u tabulky, do které se píše
 * nejvíc ze všech.
 */
it('builds no index the brief does not list', function (string $name): void {
    $declared = [...BaselineBrief::indexes($name), ...BaselineBrief::uniqueIndexes($name)];

    expect(missingIndexes(BaselineBrief::indexesInDatabase($name), $declared))->toBe([]);
})->with('baseline tables');

it('declares every unique index the brief lists', function (string $name): void {
    expect(missingIndexes(
        BaselineBrief::uniqueIndexes($name),
        BaselineBrief::uniqueIndexesInDatabase($name),
    ))->toBe([]);
})->with('baseline tables');

it('is locked to the same legacy version the conversion accepts', function (): void {
    expect(BaselineBrief::schemaLock())->toBe(SchemaVersionCheck::EXPECTED);
});

it('builds nothing the brief does not describe', function (): void {
    $framework = ['migrations', 'cache', 'cache_locks', 'queue_jobs', 'job_batches',
        'failed_jobs', 'sessions', 'password_reset_tokens', 'spatial_ref_sys',
        // spatie/laravel-permission — oprávnění, role a jejich přiřazení (5.5)
        'permissions', 'roles', 'model_has_permissions', 'model_has_roles',
        'role_has_permissions',
        // nastavení aplikace — náhrada za k/v tabulku `config` (5.5)
        'settings',
        // uložené pohledy na grid — náhrada za `filter_queries` (5.2.4)
        'grid_views',
        // rozložení úvodní stránky uživatele (5.17)
        'user_dashboards'];

    expect(array_values(array_diff(BaselineBrief::tablesInDatabase(), $framework)))
        ->toEqualCanonicalizing(BaselineBrief::tableNames());
});
