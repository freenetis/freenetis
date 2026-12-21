<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\ImportLog;
use App\Legacy\Resolutions;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\Support\SchemaFingerprint;
use Tests\TestCase;

/**
 * A converted installation and a fresh one must end in the same schema.
 *
 * The target schema comes from migrations only and the conversion merely
 * loads data into it. One database is measured before and after: what
 * stood after `migrate` must stand the same after the conversion, which
 * also compares it with a fresh installation.
 *
 * The legacy database holds just enough to run the steps that touch the
 * schema: loading a table, filling a deferred column (`files.file_id`
 * points into its own table), turning thumbnails and converting
 * permissions. Data volume changes nothing about their DDL.
 */
class SchemaEqualityTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    private string $resolutions;

    private string $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->resolutions = $this->scratchResolutions();
        $this->source = sys_get_temp_dir().'/freenetis-upload-'.bin2hex(random_bytes(6));
        $this->write($this->resolutions, (string) json_encode(['resolutions' => []]));
        Storage::fake('files');
        $this->seed(PermissionSeeder::class);
    }

    public function test_the_conversion_leaves_the_schema_the_migrations_built(): void
    {
        $migrated = SchemaFingerprint::take();
        $this->legacyInstallation();
        $this->files()->assertSuccessful();

        $this->import()->assertSuccessful();

        $this->assertConverted();
        $this->assertSame([], SchemaFingerprint::difference($migrated, SchemaFingerprint::take()));
    }

    /**
     * The step log of an interrupted run disappears too.
     *
     * `legacy_import_steps` is not part of the schema and is created when the
     * import starts; a run that resumes must drop it just the same, here
     * after an interruption before the first step finished.
     */
    public function test_an_interrupted_run_does_not_leave_its_log_in_the_schema(): void
    {
        $migrated = SchemaFingerprint::take();
        $this->legacyInstallation();
        $this->files()->assertSuccessful();
        app(ImportLog::class)->start(Resolutions::load($this->resolutions)->fingerprint());

        $this->import()->assertSuccessful();

        $this->assertConverted();
        $this->assertSame([], SchemaFingerprint::difference($migrated, SchemaFingerprint::take()));
    }

    /**
     * Without this an import that did nothing would prove schema equality too.
     *
     * The thumbnail is asked for direction, not count: the original (1)
     * points at the thumbnail (2) before the turn and the reverse after it,
     * with one filled reference either way.
     */
    private function assertConverted(): void
    {
        $this->assertSame(2, DB::table('files')->count());
        $this->assertEquals(1, DB::table('files')->where('id', 2)->value('file_id'));
        $this->assertNull(DB::table('files')->where('id', 1)->value('file_id'));
        $this->assertSame(['all', 'engineers'], DB::table('roles')->orderBy('id')->pluck('name')->all());
    }

    /** A file with a thumbnail and a tree of groups with one rule each. */
    private function legacyInstallation(): void
    {
        $this->legacyTable(<<<'SQL'
            CREATE TABLE files (
                id int NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name varchar(255) NOT NULL,
                comment varchar(255) NULL,
                file_id int NULL,
                mime varchar(50) NOT NULL,
                size bigint NOT NULL,
                hash binary(20) NOT NULL,
                path varchar(255) NOT NULL,
                created datetime NOT NULL,
                creator_id int NULL,
                edited datetime NULL,
                file_category_id int NULL,
                email_queue_id int NULL,
                CONSTRAINT files_file_id FOREIGN KEY (file_id) REFERENCES files (id)
            )
            SQL);
        $this->onDisk('address_points_photos/9/nahled.jpg', 'náhled');
        $this->onDisk('address_points_photos/9/soubor.jpg', 'soubor');
        $this->legacyFile(2, 'address_points_photos/9/nahled.jpg', 'náhled');
        $this->legacyFile(1, 'address_points_photos/9/soubor.jpg', 'soubor', thumbnail: 2);

        $this->legacyTable('CREATE TABLE aro_groups (id int NOT NULL PRIMARY KEY, parent_id int NOT NULL DEFAULT 0, lft int NOT NULL DEFAULT 0, rgt int NOT NULL DEFAULT 0, name varchar(255) NOT NULL, value varchar(255) NOT NULL)');
        $this->legacyTable('CREATE TABLE acl (id int NOT NULL PRIMARY KEY, note text)');
        $this->legacyTable('CREATE TABLE aro_groups_map (acl_id int NOT NULL, group_id int NOT NULL)');
        $this->legacyTable('CREATE TABLE axo_map (acl_id int NOT NULL, section_value varchar(230) NOT NULL, value varchar(230) NOT NULL)');
        $this->legacyTable('CREATE TABLE aco (id int NOT NULL PRIMARY KEY, value varchar(240) NOT NULL, name varchar(255) NOT NULL)');
        $this->legacyTable('CREATE TABLE aco_map (acl_id int NOT NULL, value varchar(230) NOT NULL)');
        $this->legacyTable('CREATE TABLE groups_aro_map (group_id int NOT NULL, aro_id int NOT NULL)');

        $this->legacyRows('aro_groups', [
            ['id' => 1, 'parent_id' => 0, 'name' => 'Všichni', 'value' => 'all'],
            ['id' => 2, 'parent_id' => 1, 'name' => 'Technici', 'value' => 'engineers'],
        ]);
        $this->legacyRows('acl', [['id' => 10, 'note' => null], ['id' => 11, 'note' => null]]);
        $this->legacyRows('aro_groups_map', [['acl_id' => 10, 'group_id' => 1], ['acl_id' => 11, 'group_id' => 2]]);
        $this->legacyRows('axo_map', [
            ['acl_id' => 10, 'section_value' => 'Members_Controller', 'value' => 'members'],
            ['acl_id' => 11, 'section_value' => 'Devices_Controller', 'value' => 'devices'],
        ]);
        $this->legacyRows('aco', [['id' => 1, 'value' => 'view_all', 'name' => 'Zobrazit vše']]);
        $this->legacyRows('aco_map', [['acl_id' => 10, 'value' => 'view_all'], ['acl_id' => 11, 'value' => 'view_all']]);
    }

    /** The thumbnail is created first: `files.file_id` points into its own table. */
    private function legacyFile(int $id, string $path, string $content, ?int $thumbnail = null): void
    {
        $this->legacyRows('files', [[
            'id' => $id,
            'name' => basename($path),
            'file_id' => $thumbnail,
            'mime' => 'image/jpeg',
            'size' => strlen($content),
            'hash' => sha1($content, true),
            'path' => $path,
            'created' => '2026-01-01 10:00:00',
        ]]);
    }

    private function onDisk(string $path, string $content): void
    {
        $this->write($this->source.'/'.$path, $content);
    }

    private function write(string $path, string $content): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0o777, true);
        }

        file_put_contents($path, $content);
    }

    /** Without the file transfer the import refuses `files`: it does not know where their content lies. */
    private function files(): PendingCommand
    {
        $pending = $this->artisan('freenetis:legacy:files', ['source' => $this->source]);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    private function import(): PendingCommand
    {
        $pending = $this->artisan('freenetis:legacy:import', ['--resolutions' => $this->resolutions]);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }
}
