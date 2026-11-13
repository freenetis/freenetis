<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dvě tabulky práv k souborům staré verze zanikají (N5, F2b.4).
 *
 * `files_permissions` je v produkci prázdná a práva na jednotlivý soubor
 * se nezavádějí. `file_categories_permissions` má šest řádků a všechny
 * pro jednu skupinu; převod je mění na globální `files.view/edit/delete`.
 *
 * Obě visely na `aro_group_id`, a protože `aro_groups` v novém schématu
 * není, zůstaly by po převodu ležet s odkazem, který nikam nevede — druhá
 * pravda o přístupu k souborům vedle rolí, bez cizího klíče a bez toho,
 * aby se jí někdo ptal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('file_categories_permissions');
        Schema::dropIfExists('files_permissions');
    }

    public function down(): void
    {
        Schema::create('files_permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('file_id');
            $table->bigInteger('aro_group_id');
            $table->smallInteger('edit')->default(0);
            $table->index('aro_group_id');
            $table->index('file_id');
            $table->foreign('file_id')->references('id')->on('files')->cascadeOnDelete();
        });

        Schema::create('file_categories_permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('file_category_id');
            $table->bigInteger('aro_group_id');
            $table->boolean('edit');
            $table->index('aro_group_id');
            $table->index('file_category_id');
            $table->foreign('file_category_id')->references('id')->on('file_categories')->cascadeOnDelete();
        });
    }
};
