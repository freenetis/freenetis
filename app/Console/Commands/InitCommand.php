<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\DevelopmentSeeder;
use Database\Seeders\TestDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * `php artisan freenetis:init`
 *
 * Prázdná databáze, do které se dá přihlásit a proklikat se jí — jedním
 * příkazem. Dokud se portují stránky, je to jediný způsob, jak mít nad
 * každou z nich data: produkční dump sem nepatří a ručně skládaný graf
 * členů, zařízení a adres nikdo nenapíše dvakrát.
 *
 * Databázi to **zahodí a postaví znovu**, takže se ptá, pokud ji o to
 * nikdo nepožádal předem.
 */
final class InitCommand extends Command
{
    protected $signature = 'freenetis:init
        {--force : nezeptá se, i když databáze není prázdná}
        {--keep : nechá schéma i data stát a jen doplní, co chybí}';

    protected $description = 'Postaví databázi a naplní ji daty, se kterými se dá pracovat.';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('V produkci ne: tenhle příkaz databázi zahazuje.');

            return self::FAILURE;
        }

        if (! $this->option('keep') && ! $this->confirmed()) {
            return self::FAILURE;
        }

        if (! $this->option('keep')) {
            $this->call('migrate:fresh', ['--force' => true]);
        }

        $this->call('db:seed', ['--class' => TestDataSeeder::class, '--force' => true]);

        $this->report();

        return self::SUCCESS;
    }

    private function confirmed(): bool
    {
        if ($this->option('force') || ! $this->option('no-interaction')) {
            return $this->option('force') || $this->confirm(
                'Databáze '.DB::connection()->getDatabaseName().' se zahodí a postaví znovu. Pokračovat?',
                false,
            );
        }

        $this->error('Bez --force se databáze nezahazuje.');

        return false;
    }

    private function report(): void
    {
        $this->newLine();
        $this->info('Databáze je naplněná.');
        $this->table(
            ['tabulka', 'řádků'],
            [
                ['members', DB::table('members')->count()],
                ['users', DB::table('users')->count()],
                ['devices', DB::table('devices')->count()],
                ['ip_addresses', DB::table('ip_addresses')->count()],
                ['tickets', DB::table('tickets')->count()],
                ['transfers', DB::table('transfers')->count()],
            ],
        );
        $this->info(sprintf(
            'Přihlášení: %s / %s',
            DevelopmentSeeder::LOGIN,
            DevelopmentSeeder::PASSWORD,
        ));
    }
}
