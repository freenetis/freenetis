<?php

declare(strict_types=1);

namespace Tests\Feature\Backup;

use App\Domain\Backup\BackupConfiguration;
use App\Domain\Backup\BackupOptions;
use App\Domain\Backup\Retention;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Zádrž archivů a nastavení zálohy (5.15).
 *
 * Nic z toho nesahá na databázi přes `pg_dump`, takže to smí běžet
 * v transakci jako ostatní testy.
 */
class RetentionTest extends TestCase
{
    use RefreshDatabase;

    private function archive(string $name, int $daysAgo = 0): void
    {
        $disk = Storage::disk('backups');
        $disk->put('freenetis-backup/'.$name, 'archiv');
        touch($disk->path('freenetis-backup/'.$name), Carbon::now()->subDays($daysAgo)->getTimestamp());
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('backups');
    }

    public function test_only_as_many_archives_as_the_setting_allows_stay(): void
    {
        foreach (range(1, 5) as $day) {
            $this->archive('freenetis-'.$day.'.zip', $day);
        }

        (new Retention)->prune(Storage::disk('backups'), new BackupOptions(
            disks: ['backups'], keepArchives: 2, keepDays: 0,
        ));

        $this->assertSame(
            ['freenetis-backup/freenetis-1.zip', 'freenetis-backup/freenetis-2.zip'],
            Storage::disk('backups')->files('freenetis-backup'),
        );
    }

    public function test_an_archive_older_than_the_setting_goes_even_if_it_fits_the_count(): void
    {
        $this->archive('freenetis-new.zip', 1);
        $this->archive('freenetis-old.zip', 90);

        (new Retention)->prune(Storage::disk('backups'), new BackupOptions(
            disks: ['backups'], keepArchives: 10, keepDays: 30,
        ));

        $this->assertSame(
            ['freenetis-backup/freenetis-new.zip'],
            Storage::disk('backups')->files('freenetis-backup'),
        );
    }

    /** Cíl bez jediné zálohy je horší než cíl, který přetekl. */
    public function test_the_newest_archive_is_never_deleted(): void
    {
        $this->archive('freenetis-ancient.zip', 3650);

        (new Retention)->prune(Storage::disk('backups'), new BackupOptions(
            disks: ['backups'], keepArchives: 1, keepDays: 1,
        ));

        $this->assertCount(1, Storage::disk('backups')->files('freenetis-backup'));
    }

    public function test_what_the_backup_does_comes_from_settings_the_administrator_changes(): void
    {
        $settings = app(Settings::class);
        $settings->set('backup_disks', 'local, s3');
        $settings->set('backup_include_files', true);
        $settings->set('backup_keep_archives', 3);

        $options = app(BackupConfiguration::class)->options();

        $this->assertSame(['local', 's3'], $options->disks);
        $this->assertTrue($options->includeFiles);
        $this->assertSame(3, $options->keepArchives);
    }

    /** Heslo k archivu je tajemství — v databázi leží zašifrované. */
    public function test_the_archive_password_is_stored_encrypted(): void
    {
        app(Settings::class)->set('backup_password', 'tajné heslo');

        $stored = DB::table('settings')->where('name', 'backup_password')->value('value');

        $this->assertIsString($stored);
        $this->assertNotSame('tajné heslo', $stored);
        $this->assertStringNotContainsString('tajné', $stored);
    }

    public function test_encryption_stays_off_until_both_the_switch_and_a_password_are_set(): void
    {
        $settings = app(Settings::class);
        $settings->set('backup_encrypt', true);

        $this->assertNull(app(BackupConfiguration::class)->options()->password);

        $settings->set('backup_password', 'tajné heslo');

        $this->assertSame('tajné heslo', app(BackupConfiguration::class)->options()->password);
    }
}
