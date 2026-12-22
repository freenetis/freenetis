<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;

/**
 * What the import does with the rows of one finding: the admin's decision
 * for a blocking one, the deterministic conversion preflight announced
 * for the others.
 */
final readonly class Fate
{
    public const string DELETE = 'delete-rows';

    public const string SET_NULL = 'set-null';

    /** The row is unchanged, only counted in the protocol. */
    public const string KEEP = 'keep';

    /** Text escaped for HTML becomes plain. */
    public const string UNESCAPE = 'unescape';

    private const array DETERMINISTIC = [
        'value.zero_date' => self::SET_NULL,
        'value.empty_as_null' => self::SET_NULL,
        'value.truncated_ipv6' => self::SET_NULL,
        'reference.zero_as_null' => self::SET_NULL,
        'reference.cascade_delete' => self::DELETE,
        'reference.cascade_null' => self::SET_NULL,
        'gps.empty' => self::SET_NULL,
        'gps.zero_point' => self::SET_NULL,
        'gps.not_wgs84' => self::SET_NULL,
        'value.escaped_html' => self::UNESCAPE,
        'value.rounded' => self::KEEP,
        'time.ambiguous' => self::KEEP,
        'gps.shape' => self::KEEP,
    ];

    /** Actions on a whole table, not on rows; a separate step performs them. */
    private const array TABLE_WIDE = ['recalculate', 'keep'];

    private function __construct(
        public Finding $finding,
        public string $action,
        public Rows $rows,
        public ?string $value,
    ) {}

    /**
     * @param  list<Finding>  $findings  preflight findings with decisions
     * @param  callable(Finding): ?string  $valueOf  the value supplied by the decision `set-value`
     * @return list<self> fates of the table's rows
     */
    public static function forTable(string $table, array $findings, callable $valueOf): array
    {
        $fates = [];

        foreach ($findings as $finding) {
            $action = self::action($finding);

            if ($finding->table !== $table || $action === null || ($finding->code === 'money.balance_drift' && in_array($action, self::TABLE_WIDE, true))) {
                continue;
            }

            if (! $finding->rows instanceof Rows) {
                throw new ImportFailure("Nález {$finding->code} u {$finding->place()} nejmenuje řádky, takže rozhodnutí `{$action}` nejde provést.");
            }

            $fates[] = new self($finding, $action, $finding->rows, $valueOf($finding));
        }

        return $fates;
    }

    public static function action(Finding $finding): ?string
    {
        return $finding->severity === Severity::Blocker ? $finding->resolution : (self::DETERMINISTIC[$finding->code] ?? null);
    }

    public function deletes(): bool
    {
        return $this->action === self::DELETE || $this->action === 'keep-lowest-id';
    }

    /** Decoded once: `&amp;lt;` is somebody's written `&lt;`. */
    public static function unescaped(string $text): string
    {
        return htmlspecialchars_decode($text, ENT_QUOTES | ENT_HTML401);
    }

    /** @return list<string> */
    public function columns(): array
    {
        return $this->finding->columns();
    }

    public function key(): string
    {
        return "{$this->finding->code} {$this->finding->place()} ({$this->action})";
    }
}
