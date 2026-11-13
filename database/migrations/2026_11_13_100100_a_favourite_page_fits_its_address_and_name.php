<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oblíbená stránka se vejde i s filtry a se jménem v češtině (5.17).
 *
 * `page` nese celou adresu včetně query: grid s jedním filtrem se přes 255
 * znaků dostane běžně — výpis DHCP výpůjček s jedním má 311 — a MySQL ji
 * s prázdným `sql_mode` uložila useknutou uprostřed query. Postgres nemá
 * důvod ji omezovat vůbec.
 *
 * `title` krátí stará verze `substr()` na 50 **bajtů**, takže řez uprostřed
 * české litery udělá neplatné UTF-8 a odpověď nejde zakódovat. Nová verze
 * krátí po znacích a na 255, takže k řezu většinou vůbec nedojde.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_favourite_pages', function (Blueprint $table): void {
            $table->text('page')->nullable(false)->change();
            $table->string('title', 255)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('user_favourite_pages', function (Blueprint $table): void {
            $table->string('page', 255)->nullable(false)->change();
            $table->string('title', 50)->nullable(false)->change();
        });
    }
};
