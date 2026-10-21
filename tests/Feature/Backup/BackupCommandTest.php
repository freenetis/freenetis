<?php

declare(strict_types=1);

namespace Tests\Feature\Backup;

use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

/**
 * Příkazy `freenetis:backup` a `freenetis:restore` (F2.0).
 *
 * Záloha se tu pořizuje doopravdy, takže transakce kolem testu nejdou —
 * viz `BackupTest`.
 */
class BackupCommandTest extends TestCase
{
    use DatabaseMigrations;

    private string $out;

    protected function setUp(): void
    {
        parent::setUp();

        $this->out = storage_path('app/backup-cmd-'.bin2hex(random_bytes(4)));
        Storage::fake('files');
    }

    protected function tearDown(): void
    {
        if (is_dir($this->out)) {
            array_map(unlink(...), glob($this->out.'/*') ?: []);
            rmdir($this->out);
        }

        parent::tearDown();
    }

    /** @return list<string> */
    private function archives(): array
    {
        return glob($this->out.'/*.zip') ?: [];
    }

    /** @param array<string, mixed> $arguments */
    private function command(string $command, array $arguments = []): PendingCommand
    {
        $pending = $this->artisan($command, $arguments);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    public function test_the_command_writes_an_archive_where_it_was_told(): void
    {
        $this->command('freenetis:backup', ['--out' => $this->out, '--no-files' => true])
            ->assertSuccessful();

        $this->assertCount(1, $this->archives());
    }

    /** Záloha, která nikam neodešla, se nesmí tvářit jako hotová. */
    public function test_the_command_says_so_when_the_archive_went_nowhere(): void
    {
        app(Settings::class)->set('backup_disks', '');

        $this->command('freenetis:backup', ['--no-files' => true])
            ->expectsOutputToContain('Archiv nikam neodešel')
            ->assertSuccessful();
    }

    /** `--out` je „ulož to sem", ne „ulož to sem a ještě to rozešli". */
    public function test_writing_to_a_folder_does_not_also_send_the_archive_away(): void
    {
        Storage::fake('local');

        $this->command('freenetis:backup', ['--out' => $this->out, '--no-files' => true])
            ->assertSuccessful();

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertCount(1, $this->archives());
    }

    public function test_restoring_asks_before_it_overwrites_anything(): void
    {
        User::factory()->create(['surname' => 'Zůstává']);

        $this->command('freenetis:backup', ['--out' => $this->out, '--no-files' => true])
            ->assertSuccessful();

        User::query()->forceDelete();

        $this->command('freenetis:restore', ['archive' => $this->archives()[0]])
            ->expectsConfirmation('Pokračovat?', 'no')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_with_force_it_restores_without_asking(): void
    {
        User::factory()->create(['surname' => 'Zůstává']);

        $this->command('freenetis:backup', ['--out' => $this->out, '--no-files' => true])
            ->assertSuccessful();

        User::query()->forceDelete();

        $this->command('freenetis:restore', ['archive' => $this->archives()[0], '--force' => true])
            ->assertSuccessful();

        $this->assertSame(1, User::query()->where('surname', 'Zůstává')->count());
    }

    public function test_a_missing_archive_is_refused_before_anything_happens(): void
    {
        $this->command('freenetis:restore', ['archive' => $this->out.'/není.zip', '--force' => true])
            ->assertFailed();
    }
}
