<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Uložené pohledy na grid — náhrada za `filter_queries` (kapitola 5.2.4).
 *
 * Jeden pojem místo tří: filtr, sloupce, řazení a velikost stránky
 * pohromadě. Dnešní `filter_queries` ukládá **aliasy tabulek ze SQL**
 * (`{"tables":{"device_name":"mh"}}`) přicházející z klientského vstupu,
 * **číselné kódy operátorů** a čtyři souběžná pole držená jen pořadím
 * indexu — a nemá `user_id`, takže všech 66 filtrů je společných.
 *
 * Ukládá se na server, ne do prohlížeče: technik pracuje na notebooku
 * i na telefonu a nastavení mu má zůstat. Poslední použitý stav bez názvu
 * je **koncept** (`kind = draft`) téhož uživatele a gridu, takže
 * `user_grid_preferences` se nezavádí.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grid_views', function (Blueprint $table): void {
            $table->id();
            $table->string('grid_id');
            // Bez vlastníka = sdílený pohled, který spravuje správce.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->jsonb('definition');
            $table->string('visibility')->default('private');
            $table->string('kind')->default('saved');
            $table->boolean('is_default')->default(false);
            // Výchozí pro ty, kdo vlastní pohled nemají. Dnešní `default`
            // ve `filter_queries` platí všem, protože vlastník neexistuje.
            $table->boolean('is_org_default')->default(false);
            $table->timestampsTz();

            $table->index(['grid_id', 'user_id']);
        });

        $this->onePerOwner('grid_views_one_draft', "kind = 'draft'", 'user_id');
        $this->onePerOwner('grid_views_one_default', 'is_default', 'user_id');
        $this->oneGlobal('grid_views_one_org_default', 'is_org_default');
    }

    /** Jeden koncept a jeden výchozí pohled na uživatele a grid. */
    private function onePerOwner(string $name, string $when, string $owner): void
    {
        DB::statement(
            "CREATE UNIQUE INDEX {$name} ON grid_views (grid_id, {$owner}) WHERE {$when}"
        );
    }

    /** Výchozí pohled organizace je jeden na grid a nemá vlastníka. */
    private function oneGlobal(string $name, string $when): void
    {
        DB::statement(
            "CREATE UNIQUE INDEX {$name} ON grid_views (grid_id) WHERE {$when} AND user_id IS NULL"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('grid_views');
    }
};
