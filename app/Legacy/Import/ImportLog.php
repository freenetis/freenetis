<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Které kroky importu doběhly — v cílové databázi, ve stejné transakci
 * jako krok sám. Krok je tak buď hotový i zapsaný, nebo ani jedno, a
 * přerušený import ví přesně, kde pokračovat.
 *
 * Tabulka do schématu nepatří: vznikne se začátkem importu a po jeho
 * dokončení zmizí, aby převedená databáze měla stejné schéma jako čerstvá
 * instalace (F2b.6).
 */
final class ImportLog
{
    public const string TABLE = 'legacy_import_steps';

    /** Rozhodnutí, pod kterými běh začal — podle nich se pozná, že se mezitím změnila. */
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

    /** Otisk rozhodnutí přerušeného běhu; `null`, když tu po něm nezůstal. */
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

    /** Zapisuje se uvnitř transakce kroku. */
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
