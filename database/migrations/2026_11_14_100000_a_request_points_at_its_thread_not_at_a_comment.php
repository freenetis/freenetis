<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `requests.comments_thread_id` míří na vlákno, ne na komentář (F3.1).
 *
 * Stará verze klíč deklaruje proti `comments`
 * (`db_upgrades/upgrade_1.1.0.php:430`), ale sloupec nese vlákno a aplikace
 * ho tak používá: `controllers/requests.php:909` jím čte komentáře vlákna
 * a `:921` odkazuje na `comments/add/<id>`. Baseline tu záměnu převzala.
 *
 * Co by to v novém schématu dělalo: `ON DELETE SET NULL` odpojí vlákno
 * žádosti ve chvíli, kdy zmizí **komentář** s týmž číslem, a zápis vlákna,
 * jehož číslo mezi komentáři není, se odmítne. Na kopii produkce má sloupec
 * hodnotu u 14 z 59 žádostí a všech 14 čísel je i v `comments_threads`,
 * takže převod se tím nezdrží.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requests', function (Blueprint $table): void {
            $table->dropForeign(['comments_thread_id']);
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table): void {
            $table->dropForeign(['comments_thread_id']);
            $table->foreign('comments_thread_id')->references('id')->on('comments')->nullOnDelete();
        });
    }
};
