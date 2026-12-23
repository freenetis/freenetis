<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The licence check fails the pipeline, so it must be shown to see: that it
 * stops on `GPL-2.0-only`, that it skips dev dependencies (they are not
 * distributed) and that one usable licence of several is enough.
 */
class LicenceCheckTest extends TestCase
{
    private string $scratch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scratch = sys_get_temp_dir().'/freenetis-licences-'.bin2hex(random_bytes(6)).'.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->scratch)) {
            unlink($this->scratch);
        }

        parent::tearDown();
    }

    public function test_a_licence_that_does_not_fit_gplv3_stops_the_build(): void
    {
        $output = $this->check([
            'packages' => [['name' => 'něco/starého', 'license' => ['GPL-2.0-only']]],
        ], expected: 1);

        $this->assertStringContainsString('něco/starého', $output);
        $this->assertStringContainsString('1 bez licence', $output);
    }

    public function test_a_package_that_does_not_go_out_with_the_application_is_not_checked(): void
    {
        $output = $this->check([
            'packages' => [['name' => 'něco/vývojového', 'license' => ['GPL-2.0-only']]],
            'dev-package-names' => ['něco/vývojového'],
        ], expected: 0);

        $this->assertStringContainsString('0 závislostí', $output);
    }

    public function test_several_licences_are_a_choice_so_one_that_fits_is_enough(): void
    {
        $this->check([
            'packages' => [['name' => 'něco/volitelného', 'license' => ['GPL-2.0-only', 'MIT']]],
        ], expected: 0);
    }

    public function test_the_lgpl_2_1_may_be_taken_as_a_later_gpl(): void
    {
        $this->check(['packages' => [['name' => 'něco/lgpl', 'license' => ['LGPL-2.1']]]], expected: 0);
    }

    public function test_a_package_without_a_licence_is_a_decision_too(): void
    {
        $output = $this->check(['packages' => [['name' => 'něco/bez', 'license' => []]]], expected: 1);

        $this->assertStringContainsString('bez licence', $output);
    }

    public function test_a_missing_list_of_packages_is_an_error_not_a_pass(): void
    {
        $output = [];
        exec(sprintf('php %s %s 2>&1', escapeshellarg(base_path('tools/check-licenses.php')), escapeshellarg($this->scratch)), $output, $status);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('chybí', implode("\n", $output));
    }

    /** @param  array<string, mixed>  $installed */
    private function check(array $installed, int $expected): string
    {
        file_put_contents($this->scratch, (string) json_encode($installed));

        $output = [];
        exec(sprintf('php %s %s 2>&1', escapeshellarg(base_path('tools/check-licenses.php')), escapeshellarg($this->scratch)), $output, $status);

        $this->assertSame($expected, $status, implode("\n", $output));

        return implode("\n", $output);
    }
}
