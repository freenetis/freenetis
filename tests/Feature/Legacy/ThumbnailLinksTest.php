<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Files\ThumbnailLinks;
use App\Legacy\Import\Importer;
use App\Legacy\Import\Step;
use App\Legacy\Preflight\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Turning the thumbnail reference around.
 *
 * In the legacy app the original holds the reference, so a thumbnail does
 * not know whose it is. File access now derives from the record a file
 * belongs to, so the conversion turns the reference around.
 */
class ThumbnailLinksTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    public function test_the_thumbnail_points_at_the_original_afterwards(): void
    {
        $this->file(2);
        $this->file(1, thumbnail: 2);

        $result = ThumbnailLinks::run();

        $this->assertNull(DB::table('files')->where('id', 1)->value('file_id'));
        $this->assertEquals(1, DB::table('files')->where('id', 2)->value('file_id'));
        $this->assertSame(1, $result->changes['files.thumbnail (reversed)'] ?? null);
    }

    /** A file without a thumbnail has nothing to turn and stays as it was. */
    public function test_a_file_without_a_thumbnail_is_left_alone(): void
    {
        $this->file(2);
        $this->file(1, thumbnail: 2);
        $this->file(3);

        ThumbnailLinks::run();

        $this->assertNull(DB::table('files')->where('id', 3)->value('file_id'));
    }

    /**
     * Two originals over one thumbnail: the turned reference holds one. The
     * oldest is picked and the rest counted; none may vanish silently.
     */
    public function test_a_thumbnail_shared_by_two_files_points_at_the_older_one(): void
    {
        $this->file(3);
        $this->file(1, thumbnail: 3);
        $this->file(2, thumbnail: 3);

        $result = ThumbnailLinks::run();

        $this->assertEquals(1, DB::table('files')->where('id', 3)->value('file_id'));
        $this->assertSame(1, $result->changes['files.thumbnail (reversed)'] ?? null);
        $this->assertSame(1, $result->changes['files.thumbnail (shared by more files)'] ?? null);
    }

    /** A chain of thumbnails is turned whole. */
    public function test_a_chain_is_turned_all_the_way(): void
    {
        $this->file(3);
        $this->file(2, thumbnail: 3);
        $this->file(1, thumbnail: 2);

        ThumbnailLinks::run();

        $this->assertEquals([1 => null, 2 => 1, 3 => 2], DB::table('files')->orderBy('id')->pluck('file_id', 'id')->all());
    }

    /** A pair is not swapped back: the turn is one-way. */
    public function test_two_pairs_keep_to_themselves(): void
    {
        $this->file(2);
        $this->file(4);
        $this->file(1, thumbnail: 2);
        $this->file(3, thumbnail: 4);

        ThumbnailLinks::run();

        $this->assertEquals(
            [1 => null, 2 => 1, 3 => null, 4 => 3],
            DB::table('files')->orderBy('id')->pluck('file_id', 'id')->all(),
        );
    }

    /** The turn comes after `files.file_id` is filled in, which the import defers. */
    public function test_the_import_turns_the_links_after_the_files_are_in(): void
    {
        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->legacyTable('CREATE TABLE files (id int NOT NULL PRIMARY KEY, name varchar(255) NOT NULL, file_id int NULL, mime varchar(50) NOT NULL, size bigint NOT NULL, hash binary(20) NOT NULL, path varchar(255) NOT NULL)');

        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->steps(new Report([])));

        $this->assertContains(ThumbnailLinks::STEP, $steps);
        $this->assertGreaterThan(
            array_search('files.file_id', $steps, true),
            array_search(ThumbnailLinks::STEP, $steps, true),
        );
    }

    /**
     * The step creates a table for the pairs and drops it afterwards.
     *
     * It lives in `pg_temp`, outside the converted schema and unseen by
     * `SchemaEqualityTest`, yet must not stay: the rest of the import shares
     * the connection and a second run of the step would hit it.
     */
    public function test_the_step_leaves_no_table_of_its_own_behind(): void
    {
        $this->file(2);
        $this->file(1, thumbnail: 2);

        ThumbnailLinks::run();

        $this->assertNull(DB::scalar("SELECT to_regclass('legacy_thumbnail_pairs')::text"));
    }

    private function file(int $id, ?int $thumbnail = null): void
    {
        DB::table('files')->insert([
            'id' => $id,
            'name' => "soubor-{$id}.jpg",
            'file_id' => $thumbnail,
            'mime' => 'image/jpeg',
            'size' => 1024,
            'hash' => DB::raw("decode('".str_repeat('ab', 20)."', 'hex')"),
            'path' => "aa/bb/soubor-{$id}",
        ]);
    }
}
