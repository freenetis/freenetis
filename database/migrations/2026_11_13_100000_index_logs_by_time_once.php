<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `logs` se neoddíluje, maže se podle času (5.8, „Údržba místo
 * partitioningu").
 *
 * Stará verze drží denní oddíly přes `TO_DAYS()` a po 31 dnech je zahazuje;
 * nová místo toho plánuje `DELETE … WHERE time < now() - interval '31 days'`,
 * což bez indexu na `time` přečte celou tabulku.
 *
 * `id` index nepotřebuje: ve staré verzi tabulka primární klíč nemá a nese
 * nad `id` obyčejný index, v baseline je `id` primární klíč — dva indexy nad
 * týmž sloupcem u tabulky, do které se píše nejvíc ze všech.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logs', function (Blueprint $table): void {
            $table->dropIndex(['id']);
            $table->index('time');
        });
    }

    public function down(): void
    {
        Schema::table('logs', function (Blueprint $table): void {
            $table->dropIndex(['time']);
            $table->index('id');
        });
    }
};
