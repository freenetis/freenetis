<?php

declare(strict_types=1);

namespace App\Legacy;

use App\Legacy\Preflight\Finding;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * Decisions on blocking findings, kept in a file so that the trial run
 * and the real run end the same.
 *
 *     {"resolutions": [
 *       {"code": "reference.orphan", "table": "ifaces", "column": "device_id",
 *        "action": "delete-rows", "note": "why"}
 *     ]}
 *
 * The file belongs to the installation and may be written by hand. An
 * unknown action is an error: a decision that is not carried out is worse
 * than none.
 */
final readonly class Resolutions
{
    /** The action that carries a value entered by the admin. */
    public const string SET_VALUE = 'set-value';

    /** Finding code => actions that make sense for it. */
    private const array ACTIONS = [
        'reference.orphan' => ['delete-rows', 'set-null'],
        'reference.cascade' => ['delete-rows', 'set-null'],
        'value.required_null' => ['delete-rows', 'set-value'],
        'unique.duplicate' => ['keep-lowest-id', 'set-null'],
        'value.zero_date' => ['delete-rows', 'set-value'],
        'value.empty_required' => ['set-value', 'delete-rows'],
        'value.truncated_ipv6' => ['set-value', 'delete-rows'],
        'value.not_boolean' => ['delete-rows', 'set-value'],
        'value.not_whole' => ['delete-rows', 'round'],
        'value.out_of_range' => ['delete-rows', 'set-null'],
        'value.too_long' => ['delete-rows', 'truncate'],
        'value.invalid_address' => ['delete-rows', 'set-null'],
        'value.invalid_json' => ['delete-rows', 'set-null'],
        'value.nul_byte' => ['strip-nul', 'delete-rows', 'set-value'],
        'time.nonexistent' => ['shift-forward'],
        'money.balance_drift' => ['recalculate', 'keep'],
        'gps.swapped' => ['swap-back', 'set-null'],
        'setting.not_its_type' => ['keep', 'set-value'],
        'files.missing' => ['keep-record', 'delete-rows'],
        'files.changed' => ['take-disk', 'keep-record', 'delete-rows'],
    ];

    /** @param  list<Decision>  $decisions */
    private function __construct(private array $decisions) {}

    public static function none(): self
    {
        return new self([]);
    }

    /** A broken file is an error: read as empty, the wizard would overwrite it on its first save. */
    public static function fromFile(string $path): self
    {
        try {
            $decoded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }

        if (! is_array($decoded) || ! is_array($decoded['resolutions'] ?? null)) {
            throw new InvalidArgumentException("Soubor {$path} není soubor s rozhodnutími (čekám {\"resolutions\": [...]}).");
        }

        $decisions = [];

        foreach ($decoded['resolutions'] as $entry) {
            $decisions[] = self::checked(self::entry(is_array($entry) ? $entry : []));
        }

        return new self($decisions);
    }

    /** Like `fromFile()`, but a missing file means nothing has been decided yet. */
    public static function load(string $path): self
    {
        return is_file($path) ? self::fromFile($path) : self::none();
    }

    /** @return list<string> actions the import can perform for the finding; empty means no decision resolves it */
    public static function actionsFor(string $code): array
    {
        return self::ACTIONS[$code] ?? [];
    }

    /**
     * An interrupted import resumes only under the same decisions: the tables
     * already loaded carry the earlier ones.
     */
    public function fingerprint(): string
    {
        $decisions = array_map(static fn (Decision $decision): array => $decision->toArray(), $this->decisions);
        sort($decisions);

        return hash('sha256', json_encode($decisions, JSON_THROW_ON_ERROR));
    }

    public function count(): int
    {
        return count($this->decisions);
    }

    public function apply(Finding $finding): Finding
    {
        $decision = $this->decisionFor($finding);

        return $decision instanceof Decision ? $finding->resolvedBy($decision->action) : $finding;
    }

    public function decisionFor(Finding $finding): ?Decision
    {
        foreach ($this->decisions as $decision) {
            if ($decision->concerns($finding)) {
                return $decision;
            }
        }

        return null;
    }

    /** Replaces an earlier decision on the same place. */
    public function with(Decision $decision): self
    {
        $kept = array_filter($this->decisions, static fn (Decision $other): bool => ! $other->samePlaceAs($decision));

        return new self([...array_values($kept), self::checked($decision)]);
    }

    /** Written in one go: an interrupted write must not leave half of the decisions. */
    public function save(string $path): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0o750, true) && ! is_dir($directory)) {
            throw new RuntimeException("Adresář {$directory} nejde založit.");
        }

        $json = json_encode(
            ['resolutions' => array_map(static fn (Decision $decision): array => $decision->toArray(), $this->decisions)],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $temporary = $path.'.tmp';
        file_put_contents($temporary, $json."\n");
        rename($temporary, $path);
    }

    /** @param  array<mixed>  $entry */
    private static function entry(array $entry): Decision
    {
        $text = static fn (string $key): ?string => is_string($entry[$key] ?? null) ? $entry[$key] : null;
        $value = $entry['value'] ?? null;

        return new Decision(
            $text('code') ?? '',
            $text('table'),
            $text('column'),
            $text('action') ?? '',
            is_int($value) || is_float($value) ? (string) $value : $text('value'),
            $text('note'),
        );
    }

    private static function checked(Decision $decision): Decision
    {
        if (! in_array($decision->action, self::actionsFor($decision->code), true)) {
            throw new InvalidArgumentException("Rozhodnutí `{$decision->action}` k nálezu `{$decision->code}` neexistuje.");
        }

        if ($decision->action === self::SET_VALUE && $decision->value === null) {
            throw new InvalidArgumentException("Rozhodnutí `set-value` u `{$decision->table}.{$decision->column}` nemá hodnotu.");
        }

        return $decision;
    }
}
