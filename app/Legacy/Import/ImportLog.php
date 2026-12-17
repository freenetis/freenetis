<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finished import steps, kept in the target database in the same
 * transaction as the step: a step is either done and recorded or neither,
 * so an interrupted import knows where to resume.
 *
 * The table is not part of the schema: it appears when the import starts
 * and goes when it ends, so the converted database has the schema of a
 * fresh installation.
 */
final class ImportLog
{
    public const string TABLE = 'legacy_import_steps';

    /** The decisions the run started under, to tell that they have changed since. */
    public const string RUN = 'legacy_import_run';

    public function exists(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    public function start(string $resolutions): void
    {
        Schema::create(self::TABLE, static function (Blueprint $table): void {
            $table->string('step')->primary();
            $table->jsonb('result');
            $table->timestampTz('finished_at')->useCurrent();
        });

        Schema::create(self::RUN, static function (Blueprint $table): void {
            $table->string('resolutions');
            $table->timestampTz('started_at')->useCurrent();
        });

        DB::table(self::RUN)->insert(['resolutions' => $resolutions]);
    }

    /** The fingerprint of the interrupted run's decisions; null when none is left. */
    public function resolutions(): ?string
    {
        if (! Schema::hasTable(self::RUN)) {
            return null;
        }

        $value = DB::table(self::RUN)->value('resolutions');

        return is_string($value) ? $value : null;
    }

    public function done(Step $step): bool
    {
        return DB::table(self::TABLE)->where('step', $step->key())->exists();
    }

    /** Must be called inside the step's transaction. */
    public function record(StepResult $result): void
    {
        DB::table(self::TABLE)->insert(['step' => $result->step, 'result' => json_encode($result->toArray(), JSON_THROW_ON_ERROR)]);
    }

    /** @return list<StepResult> */
    public function results(): array
    {
        $results = [];

        foreach (DB::table(self::TABLE)->orderBy('finished_at')->get() as $row) {
            $saved = is_string($row->result ?? null) ? json_decode($row->result, true) : null;
            $results[] = StepResult::fromArray(is_string($row->step ?? null) ? $row->step : '', is_array($saved) ? $saved : []);
        }

        return $results;
    }

    public function finish(): void
    {
        Schema::drop(self::TABLE);
        Schema::dropIfExists(self::RUN);
    }
}
