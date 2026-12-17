<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Ui\ContractVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * The frontend tells from the contract version that the pair works
 * together; a number that lies about the schemas would let through what
 * does not work.
 */
class ContractVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_backend_reports_the_version_its_schemas_carry(): void
    {
        $stale = [];

        foreach (glob(ContractSchema::DIRECTORY.'/*.json') ?: [] as $path) {
            $schema = json_decode((string) file_get_contents($path), true);
            $id = is_array($schema) && is_string($schema['$id'] ?? null) ? $schema['$id'] : '';

            if (! str_contains($id, '/contract/'.ContractVersion::VERSION.'/')) {
                $stale[] = basename($path).' ('.$id.')';
            }
        }

        $this->assertSame([], $stale, 'Verze kontraktu v `App\Ui\ContractVersion` neodpovídá schématům.');
    }

    public function test_the_version_answer_has_the_shape_the_frontend_expects(): void
    {
        $answer = (string) $this->getJson('/version')->assertOk()->getContent();

        ContractSchema::assertMatches('version', $answer);
    }
}
