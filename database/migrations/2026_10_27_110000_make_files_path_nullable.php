<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `files.path` je klíč souboru v úložišti (5.15, F2b.3), ne cesta
 * s uživatelským jménem: SHA-256 obsahu.
 *
 * - **Není jedinečný.** Tentýž obsah nahraný víckrát má jeden klíč a sdílí
 *   ho víc záznamů; obsah se smí smazat, až když na něj neukazuje žádný.
 *   Index zůstává kvůli téhle otázce.
 * - **Smí být prázdný**, když obsah k dispozici není — při převodu na disku
 *   chyběl. Záznam o fotce člena se kvůli tomu nemaže: poctivé „soubor
 *   není k dispozici" je lepší než zmizelý záznam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->dropUnique(['path']);
            $table->string('path')->nullable()->change();
            $table->index('path');
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->dropIndex(['path']);
            $table->string('path')->nullable(false)->change();
            $table->unique('path');
        });
    }
};
