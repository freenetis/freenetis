<?php

declare(strict_types=1);

namespace App\Legacy\Activity;

use App\Domain\Activity\ConcealedAttributes;
use App\Legacy\Import\StepResult;
use App\Legacy\Import\ValueConverter;
use App\Legacy\Schema\EscapedText;
use App\Legacy\Schema\LegacySchema;
use App\Support\Database\MorphMap;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * Converts legacy `logs` into the audit log `activity_log` (F4.17).
 *
 * Legacy wrote the new values of the changed columns only (`ORM::log_action()`): an update has no old values and
 * a deletion none at all. `table_name` is the morph alias already (`MorphMap`), the tables of dropped modules
 * included. Secrets are said to have changed, never with their value: legacy wrote the password hash of an added
 * user.
 *
 * A value escaped for HTML is decoded as its column is (`EscapedText`), or a record and its history would differ.
 *
 * Legacy deleted for good, and the import continues each sequence after the highest id it brought over: a record
 * or a user that is gone would lend its id to the next one added. A record that is gone keeps its id in
 * `properties.legacy_subject_id` instead, a person that is gone leaves their records anonymous (`ForgetPerson`).
 */
final class ActivityConversion
{
    public const string STEP = '@activity';

    public const string TABLE = 'logs';

    private const array EVENTS = [1 => 'created', 2 => 'deleted', 3 => 'updated'];

    private const int CHUNK = 1000;

    private const array PEOPLE = ['users', 'members'];

    /** @var array<string, list<string>> */
    private array $concealed = [];

    /** @var array<string, array<int, true>> */
    private array $existing = [];

    public function run(): StepResult
    {
        $started = microtime(true);
        $read = 0;
        $written = 0;
        $changes = [];
        $batch = [];

        foreach (DB::connection(LegacySchema::CONNECTION)->table(self::TABLE)->lazyById(self::CHUNK) as $legacy) {
            $read++;
            $row = (array) $legacy;
            $event = self::EVENTS[$this->number($row['action'] ?? null)] ?? null;

            if ($event === null) {
                $changes['logs.action (unknown, left out)'] = ($changes['logs.action (unknown, left out)'] ?? 0) + 1;

                continue;
            }

            $batch[] = $this->record($row, $event, $changes);

            if (count($batch) === self::CHUNK) {
                $written += $this->write($batch);
                $batch = [];
            }
        }

        $written += $this->write($batch);

        return new StepResult(self::STEP, $read, $written, $changes, microtime(true) - $started);
    }

    /**
     * @param  array<mixed>  $row
     * @param  array<string, int>  $changes
     * @return array<string, mixed>
     */
    private function record(array $row, string $event, array &$changes): array
    {
        $type = $this->type($row);
        $values = $this->plain($row, $this->values($row['values'] ?? null), $changes);
        $concealed = array_values(array_intersect($this->concealedOf($type), array_keys($values)));

        foreach ($concealed as $attribute) {
            $values[$attribute] = null;
        }

        if ($concealed !== []) {
            $changes['logs.values (secret left out)'] = ($changes['logs.values (secret left out)'] ?? 0) + 1;
        }

        $at = ValueConverter::pragueInstant(is_string($row['time'] ?? null) ? $row['time'] : 'now');
        $subject = $this->number($row['object_id'] ?? null);
        $causer = $this->number($row['user_id'] ?? null);

        $gone = $this->gone($type, $subject, $values, $changes);
        $properties = [
            ...($concealed === [] ? [] : ['concealed' => $concealed]),
            ...($gone ? ['legacy_subject_id' => $subject] : []),
        ];

        return [
            'log_name' => 'default',
            'description' => $event,
            'subject_type' => $type,
            'subject_id' => $gone ? null : $subject,
            'event' => $event,
            'causer_type' => $this->exists('users', $causer) ? 'users' : null,
            'causer_id' => $this->exists('users', $causer) ? $causer : null,
            'attribute_changes' => $values === [] ? null : json_encode(['attributes' => $values], JSON_THROW_ON_ERROR),
            'properties' => json_encode($properties === [] ? (object) [] : $properties, JSON_THROW_ON_ERROR),
            'created_at' => $at,
            'updated_at' => $at,
        ];
    }

    /**
     * A table of a dropped module has no verdict on its columns, so its values stay as they are.
     *
     * @param  array<mixed>  $row
     * @param  array<string, mixed>  $values
     * @param  array<string, int>  $changes
     * @return array<string, mixed>
     */
    private function plain(array $row, array $values, array &$changes): array
    {
        $table = is_string($row['table_name'] ?? null) ? $row['table_name'] : '';

        if (! isset(MorphMap::MODELS[$table])) {
            return $values;
        }

        $plain = EscapedText::decoded($table, $values);

        if ($plain !== $values) {
            $changes['logs.values (unescaped from HTML)'] = ($changes['logs.values (unescaped from HTML)'] ?? 0) + 1;
        }

        return $plain;
    }

    /**
     * A fee of the association itself went to the table of its default fees under the id it had.
     *
     * @param  array<mixed>  $row
     */
    private function type(array $row): string
    {
        $type = is_string($row['table_name'] ?? null) ? $row['table_name'] : '';

        return $type === 'members_fees' && $this->exists('operator_default_fees', $this->number($row['object_id'] ?? null))
            ? 'operator_default_fees'
            : $type;
    }

    /**
     * Whether the record is no longer there; a person that is gone takes their values along.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, int>  $changes
     */
    private function gone(string $type, int $subject, array &$values, array &$changes): bool
    {
        if ($this->exists($type, $subject)) {
            return false;
        }

        $changes['logs.object_id (record gone, kept aside)'] = ($changes['logs.object_id (record gone, kept aside)'] ?? 0) + 1;

        if (in_array($type, self::PEOPLE, true)) {
            $values = [];
        }

        return true;
    }

    /** A type with no model of its own never gets a record again; its id stays. */
    private function exists(string $type, int $id): bool
    {
        if (! isset(MorphMap::MODELS[$type])) {
            return $type !== 'users';
        }

        $this->existing[$type] ??= array_fill_keys(DB::table($type)->pluck('id')->map(static fn (mixed $one): int => is_numeric($one) ? (int) $one : 0)->all(), true);

        return isset($this->existing[$type][$id]);
    }

    private function number(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /** @return array<string, mixed> */
    private function values(mixed $json): array
    {
        if (! is_string($json) || $json === '') {
            return [];
        }

        try {
            $values = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($values) ? array_filter($values, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }

    /** @return list<string> */
    private function concealedOf(string $type): array
    {
        if (! isset($this->concealed[$type])) {
            $class = MorphMap::MODELS[$type] ?? null;
            $this->concealed[$type] = $class === null ? ConcealedAttributes::secrets() : ConcealedAttributes::of(new $class);
        }

        return $this->concealed[$type];
    }

    /** @param  list<array<string, mixed>>  $batch */
    private function write(array $batch): int
    {
        if ($batch !== []) {
            $tenant = app(Tenancy::class)->writing();
            DB::table('activity_log')->insert(array_map(static fn (array $row): array => [...$row, 'tenant_id' => $tenant], $batch));
        }

        return count($batch);
    }
}
