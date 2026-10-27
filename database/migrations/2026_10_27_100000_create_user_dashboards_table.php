<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rozložení úvodní stránky uživatele (kapitola 5.17).
 *
 * Uživatel widgety skryje nebo přeřadí a volba se ukládá na server, ne do
 * prohlížeče — technik otevírá úvodní stránku na notebooku i na telefonu.
 * Jeden řádek na uživatele; `layout` nese `v` jako verzi tvaru, stejně
 * jako uložené pohledy gridu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_dashboards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->jsonb('layout');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_dashboards');
    }
};
