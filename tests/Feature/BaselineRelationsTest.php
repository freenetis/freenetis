<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Affiliation;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\KeyPair;
use Tests\Support\ModelRelations;
use Tests\TestCase;

/**
 * Both sides are read from what exists, the keys from the Postgres catalogue
 * and the relations by reflection, so a relation can be neither forgotten
 * nor made up.
 *
 * The tenant of a row is a boundary, not a relation: `tenant_id` is filled by
 * the database and the tenant lists none of its records.
 *
 * `messages_ip_addresses.user_id` has no relation on purpose: the table is a
 * pivot of a message and an address, and the user who wrote the row goes
 * through `withPivot`.
 */
final class BaselineRelationsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function models(): array
    {
        $models = [];
        foreach (ModelRelations::classes() as $class) {
            $models[$class] = [$class];
        }

        return $models;
    }

    /** @return array<string, array{string}> */
    public static function pivots(): array
    {
        $pivots = [];
        foreach (ModelRelations::PIVOTS as $pivot) {
            $pivots[$pivot] = [$pivot];
        }

        return $pivots;
    }

    public function test_it_answers_every_foreign_key_with_a_belongs_to_on_the_table_that_holds_it(): void
    {
        $missing = [];
        foreach ($this->modelForeignKeys() as $key) {
            if (in_array($key['table'], ModelRelations::PIVOTS, true)) {
                continue;
            }

            $class = ModelRelations::forTable($key['table'])
                ?? throw new RuntimeException($key['table'].' nemá model.');

            $matching = array_filter(
                $this->owningSides($class),
                static fn (array $side): bool => $side['column'] === $key['column']
                    && $side['target'] === $key['target'],
            );

            if (count($matching) !== 1) {
                $missing[] = $key['table'].'.'.$key['column'].' -> '.$key['target'];
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_it_answers_every_foreign_key_with_a_relation_on_the_table_it_points_at(): void
    {
        $missing = [];
        foreach ($this->modelForeignKeys() as $key) {
            if (in_array($key['table'], ModelRelations::PIVOTS, true)) {
                continue;
            }

            $class = ModelRelations::forTable($key['target'])
                ?? throw new RuntimeException($key['target'].' nemá model.');

            $matching = array_filter(
                $this->dependentSides($class),
                static fn (array $side): bool => $side['column'] === $key['column']
                    && $side['target'] === $key['table'],
            );

            if ($matching === []) {
                $missing[] = $key['target'].' <- '.$key['table'].'.'.$key['column'];
            }
        }

        $this->assertSame([], $missing);
    }

    /**
     * The list of pivot tables is itself a claim that could be abused, since
     * a table on it drops out of the coverage check, so it is checked too: a
     * pivot has no `id` and no model other than a `Pivot` descendant a
     * relation asks for through `using()`.
     */
    #[DataProvider('pivots')]
    public function test_it_joins_both_sides_of_every_pivot_table_with_belongs_to_many(string $pivot): void
    {
        $foreign = array_values(array_map(
            static fn (array $key): string => $key['column'],
            array_filter(
                ModelRelations::foreignKeys(),
                static fn (array $key): bool => $key['table'] === $pivot,
            ),
        ));

        $model = ModelRelations::forTable($pivot);

        $this->assertTrue($model === null || is_subclass_of($model, Pivot::class));
        $this->assertFalse(Schema::hasColumn($pivot, 'id'));
        $this->assertGreaterThanOrEqual(2, count($foreign));

        $relations = [];
        foreach (ModelRelations::classes() as $class) {
            foreach ($this->pivotRelations($class, $pivot) as $relation) {
                $relations[] = $relation;
            }
        }

        $this->assertCount(2, $relations);

        $pairs = array_map(
            static fn (BelongsToMany $relation): array => [
                $relation->getForeignPivotKeyName(),
                $relation->getRelatedPivotKeyName(),
            ],
            $relations,
        );

        $this->assertSame(array_reverse($pairs[0]), $pairs[1]);
        $this->assertSame([], array_diff($pairs[0], $foreign));

        $columns = Schema::getColumnListing($pivot);

        // What a pivot carries beside its two keys has to be in `withPivot`
        // on both relations, otherwise only one side sees it.
        foreach ($relations as $index => $relation) {
            $carried = array_filter($relation->getPivotColumns(), is_string(...));
            sort($carried);
            $rest = array_values(array_diff($columns, $pairs[$index], ['tenant_id']));
            sort($rest);

            $this->assertSame($rest, $carried);
        }
    }

    /**
     * The schema enforces the cardinality only for `user_dashboards.user_id`;
     * every other `hasOne` is a judgement taken from the old version and the
     * production data, so the whole list stands here and cannot change in passing.
     */
    public function test_it_promises_a_single_record_only_where_the_old_version_does(): void
    {
        $single = [];
        foreach (ModelRelations::classes() as $class) {
            foreach (ModelRelations::of($class) as $name => $relation) {
                if ($relation instanceof HasOne) {
                    $single[] = class_basename($class).'::'.$name;
                }
            }
        }
        sort($single);

        $this->assertSame([
            // Should there be several, the relation picks the lowest id, as the old version does.
            'Affiliation::creditAccount',
            // A thread belongs to the one record that opened it (`models/comments_thread.php`).
            'CommentsThread::account',
            'CommentsThread::connectionRequest',
            'CommentsThread::job',
            'CommentsThread::logQueue',
            'CommentsThread::request',
            // The conversion turns the pair around one to one (`App\Legacy\Files\ThumbnailLinks`).
            'File::thumbnail',
            // The computed quota is one row per member (`models/member.php`).
            'Member::allowedSubnetsCount',
            // No member of the production copy has two main users.
            'Member::mainUser',
            // One address of domicile per member (`controllers/members.php`).
            'Member::membersDomicile',
            // The unique index on `operators.member_id`.
            'Member::operator',
            // A subnet has one owner (`models/subnet.php`).
            'Subnet::subnetsOwner',
            // The unique index on `user_dashboards.user_id`.
            'User::dashboard',
        ], $single);
    }

    /**
     * A relation that points at a column or table outside the schema shows
     * only when it is queried, so this goes through all declared ones at once.
     */
    #[DataProvider('models')]
    public function test_it_points_every_declared_relation_at_a_column_and_table_the_schema_has(string $class): void
    {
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

            if (in_array($class.'::'.$name, ModelRelations::OF_A_LISTING, true)) {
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

        $this->assertSame([], $wrong);
    }

    /**
     * Two relations into one table pass the coverage check even with their
     * columns swapped, because each column is still covered once, so only a
     * row in the database tells them apart.
     */
    #[DataProvider('keyPairs')]
    public function test_it_tells_apart_the_two_keys_that_lead_into_one_table(KeyPair $pair): void
    {
        $first = Factory::factoryForModel($pair->target)->createOne();
        $second = Factory::factoryForModel($pair->target)->createOne();

        $row = Factory::factoryForModel($pair->owner)->createOne([
            $pair->columns[0] => $first->getKey(),
            $pair->columns[1] => $second->getKey(),
        ]);

        $this->assertSame($first->getKey(), $this->relatedKey($row, $pair->relations[0]));
        $this->assertSame($second->getKey(), $this->relatedKey($row, $pair->relations[1]));
        $this->assertSame([$row->getKey()], $this->relatedKeys($first, $pair->inverse[0]));
        $this->assertSame([], $this->relatedKeys($first, $pair->inverse[1]));
        $this->assertSame([$row->getKey()], $this->relatedKeys($second, $pair->inverse[1]));
        $this->assertSame([], $this->relatedKeys($second, $pair->inverse[0]));
    }

    /** @return array<string, array{KeyPair}> */
    public static function keyPairs(): array
    {
        return [
            'Transfer' => [new KeyPair(Transfer::class, Account::class,
                ['origin_id', 'destination_id'], ['origin', 'destination'],
                ['outgoingTransfers', 'incomingTransfers'])],
            'BankTransfer' => [new KeyPair(BankTransfer::class, BankAccount::class,
                ['origin_id', 'destination_id'], ['origin', 'destination'],
                ['outgoingBankTransfers', 'incomingBankTransfers'])],
            'MembershipTransfer' => [new KeyPair(MembershipTransfer::class, Affiliation::class,
                ['from_affiliation_id', 'to_affiliation_id'], ['fromAffiliation', 'toAffiliation'],
                ['outgoingMembershipTransfers', 'incomingMembershipTransfers'])],
            'MailMessage' => [new KeyPair(MailMessage::class, User::class,
                ['from_id', 'to_id'], ['sender', 'recipient'],
                ['sentMailMessages', 'receivedMailMessages'])],
            'ConnectionRequest' => [new KeyPair(ConnectionRequest::class, User::class,
                ['added_user_id', 'decided_user_id'], ['addedUser', 'decidedUser'],
                ['addedConnectionRequests', 'decidedConnectionRequests'])],
            'JobReportMaterial' => [new KeyPair(JobReportMaterial::class, User::class,
                ['added_by_id', 'last_edit_by_id'], ['addedBy', 'lastEditBy'],
                ['addedJobReportMaterials', 'editedJobReportMaterials'])],
            'Job' => [new KeyPair(Job::class, User::class,
                ['user_id', 'added_by_id'], ['user', 'addedBy'],
                ['jobs', 'addedJobs'])],
            'JobReport' => [new KeyPair(JobReport::class, User::class,
                ['user_id', 'added_by_id'], ['user', 'addedBy'],
                ['jobReports', 'addedJobReports'])],
            'Subnet' => [new KeyPair(Subnet::class, SpeedClass::class,
                ['applicant_speed_class_id', 'regular_member_speed_class_id'],
                ['applicantSpeedClass', 'regularMemberSpeedClass'],
                ['applicantSubnets', 'regularMemberSubnets'])],
            'IfacesRelationship' => [new KeyPair(IfacesRelationship::class, Iface::class,
                ['iface_id', 'parent_iface_id'], ['iface', 'parentIface'],
                ['parentRelationships', 'childRelationships'])],
        ];
    }

    /** After the conversion the thumbnail points at the original, not the original at the thumbnail. */
    public function test_it_reads_a_thumbnail_and_its_original_in_the_direction_the_conversion_left_them(): void
    {
        $original = File::factory()->create();
        $thumbnail = File::factory()->create(['file_id' => $original->id]);

        $this->assertSame($original->id, $thumbnail->original?->id);
        $this->assertSame($thumbnail->id, $original->thumbnail?->id);
        $this->assertNull($original->original);
    }

    public function test_it_carries_the_columns_a_pivot_holds_beside_its_two_keys(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();

        $user->contacts()->attach($contact, ['mail_redirection' => true, 'comment' => 'služební']);

        $pivot = $user->contacts()->first()?->getAttribute('pivot');
        $this->assertInstanceOf(Pivot::class, $pivot);

        $values = $pivot->getAttributes();

        $this->assertTrue($values['mail_redirection'] ?? null);
        $this->assertSame('služební', $values['comment'] ?? null);
        $this->assertSame($user->id, $contact->users()->first()?->id);
    }

    public function test_it_finds_the_record_a_comments_thread_was_opened_for(): void
    {
        $thread = CommentsThread::factory()->create();
        $request = Request::factory()->create(['comments_thread_id' => $thread->id]);

        $this->assertSame($request->id, $thread->request?->id);
        $this->assertNull($thread->account);
        $this->assertSame($thread->id, $request->commentsThread?->id);
    }

    /**
     * The `type` of `device_active_links_map` decides whether `device_id`
     * means a device or a template, and their ids overlap, so without the
     * filter templates would turn up among a link's devices.
     */
    public function test_it_keeps_the_rows_that_mean_a_template_out_of_a_links_devices(): void
    {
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

        $this->assertSame([$device->getKey()], $this->relatedKeys($link, 'devices'));
        $this->assertSame([$link->getKey()], $this->relatedKeys($device, 'activeLinks'));
    }

    /**
     * @param  class-string<Model>  $class
     * @return list<array{column: string, target: string}>
     */
    private function owningSides(string $class): array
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
     * @param  class-string<Model>  $class
     * @return list<array{column: string, target: string}>
     */
    private function dependentSides(string $class): array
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
     * The tables of the framework and of spatie have no model, so their keys
     * are left out by having no model on the table the key points at.
     *
     * @return list<array{table: string, column: string, target: string}>
     */
    private function modelForeignKeys(): array
    {
        $keys = [];
        foreach (ModelRelations::foreignKeys() as $key) {
            if ($key['target'] === 'tenants' || ModelRelations::forTable($key['target']) === null) {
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
    private function pivotRelations(string $class, string $pivot): array
    {
        $found = [];
        foreach (ModelRelations::of($class) as $relation) {
            if ($relation instanceof BelongsToMany && $relation->getTable() === $pivot) {
                $found[] = $relation;
            }
        }

        return $found;
    }

    private function relatedKey(Model $model, string $relation): mixed
    {
        $value = $model->getRelationValue($relation);

        return $value instanceof Model ? $value->getKey() : null;
    }

    /** @return list<mixed> */
    private function relatedKeys(Model $model, string $relation): array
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
}
