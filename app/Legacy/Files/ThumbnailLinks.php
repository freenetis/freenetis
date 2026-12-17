<?php

declare(strict_types=1);

namespace App\Legacy\Files;

use App\Legacy\Import\StepResult;
use Illuminate\Support\Facades\DB;

/**
 * Reverses the thumbnail link.
 *
 * In legacy `files.file_id` leads from the original to its thumbnail
 * (`controllers/address_points.php`): an address point's photo holds the
 * id of its downscaled image. A thumbnail thus cannot tell whom it
 * belongs to, and since access to a file derives from the record owning
 * it, its parent would have to be found by a reverse lookup.
 *
 * After the conversion the thumbnail points at the original.
 */
final class ThumbnailLinks
{
    public const string STEP = '@thumbnails';

    private const string PAIRS = 'legacy_thumbnail_pairs';

    public static function run(): StepResult
    {
        $started = microtime(true);

        DB::statement('DROP TABLE IF EXISTS '.self::PAIRS);

        // Several originals may point at one thumbnail: the legacy schema does
        // not forbid it (`files.file_id` has only a `KEY`). The reversed link
        // holds one, so the oldest is picked and the rest counted; otherwise
        // Postgres would pick any and the other links would vanish silently.
        DB::statement('CREATE TEMPORARY TABLE '.self::PAIRS.' AS SELECT file_id AS thumbnail, MIN(id) AS original FROM files WHERE file_id IS NOT NULL GROUP BY file_id');

        $read = DB::table('files')->whereNotNull('file_id')->count();

        // The link is dropped from the original first and written from the
        // thumbnail after: the foreign key `files.file_id` is checked after each
        // statement, so a pair must never point at each other.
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
