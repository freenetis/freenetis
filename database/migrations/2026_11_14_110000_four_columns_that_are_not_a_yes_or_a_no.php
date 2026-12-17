<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Four columns the baseline made `boolean` hold an enumeration.
 *
 * The `tinyint` rule measures the snapshot: a column holding only 0 and 1
 * becomes `boolean`. It misleads here, because the code knows a value this
 * installation has not used yet: `Job_report_Model::PAYMENT_OTHER = 2` and
 * `Message_Model::SELF_CANCEL_IP = 2`. On an installation that used it the
 * conversion would stop on "invalid input syntax for type boolean".
 *
 * `invoices.invoice_type` and `sms_messages.type` have two values that are
 * not flags: an invoice is issued or received, a message received or sent.
 *
 * `messages.self_cancel` may be NULL, and is for fourteen messages of the
 * production copy, so the type changes through `::int` to keep NULL NULL.
 * Postgres has no direct `boolean::smallint`, and a `CASE WHEN` would turn
 * NULL into zero.
 */
return new class extends Migration
{
    /** @var array<string, string> table => column */
    private const array COLUMNS = [
        'invoices' => 'invoice_type',
        'job_reports' => 'payment_type',
        'messages' => 'self_cancel',
        'sms_messages' => 'type',
    ];

    /** The only one of them with a default in the baseline. */
    private const string WITH_DEFAULT = 'job_reports';

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE smallint USING {$column}::int::smallint");
        }

        $column = self::COLUMNS[self::WITH_DEFAULT];
        DB::statement('ALTER TABLE '.self::WITH_DEFAULT." ALTER COLUMN {$column} SET DEFAULT 0");
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE boolean USING {$column} <> 0");
        }

        $column = self::COLUMNS[self::WITH_DEFAULT];
        DB::statement('ALTER TABLE '.self::WITH_DEFAULT." ALTER COLUMN {$column} SET DEFAULT false");
    }
};
