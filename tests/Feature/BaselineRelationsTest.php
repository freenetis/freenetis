<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankTransfer;
use App\Models\CommentsThread;
use App\Models\ConnectionRequest;
use App\Models\Contact;
use App\Models\Device;
use App\Models\DeviceActiveLink;
use App\Models\Enums\DeviceLinkTarget;
use App\Models\File;
use App\Models\Iface;
use App\Models\IfacesRelationship;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\JobReportMaterial;
use App\Models\MailMessage;
use App\Models\Member;
use App\Models\MembershipTransfer;
use App\Models\Request;
use App\Models\SpeedClass;
use App\Models\Subnet;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\KeyPair;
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
 *
 * Jedna výjimka je vědomá: `messages_ip_addresses.user_id` nemá vztah ani
 * z jedné strany. Tabulka je vedená jako pivot zprávy a adresy, protože tím
 * je její primární klíč, a `user_id` je na ní údaj, kdo tu vazbu zapsal —
 * jde proto přes `withPivot`, ne přes vztah na `User`.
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

/**
 * Klíč záznamu na druhé straně vztahu, který se vybírá jménem.
 */
function relatedKey(Model $model, string $relation): mixed
{
    $value = $model->getRelationValue($relation);

    return $value instanceof Model ? $value->getKey() : null;
}

/**
 * Klíče záznamů na druhé straně vztahu, který se vybírá jménem.
 *
 * @return list<mixed>
 */
function relatedKeys(Model $model, string $relation): array
{
    $value = $model->getRelationValue($relation);

    $keys = [];
    if ($value instanceof Collection) {
        foreach ($value as $related) {
            $keys[] = $related->getKey();
        }
    }

    return $keys;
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
 * dvě vazby s otočenou dvojicí klíčů, a oba klíče musí být opravdu cizí
 * klíče té tabulky. Co nese nad ně — `users_contacts.mail_redirection`,
 * `device_active_links_map.type`, `messages_ip_addresses.user_id` — musí být
 * ve `withPivot` u obou, jinak to vidí jen jedna strana.
 *
 * Seznam spojovacích tabulek je sám tvrzení, které se dá zneužít: tabulka,
 * která se do něj dostane, přestane kontrolu pokrytí zajímat. Proto se
 * kontroluje i on — spojovací tabulka nemá vlastní `id` ani model, kromě
 * potomka `Pivot`, kterého si vazba vyžádá přes `using()`. Ten modelem
 * tabulky není: drží jen přetypování, které prostý pivot neumí, a tabulku
 * dál nese `belongsToMany` z obou stran.
 */
it('joins both sides of every pivot table with belongsToMany', function (string $pivot): void {
    $foreign = array_values(array_map(
        static fn (array $key): string => $key['column'],
        array_filter(
            ModelRelations::foreignKeys(),
            static fn (array $key): bool => $key['table'] === $pivot,
        ),
    ));

    $model = ModelRelations::forTable($pivot);

    expect($model === null || is_subclass_of($model, Pivot::class))->toBeTrue()
        ->and(Schema::hasColumn($pivot, 'id'))->toBeFalse()
        ->and(count($foreign))->toBeGreaterThanOrEqual(2);

    $relations = [];
    foreach (ModelRelations::classes() as $class) {
        foreach (pivotRelations($class, $pivot) as $relation) {
            $relations[] = $relation;
        }
    }

    expect($relations)->toHaveCount(2);

    $pairs = array_map(
        static fn (BelongsToMany $relation): array => [
            $relation->getForeignPivotKeyName(),
            $relation->getRelatedPivotKeyName(),
        ],
        $relations,
    );

    expect($pairs[1])->toBe(array_reverse($pairs[0]))
        ->and(array_diff($pairs[0], $foreign))->toBe([]);

    $columns = Schema::getColumnListing($pivot);

    foreach ($relations as $index => $relation) {
        $carried = array_filter($relation->getPivotColumns(), is_string(...));
        sort($carried);
        $rest = array_values(array_diff($columns, $pairs[$index]));
        sort($rest);

        expect($carried)->toBe($rest);
    }
})->with('pivots');

/**
 * Kardinalitu schéma nevynucuje — cizí klíč na unikátním sloupci má jediný
 * (`user_dashboards.user_id`). U ostatních je `hasOne` úsudek, a ten se
 * nemá změnit mimochodem, proto je tu jejich seznam celý:
 *
 * - pět na `CommentsThread`: vlákno patří jednomu záznamu, který ho
 *   založil (`models/comments_thread.php:28`);
 * - `Member::allowedSubnetsCount` — spočítaná kvóta je řádek na člena
 *   (`models/member.php:98`);
 * - `Member::mainUser` — hlavního uživatele má člen nejvýš jednoho:
 *   v kopii produkce nemá dva ani jeden člen;
 * - `Member::creditAccount` — dva kreditní účty má jeden člen v kopii
 *   produkce, proto relace vybírá `ofMany(['id' => 'min'])`, tedy ten,
 *   který bere i stará verze;
 * - `Member::membersDomicile` — jedna adresa bydliště na člena, 967 řádků
 *   na 967 členů (`controllers/members.php:3399`);
 * - `Subnet::subnetsOwner` — podsíť má jednoho vlastníka
 *   (`models/subnet.php:46`);
 * - `File::thumbnail` — převod otáčí dvojici jeden na jednoho
 *   (`App\Legacy\Files\ThumbnailLinks`);
 * - `User::dashboard` — unikátní index na `user_dashboards.user_id`.
 */
it('promises a single record only where the old version does', function (): void {
    $single = [];
    foreach (ModelRelations::classes() as $class) {
        foreach (ModelRelations::of($class) as $name => $relation) {
            if ($relation instanceof HasOne) {
                $single[] = class_basename($class).'::'.$name;
            }
        }
    }
    sort($single);

    expect($single)->toBe([
        'CommentsThread::account',
        'CommentsThread::connectionRequest',
        'CommentsThread::job',
        'CommentsThread::logQueue',
        'CommentsThread::request',
        'File::thumbnail',
        'Member::allowedSubnetsCount',
        'Member::creditAccount',
        'Member::mainUser',
        'Member::membersDomicile',
        'Subnet::subnetsOwner',
        'User::dashboard',
    ]);
});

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
 * Dvě vazby do téže tabulky projdou kontrolou pokrytí i tehdy, když si
 * `origin()` a `destination()` prohodí sloupce — oba sloupce jsou pokryté,
 * každý jednou. Pozná to až řádek v databázi, a dvojic je deset.
 */
it('tells apart the two keys that lead into one table', function (KeyPair $pair): void {
    $first = Factory::factoryForModel($pair->target)->createOne();
    $second = Factory::factoryForModel($pair->target)->createOne();

    $row = Factory::factoryForModel($pair->owner)->createOne([
        $pair->columns[0] => $first->getKey(),
        $pair->columns[1] => $second->getKey(),
    ]);

    expect(relatedKey($row, $pair->relations[0]))->toBe($first->getKey())
        ->and(relatedKey($row, $pair->relations[1]))->toBe($second->getKey())
        ->and(relatedKeys($first, $pair->inverse[0]))->toBe([$row->getKey()])
        ->and(relatedKeys($first, $pair->inverse[1]))->toBe([])
        ->and(relatedKeys($second, $pair->inverse[1]))->toBe([$row->getKey()])
        ->and(relatedKeys($second, $pair->inverse[0]))->toBe([]);
})->with([
    new KeyPair(Transfer::class, Account::class,
        ['origin_id', 'destination_id'], ['origin', 'destination'],
        ['outgoingTransfers', 'incomingTransfers']),
    new KeyPair(BankTransfer::class, BankAccount::class,
        ['origin_id', 'destination_id'], ['origin', 'destination'],
        ['outgoingBankTransfers', 'incomingBankTransfers']),
    new KeyPair(MembershipTransfer::class, Member::class,
        ['from_member_id', 'to_member_id'], ['fromMember', 'toMember'],
        ['outgoingMembershipTransfers', 'incomingMembershipTransfers']),
    new KeyPair(MailMessage::class, User::class,
        ['from_id', 'to_id'], ['sender', 'recipient'],
        ['sentMailMessages', 'receivedMailMessages']),
    new KeyPair(ConnectionRequest::class, User::class,
        ['added_user_id', 'decided_user_id'], ['addedUser', 'decidedUser'],
        ['addedConnectionRequests', 'decidedConnectionRequests']),
    new KeyPair(JobReportMaterial::class, User::class,
        ['added_by_id', 'last_edit_by_id'], ['addedBy', 'lastEditBy'],
        ['addedJobReportMaterials', 'editedJobReportMaterials']),
    new KeyPair(Job::class, User::class,
        ['user_id', 'added_by_id'], ['user', 'addedBy'],
        ['jobs', 'addedJobs']),
    new KeyPair(JobReport::class, User::class,
        ['user_id', 'added_by_id'], ['user', 'addedBy'],
        ['jobReports', 'addedJobReports']),
    new KeyPair(Subnet::class, SpeedClass::class,
        ['applicant_speed_class_id', 'regular_member_speed_class_id'],
        ['applicantSpeedClass', 'regularMemberSpeedClass'],
        ['applicantSubnets', 'regularMemberSubnets']),
    new KeyPair(IfacesRelationship::class, Iface::class,
        ['iface_id', 'parent_iface_id'], ['iface', 'parentIface'],
        ['parentRelationships', 'childRelationships']),
]);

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

/**
 * `device_active_links_map` nese `type`, a ten rozhoduje, na co `device_id`
 * míří: na zařízení (1), nebo na šablonu (2). Id se v obou tabulkách
 * překrývají, takže bez filtru by se mezi zařízení připletly šablony — na
 * kopii produkce je 296 řádků typu 2 a u 292 z nich `device_id` v `devices`
 * není, zato v `device_templates` je.
 */
it('keeps the rows that mean a template out of a link\'s devices', function (): void {
    $link = DeviceActiveLink::factory()->createOne();
    $device = Device::factory()->createOne();

    DB::table('device_active_links_map')->insert([
        [
            'device_active_link_id' => $link->id,
            'device_id' => $device->id,
            'type' => DeviceLinkTarget::Device->value,
        ],
        [
            'device_active_link_id' => $link->id,
            'device_id' => $device->id,
            'type' => DeviceLinkTarget::Template->value,
        ],
    ]);

    expect(relatedKeys($link, 'devices'))->toBe([$device->getKey()])
        ->and(relatedKeys($device, 'activeLinks'))->toBe([$link->getKey()]);
});
