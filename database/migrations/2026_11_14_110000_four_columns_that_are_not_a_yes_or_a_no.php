<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Čtyři sloupce, které baseline udělala `boolean`, nesou výčet (F3.2).
 *
 * Pravidlo pro `tinyint` měří data snímku: sloupec, ve kterém je jen 0 a 1,
 * se převádí na `boolean`. U těchhle čtyř to měření lže, protože kód má
 * pro ně další hodnotu, kterou tahle instalace zatím nepoužila:
 * `Job_report_Model::PAYMENT_OTHER = 2` a `Message_Model::SELF_CANCEL_IP = 2`.
 * Na instalaci, která ji použila, by se převod zastavil na „invalid input
 * syntax for type boolean".
 *
 * `invoices.invoice_type` a `sms_messages.type` mají dvě hodnoty, ale nejsou
 * to příznaky: faktura je vydaná, nebo přijatá, zpráva přijatá, nebo
 * odeslaná. Stará verze je kreslí jako výběr, ne jako přepínač — stejné
 * rozhodnutí padlo ve formuláři (`invoices/add`, `no_bool_switch`).
 *
 * `messages.self_cancel` smí být NULL a v kopii produkce to u čtrnácti zpráv
 * je; převod typu proto jde přes `::int`, aby NULL zůstalo NULL. Postgres
 * neumí `boolean::smallint` přímo a `CASE WHEN sloupec THEN 1 ELSE 0 END` by
 * z NULL udělal nulu — tichou změnu dat uvnitř migrace typu.
 */
return new class extends Migration
{
    /** @var array<string, string> tabulka => sloupec */
    private const array COLUMNS = [
        'invoices' => 'invoice_type',
        'job_reports' => 'payment_type',
        'messages' => 'self_cancel',
        'sms_messages' => 'type',
    ];

    /** Jediný z nich, který má v baseline výchozí hodnotu. */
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
