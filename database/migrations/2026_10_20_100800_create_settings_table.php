<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nastavení aplikace — náhrada za k/v tabulku `config` staré verze (5.5).
 *
 * Tabulka zůstává klíč/hodnota, protože 144 klíčů mění správce za běhu
 * a sloupec na každý z nich by znamenal migraci při každé změně. Typ,
 * výchozí hodnota a to, jestli je klíč tajemství, jsou **v kódu**
 * (`database/seeders/data/settings.php`), ne v datech — `'0'` v textovém
 * sloupci by jinak nešlo odlišit od vypnutého přepínače.
 *
 * Hodnota tajemství se ukládá zašifrovaně; stará verze ji drží v otevřené
 * podobě.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->text('value')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
