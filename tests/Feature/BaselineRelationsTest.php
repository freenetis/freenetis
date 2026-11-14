<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\CommentsThread;
use App\Models\Contact;
use App\Models\File;
use App\Models\Request;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Schema;
use Tests\Support\ModelRelations;

/**
 * Každý cizí klíč, který v databázi stojí, má vztah na obou stranách —
 * a každý deklarovaný vztah míří na sloupec a tabulku, které tam opravdu
 * jsou (fáze 3, F3.1).
 *
 * Obě strany se čtou z toho, co je: klíče z katalogu Postgresu, vztahy
 * odrazem z modelů. Zapomenout vztah ani vymyslet si ho proto nejde.
 *
 * Tabulky frameworku a spatie model nemají, takže jejich klíče sem nepatří;
 * poznají se podle toho, že na cíl klíče žádný model neukazuje. Že model má
 * každá tabulka baseline, hlídá `BaselineModelsTest`.
 */

/**
 * Strana, která cizí klíč nese: `belongsTo`.
 *
 * @param  class-string<Model>  $class
 * @return list<array{column: string, target: string}>
 */
function owningSides(string $class): array
{
    $sides = [];
    foreach (ModelRelations::of($class) as $relation) {
        if ($relation instanceof BelongsTo) {
            $sides[] = [
                'column' => $relation->getForeignKeyName(),
                'target' => $relation->getRelated()->getTable(),
            ];
        }
    }

    return $sides;
}

/**
 * Strana, na kterou cizí klíč míří: `hasOne` nebo `hasMany`.
 *
 * @param  class-string<Model>  $class
 * @return list<array{column: string, target: string}>
 */
function dependentSides(string $class): array
{
    $sides = [];
    foreach (ModelRelations::of($class) as $relation) {
        if ($relation instanceof HasOneOrMany) {
            $sides[] = [
                'column' => $relation->getForeignKeyName(),
                'target' => $relation->getRelated()->getTable(),
            ];
        }
    }

    return $sides;
}

/**
 * Cizí klíče, které patří modelové vrstvě — tedy ne klíče frameworku.
 *
 * @return list<array{table: string, column: string, target: string}>
 */
function modelForeignKeys(): array
{
    $keys = [];
    foreach (ModelRelations::foreignKeys() as $key) {
        if (ModelRelations::forTable($key['target']) === null) {
            continue;
        }
        if (ModelRelations::forTable($key['table']) === null
            && ! in_array($key['table'], ModelRelations::PIVOTS, true)) {
            continue;
        }

        $keys[] = $key;
    }

    return $keys;
}

/**
 * @param  class-string<Model>  $class
 * @return list<BelongsToMany<Model, Model, Pivot>>
 */
function pivotRelations(string $class, string $pivot): array
{
    $found = [];
    foreach (ModelRelations::of($class) as $relation) {
        if ($relation instanceof BelongsToMany && $relation->getTable() === $pivot) {
            $found[] = $relation;
        }
    }

    return $found;
}

dataset('models', fn (): array => array_map(
    static fn (string $class): array => [$class],
    ModelRelations::classes(),
));

dataset('pivots', fn (): array => array_map(
    static fn (string $pivot): array => [$pivot],
    ModelRelations::PIVOTS,
));

it('answers every foreign key with a belongsTo on the table that holds it', function (): void {
    $missing = [];
    foreach (modelForeignKeys() as $key) {
        if (in_array($key['table'], ModelRelations::PIVOTS, true)) {
            continue;
        }

        $class = ModelRelations::forTable($key['table'])
            ?? throw new RuntimeException($key['table'].' nemá model.');

        $matching = array_filter(
            owningSides($class),
            static fn (array $side): bool => $side['column'] === $key['column']
                && $side['target'] === $key['target'],
        );

        if (count($matching) !== 1) {
            $missing[] = $key['table'].'.'.$key['column'].' -> '.$key['target'];
        }
    }

    expect($missing)->toBe([]);
});

it('answers every foreign key with a relation on the table it points at', function (): void {
    $missing = [];
    foreach (modelForeignKeys() as $key) {
        if (in_array($key['table'], ModelRelations::PIVOTS, true)) {
            continue;
        }

        $class = ModelRelations::forTable($key['target'])
            ?? throw new RuntimeException($key['target'].' nemá model.');

        $matching = array_filter(
            dependentSides($class),
            static fn (array $side): bool => $side['column'] === $key['column']
                && $side['target'] === $key['table'],
        );

        if ($matching === []) {
            $missing[] = $key['target'].' <- '.$key['table'].'.'.$key['column'];
        }
    }

    expect($missing)->toBe([]);
});

/**
 * Spojovací tabulka model nemá, takže ji drží `belongsToMany` z obou stran:
 * dvě vazby s otočenou dvojicí klíčů. Co tabulka nese nad ty dva klíče —
 * `users_contacts.mail_redirection`, `device_active_links_map.type`,
 * `messages_ip_addresses.user_id` — musí být ve `withPivot` u obou, jinak
 * se k tomu z jedné strany nikdo nedostane, i když v tabulce to je.
 */
it('joins both sides of every pivot table with belongsToMany', function (string $pivot): void {
    $relations = [];
    foreach (ModelRelations::classes() as $class) {
        foreach (pivotRelations($class, $pivot) as $relation) {
            $relations[] = $relation;
        }
    }

    expect($relations)->toHaveCount(2);

    $keys = array_map(
        static fn (BelongsToMany $relation): array => [
            $relation->getForeignPivotKeyName(),
            $relation->getRelatedPivotKeyName(),
        ],
        $relations,
    );

    expect($keys[1])->toBe(array_reverse($keys[0]));

    $columns = Schema::getColumnListing($pivot);

    foreach ($relations as $index => $relation) {
        $carried = array_filter($relation->getPivotColumns(), is_string(...));
        sort($carried);
        $rest = array_values(array_diff($columns, $keys[$index]));
        sort($rest);

        expect($carried)->toBe($rest);
    }
})->with('pivots');

/**
 * A naopak: vztah, který ukazuje na sloupec nebo tabulku mimo schéma, se
 * pozná až při dotazu — v testu, který se na něj náhodou dostane, nebo
 * v provozu. Tenhle projde všechny deklarované naráz.
 *
 * Polymorfní sloupce (`logs.object_id`, `watchers.aro_id`, `watchers.fk_id`,
 * `votes.fk_id`) cizí klíč nést nemohou, takže je tu žádný vztah nedrží;
 * `morphTo()` k nim přijde s výčty (D4, F3.2).
 */
it('points every declared relation at a column and table the schema has', function (string $class): void {
    if (! is_subclass_of($class, Model::class)) {
        throw new RuntimeException($class.' není model.');
    }

    $table = (new $class)->getTable();
    $wrong = [];

    foreach (ModelRelations::of($class) as $name => $relation) {
        $related = $relation->getRelated()->getTable();
        if (! Schema::hasTable($related)) {
            $wrong[] = $name.': tabulka '.$related;

            continue;
        }

        if ($relation instanceof BelongsToMany) {
            $columns = [
                $relation->getForeignPivotKeyName(),
                $relation->getRelatedPivotKeyName(),
                ...array_filter($relation->getPivotColumns(), is_string(...)),
            ];

            if (! Schema::hasTable($relation->getTable())) {
                $wrong[] = $name.': spojovací tabulka '.$relation->getTable();
            } elseif (! Schema::hasColumns($relation->getTable(), $columns)) {
                $wrong[] = $name.': sloupce '.implode(', ', $columns).' v '.$relation->getTable();
            }

            continue;
        }

        if ($relation instanceof BelongsTo && ! Schema::hasColumn($table, $relation->getForeignKeyName())) {
            $wrong[] = $name.': sloupec '.$table.'.'.$relation->getForeignKeyName();

            continue;
        }

        if ($relation instanceof HasOneOrMany && ! Schema::hasColumn($related, $relation->getForeignKeyName())) {
            $wrong[] = $name.': sloupec '.$related.'.'.$relation->getForeignKeyName();
        }
    }

    expect($wrong)->toBe([]);
})->with('models');

/**
 * Co se z tvaru vztahu poznat nedá: že nejsou vyměněné.
 *
 * Dva klíče do téže tabulky projdou kontrolou pokrytí i tehdy, když si
 * `origin()` a `destination()` prohodí sloupce — oba sloupce jsou pokryté,
 * každý jednou. Pozná to až řádek v databázi.
 */
it('reads a transfer from the account it leaves and the one it reaches', function (): void {
    $origin = Account::factory()->create();
    $destination = Account::factory()->create();
    $transfer = Transfer::factory()->create([
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
    ]);

    expect($transfer->origin?->id)->toBe($origin->id)
        ->and($transfer->destination?->id)->toBe($destination->id)
        ->and($origin->outgoingTransfers->pluck('id')->all())->toBe([$transfer->id])
        ->and($origin->incomingTransfers)->toBeEmpty()
        ->and($destination->incomingTransfers->pluck('id')->all())->toBe([$transfer->id])
        ->and($destination->outgoingTransfers)->toBeEmpty();
});

/** Po převodu ukazuje náhled na originál, ne originál na náhled. */
it('reads a thumbnail and its original in the direction the conversion left them', function (): void {
    $original = File::factory()->create();
    $thumbnail = File::factory()->create(['file_id' => $original->id]);

    expect($thumbnail->original?->id)->toBe($original->id)
        ->and($original->thumbnail?->id)->toBe($thumbnail->id)
        ->and($original->original)->toBeNull();
});

it('carries the columns a pivot holds beside its two keys', function (): void {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();

    $user->contacts()->attach($contact, ['mail_redirection' => true, 'comment' => 'služební']);

    $pivot = $user->contacts()->first()?->getAttribute('pivot');
    expect($pivot)->toBeInstanceOf(Pivot::class);

    $values = $pivot instanceof Pivot ? $pivot->getAttributes() : [];

    expect($values['mail_redirection'] ?? null)->toBeTrue()
        ->and($values['comment'] ?? null)->toBe('služební')
        ->and($contact->users()->first()?->id)->toBe($user->id);
});

it('finds the record a comments thread was opened for', function (): void {
    $thread = CommentsThread::factory()->create();
    $request = Request::factory()->create(['comments_thread_id' => $thread->id]);

    expect($thread->request?->id)->toBe($request->id)
        ->and($thread->account)->toBeNull()
        ->and($request->commentsThread?->id)->toBe($thread->id);
});
