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
use Tests\Support\SchemaFingerprint;
use Tests\TestCase;

/**
 * Shoda schématu (F2b.6, 5.8): převedená instalace a čerstvá instalace
 * nesmí skončit v jiném schématu.
 *
 * Drží to pravidlo, že **cílové schéma vzniká jen z migrací** a převod do
 * něj data jen nahrává. Měří se to na jedné databázi před a po: co po
 * `migrate` stálo, musí po převodu stát stejně — tím je to zároveň
 * srovnání s čerstvou instalací, protože ta nemá jinou historii než ty
 * samé migrace.
 *
 * Stará databáze nese jen tolik, aby proběhly kroky, které do schématu
 * sahají: nahrání tabulky, doplnění odloženého sloupce (`files.file_id`
 * ukazuje do vlastní tabulky), otočení náhledů a převod oprávnění.
 * Objem dat na tom nic nemění — DDL je v nich stejné pro dva řádky jako
 * pro čtyřicet tisíc.
 */
class SchemaEqualityTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase;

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
     * Záznam o krocích po přerušeném běhu zmizí taky.
     *
     * `legacy_import_steps` do schématu nepatří a vzniká se začátkem
     * importu. Po přerušení tam zůstane a běh, který na něj naváže, ho
     * zahodit musí stejně — tady po přerušení, než první krok dojel.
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
     * Bez tohohle by shodu schématu dokázal i import, který neudělal nic.
     *
     * Náhled se ptá na směr, ne na počet: před otočením ukazuje original
     * (1) na náhled (2), po něm náhled na original — počet vyplněných
     * odkazů je v obou případech jeden.
     */
    private function assertConverted(): void
    {
        $this->assertSame(2, DB::table('files')->count());
        $this->assertEquals(1, DB::table('files')->where('id', 2)->value('file_id'));
        $this->assertNull(DB::table('files')->where('id', 1)->value('file_id'));
        $this->assertSame(['all', 'engineers'], DB::table('roles')->orderBy('id')->pluck('name')->all());
    }

    /** Soubor s náhledem a strom skupin s jedním pravidlem v každé. */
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

    /** Náhled se zakládá první: `files.file_id` ukazuje do vlastní tabulky. */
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

    /** Bez přenosu souborů import `files` odmítne: neví, kde jejich obsah leží. */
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
