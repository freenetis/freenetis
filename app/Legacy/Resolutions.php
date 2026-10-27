<?php

declare(strict_types=1);

namespace App\Legacy;

use App\Legacy\Preflight\Finding;
use InvalidArgumentException;

/**
 * Rozhodnutí o blokujících nálezech (5.8), uložená v souboru, aby zkušební
 * i ostrý běh dopadly stejně.
 *
 *     {"resolutions": [
 *       {"code": "reference.orphan", "table": "ifaces", "column": "device_id",
 *        "action": "delete-rows", "note": "proč"}
 *     ]}
 *
 * Preflight podle nich blokující nález označí za vyřešený, převod (F2b.2)
 * je provede. Neznámá akce je chyba, ne tichý ignor — rozhodnutí, které
 * se neprovede, je horší než žádné.
 */
final readonly class Resolutions
{
    /** Akce, které k nálezu dávají smysl. */
    private const array ACTIONS = [
        'reference.orphan' => ['delete-rows', 'set-null'],
        'value.required_null' => ['delete-rows', 'set-value'],
        'unique.duplicate' => ['keep-lowest-id', 'set-null'],
        'value.zero_date' => ['delete-rows', 'set-value'],
        'value.not_boolean' => ['delete-rows', 'set-value'],
        'value.not_whole' => ['delete-rows', 'round'],
        'value.out_of_range' => ['delete-rows', 'set-null'],
        'value.too_long' => ['delete-rows', 'truncate'],
        'value.invalid_address' => ['delete-rows', 'set-null'],
        'value.invalid_json' => ['delete-rows', 'set-null'],
        'time.nonexistent' => ['shift-forward'],
        'money.balance_drift' => ['recalculate', 'keep'],
        'gps.swapped' => ['swap-back', 'set-null'],
    ];

    /** @param  list<array{code: string, table: string|null, column: string|null, action: string}>  $entries */
    private function __construct(private array $entries) {}

    public static function none(): self
    {
        return new self([]);
    }

    public static function fromFile(string $path): self
    {
        $decoded = json_decode((string) file_get_contents($path), true);
        $entries = [];

        foreach (is_array($decoded) && is_array($decoded['resolutions'] ?? null) ? $decoded['resolutions'] : [] as $entry) {
            $entries[] = self::entry(is_array($entry) ? $entry : []);
        }

        return new self($entries);
    }

    public function apply(Finding $finding): Finding
    {
        foreach ($this->entries as $entry) {
            if ($entry['code'] === $finding->code && $entry['table'] === $finding->table && $entry['column'] === $finding->column) {
                return $finding->resolvedBy($entry['action']);
            }
        }

        return $finding;
    }

    /**
     * @param  array<mixed>  $entry
     * @return array{code: string, table: string|null, column: string|null, action: string}
     */
    private static function entry(array $entry): array
    {
        $code = is_string($entry['code'] ?? null) ? $entry['code'] : '';
        $action = is_string($entry['action'] ?? null) ? $entry['action'] : '';

        if (! in_array($action, self::ACTIONS[$code] ?? [], true)) {
            throw new InvalidArgumentException("Rozhodnutí `{$action}` k nálezu `{$code}` neexistuje.");
        }

        return [
            'code' => $code,
            'table' => is_string($entry['table'] ?? null) ? $entry['table'] : null,
            'column' => is_string($entry['column'] ?? null) ? $entry['column'] : null,
            'action' => $action,
        ];
    }
}
