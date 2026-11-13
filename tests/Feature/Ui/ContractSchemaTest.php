<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * Kopie zmrazených schémat vedle testů.
 *
 * Zdroj pravdy jsou zod definice ve frontendu. Pipeline backendu ale
 * frontendový repozitář nevidí, takže kopie je commitnutá — a aby z ní
 * nevznikla druhá pravda, tenhle test porovná obojí všude, kde je
 * předloha po ruce.
 */
class ContractSchemaTest extends TestCase
{
    public function test_the_committed_copy_says_the_same_as_the_frozen_source(): void
    {
        if (! is_dir(ContractSchema::source())) {
            $this->markTestSkipped('Repozitář staré verze není vedle, předloha schémat chybí.');
        }

        $source = ContractSchema::versionOf(ContractSchema::source());
        $copy = ContractSchema::versionOf(ContractSchema::DIRECTORY);

        if ($source !== $copy) {
            $this->markTestSkipped(sprintf(
                'Předloha nese kontrakt %s, kopie %s — porovnat jde jen tentýž kontrakt. Přepis je na větvi `develop-laravel`; jinde než v hlavním checkoutu ji najde `FREENETIS_FRONTEND`.',
                $source ?? 'neznámý',
                $copy ?? 'neznámý',
            ));
        }

        $differences = [];

        foreach (glob(ContractSchema::source().'/*.json') ?: [] as $source) {
            $copy = ContractSchema::DIRECTORY.'/'.basename($source);

            if (! is_file($copy) || file_get_contents($copy) !== file_get_contents($source)) {
                $differences[] = basename($source);
            }
        }

        $this->assertSame([], $differences, 'Spusť `python3 docs/contract/build.py`.');
    }

    /**
     * Měřidlo se ověřuje na odpovědi staré verze.
     *
     * Kdyby schéma odmítalo i to, co dnes chodí z produkce a frontend to
     * vykresluje, neměřilo by odchylku nové verze, ale samo sebe. Právě
     * takový případ tu byl: `propertyNames: {type: "string"}` v PHP
     * neprojde u mapy s číselnými klíči, protože z `"1"` se cestou stane
     * číslo. Zachycené volby `dropdownu` to odhalily.
     */
    public function test_the_measure_accepts_what_the_old_version_really_answers(): void
    {
        if (! is_dir(ContractSchema::source())) {
            $this->markTestSkipped('Repozitář staré verze není vedle, zachycené odpovědi chybí.');
        }

        $captured = (string) file_get_contents(
            ContractSchema::source().'/../../tests/fixtures/forge.members-add.json'
        );
        $payload = json_decode($captured, true);

        $this->assertIsArray($payload);
        ContractSchema::assertMatches('envelope', $captured);
        ContractSchema::assertMatches('forge', json_encode(data_get($payload, 'data.form.data')));
    }

    public function test_every_shape_the_contract_knows_has_a_schema_to_measure_against(): void
    {
        $copies = array_map(basename(...), glob(ContractSchema::DIRECTORY.'/*.json') ?: []);

        $this->assertContains('envelope.json', $copies);
        $this->assertContains('grid.json', $copies);
        $this->assertContains('forge.json', $copies);
        $this->assertContains('redirectOnly.json', $copies);
    }
}
