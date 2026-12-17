<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * The copy of the frozen schemas beside the tests.
 *
 * The zod definitions of the frontend are the source of truth, but the
 * backend's pipeline does not see that repository, so the copy is
 * committed and compared with the source wherever the source is at hand.
 */
class ContractSchemaTest extends TestCase
{
    public function test_the_committed_copy_says_the_same_as_the_frozen_source(): void
    {
        if (! is_dir(ContractSchema::source())) {
            $this->markTestSkipped('The repository of the old version is not beside this one, so the source of the schemas is missing.');
        }

        $source = ContractSchema::versionOf(ContractSchema::source());
        $copy = ContractSchema::versionOf(ContractSchema::DIRECTORY);

        if ($source !== $copy) {
            $this->markTestSkipped(sprintf(
                'The source carries the contract %s and the copy %s, and only the same contract can be compared. The rewrite is on the branch `develop-laravel`; `FREENETIS_FRONTEND` finds it outside the main checkout.',
                $source ?? 'unknown',
                $copy ?? 'unknown',
            ));
        }

        $differences = [];

        foreach (glob(ContractSchema::source().'/*.json') ?: [] as $source) {
            $copy = ContractSchema::DIRECTORY.'/'.basename($source);

            if (! is_file($copy) || file_get_contents($copy) !== file_get_contents($source)) {
                $differences[] = basename($source);
            }
        }

        $this->assertSame([], $differences, 'Run `python3 docs/contract/build.py`.');
    }

    /** The schemas of `/app/v1` are generated in the frontend, so the copy is compared wherever the frontend is at hand. */
    public function test_the_copy_of_the_app_schemas_says_the_same_as_the_frontend(): void
    {
        if (! is_dir(ContractSchema::appSource())) {
            $this->markTestSkipped('The frontend is not beside this repository; `FREENETIS_FRONTEND` says where it is.');
        }

        $names = static fn (string $directory): array => array_map(basename(...), glob($directory.'/*.json') ?: []);
        $differences = [];

        foreach (array_unique([...$names(ContractSchema::appSource()), ...$names(ContractSchema::APP_DIRECTORY)]) as $name) {
            $source = ContractSchema::appSource().'/'.$name;
            $copy = ContractSchema::APP_DIRECTORY.'/'.$name;

            if (! is_file($source) || ! is_file($copy) || file_get_contents($source) !== file_get_contents($copy)) {
                $differences[] = $name;
            }
        }

        $this->assertSame([], $differences, 'Copy `contract/app/schema/*.json` of the frontend to `tests/Contract/schema/app/`.');
    }

    public function test_every_part_of_the_member_page_has_a_schema(): void
    {
        foreach (['member', 'memberAccount', 'memberUsers', 'memberContacts', 'memberTickets', 'memberInterrupts', 'memberIpAddresses'] as $name) {
            $this->assertFileExists(ContractSchema::APP_DIRECTORY.'/'.$name.'.json');
        }
    }

    /**
     * The measure is checked on an answer of the old version.
     *
     * A schema refusing what production sends today would measure itself
     * and not the new version, which is what `propertyNames: {type: "string"}`
     * did to a map with numeric keys until a captured dropdown showed it.
     */
    public function test_the_measure_accepts_what_the_old_version_really_answers(): void
    {
        if (! is_dir(ContractSchema::source())) {
            $this->markTestSkipped('The repository of the old version is not beside this one, so the captured answers are missing.');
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
