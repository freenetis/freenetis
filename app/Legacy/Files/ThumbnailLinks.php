<?php

declare(strict_types=1);

namespace App\Legacy\Files;

use App\Legacy\Import\StepResult;
use Illuminate\Support\Facades\DB;

/**
 * Otočení vazby náhledů (F2b.4, N5).
 *
 * Ve staré verzi vede `files.file_id` **od originálu k náhledu**
 * (`controllers/address_points.php:1199`): fotka adresního bodu si drží id
 * svého zmenšeného obrázku. Náhled tím nemá jak zjistit, komu patří —
 * a protože se přístup k souboru v nové verzi odvozuje od záznamu, ke
 * kterému soubor patří, musel by se jeho rodič hledat zpětným průchodem.
 *
 * Po převodu ukazuje náhled na originál. Kontrola práva je tím přímý dotaz
 * a zmizí celá třída případů „nedokážu zjistit, čí to je".
 */
final class ThumbnailLinks
{
    public const string STEP = '@thumbnails';

    private const string PAIRS = 'legacy_thumbnail_pairs';

    public static function run(): StepResult
    {
        $started = microtime(true);

        DB::statement('DROP TABLE IF EXISTS '.self::PAIRS);

        // Na jeden náhled může ukazovat víc originálů — staré schéma to
        // nezakazuje (`files.file_id` má jen `KEY`). Otočený odkaz unese
        // jeden, takže se vybere nejstarší z nich a zbytek se spočítá;
        // bez toho by Postgres vybral kterýkoli a zbylé vazby by zmizely
        // potichu.
        DB::statement('CREATE TEMPORARY TABLE '.self::PAIRS.' AS SELECT file_id AS thumbnail, MIN(id) AS original FROM files WHERE file_id IS NOT NULL GROUP BY file_id');

        $read = DB::table('files')->whereNotNull('file_id')->count();

        // Nejdřív se odkaz z originálu zahodí, pak se zapíše z náhledu:
        // cizí klíč `files.file_id` platí po každém příkazu, takže dvojice
        // nesmí ani na chvíli ukazovat na sebe navzájem.
        DB::update('UPDATE files SET file_id = NULL WHERE file_id IS NOT NULL');
        $reversed = DB::update('UPDATE files f SET file_id = p.original FROM '.self::PAIRS.' p WHERE f.id = p.thumbnail');

        DB::statement('DROP TABLE '.self::PAIRS);

        $changes = ['files.thumbnail (reversed)' => $reversed];

        if ($read > $reversed) {
            $changes['files.thumbnail (shared by more files)'] = $read - $reversed;
        }

        return new StepResult(self::STEP, $read, $reversed, $changes, microtime(true) - $started);
    }
}
