<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AnswerShape;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * The live answer against the one the frontend captured.
 *
 * Objects in the contract schema are open, so a renamed or vanished key
 * passes it; the captured answer says what really appeared. Key names and
 * types are compared, not values, which differ between data sets.
 *
 * The captures live in the frontend (`tests/fixtures/*.laravel.json`), so
 * the test is skipped without it; `FREENETIS_FRONTEND` says where it is.
 */
class CapturedAnswerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! is_dir($this->fixtures())) {
            $this->markTestSkipped('Zachycené odpovědi jsou ve frontendu, ten tu není.');
        }
    }

    public function test_the_version_answers_the_shape_that_was_captured(): void
    {
        $this->assertShape('version.laravel.json', $this->get('/version')->json());
    }

    private function assertShape(string $fixture, mixed $live): void
    {
        $path = $this->fixtures().'/'.$fixture;

        if (! is_file($path)) {
            $this->markTestSkipped("Zachycená odpověď {$fixture} tu není — přepis je na větvi `develop-laravel`.");
        }

        $captured = json_decode((string) file_get_contents($path), true);
        $differences = AnswerShape::differences($captured, $live);

        $this->assertSame([], $differences, sprintf(
            "Živá odpověď má jiný tvar než %s:\n%s",
            $fixture,
            implode(PHP_EOL, $differences),
        ));
    }

    private function fixtures(): string
    {
        return ContractSchema::source().'/../../tests/fixtures';
    }
}
