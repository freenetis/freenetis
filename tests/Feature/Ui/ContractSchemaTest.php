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
        if (! is_dir(ContractSchema::SOURCE)) {
            $this->markTestSkipped('Repozitář staré verze není vedle, předloha schémat chybí.');
        }

        $differences = [];

        foreach (glob(ContractSchema::SOURCE.'/*.json') ?: [] as $source) {
            $copy = ContractSchema::DIRECTORY.'/'.basename($source);

            if (! is_file($copy) || file_get_contents($copy) !== file_get_contents($source)) {
                $differences[] = basename($source);
            }
        }

        $this->assertSame([], $differences, 'Spusť `python3 docs/contract/build.py`.');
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
