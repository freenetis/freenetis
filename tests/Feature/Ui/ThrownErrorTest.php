<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * What the frontend gets when something under `/app/v1` throws.
 *
 * Laravel renders an uncaught exception flat: the class name under
 * `exception`, then message, file and line. The frontend tells a backend
 * error from a page answer by the pair `exception` + `message`, so that
 * shape is relied on.
 *
 * With debugging off nothing more may leave: file system paths and stack
 * traces do not belong in a browser.
 */
class ThrownErrorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->prefix('app/v1')->group(function (): void {
            Route::get('ui-test/throws', function (): never {
                throw new RuntimeException('Nikdo to nechytil');
            })->withoutAuthorization('testovací routa');
        });
    }

    public function test_an_uncaught_exception_answers_json_the_frontend_reads(): void
    {
        config(['app.debug' => true]);

        $answer = $this->get('app/v1/ui-test/throws');

        $answer->assertStatus(500);
        $answer->assertHeader('content-type', 'application/json');
        $answer->assertJsonPath('message', 'Nikdo to nechytil');
        $answer->assertJsonPath('exception', RuntimeException::class);

        $this->assertIsString($answer->json('file'));
        $this->assertIsInt($answer->json('line'));
        $this->assertIsArray($answer->json('trace'));
    }

    /**
     * A stack frame carries no call arguments; Laravel strips them. The
     * frontend draws the trace, so a frame without them is the normal state.
     */
    public function test_no_frame_of_the_trace_carries_what_it_was_called_with(): void
    {
        config(['app.debug' => true]);

        $frames = $this->get('app/v1/ui-test/throws')->json('trace');

        $this->assertIsArray($frames);
        $this->assertNotEmpty($frames);

        foreach ($frames as $frame) {
            $this->assertIsArray($frame);
            $this->assertArrayNotHasKey('args', $frame);
        }
    }

    public function test_a_backend_without_debug_says_no_more_than_that_it_failed(): void
    {
        config(['app.debug' => false]);

        $answer = $this->get('app/v1/ui-test/throws');

        $answer->assertStatus(500);
        $answer->assertHeader('content-type', 'application/json');
        $answer->assertExactJson(['message' => 'Server Error']);
    }

    /** The answer is JSON even without a header asking for it; the frontend does not always send one. */
    public function test_the_answer_is_json_even_when_nobody_asked_for_it(): void
    {
        config(['app.debug' => false]);

        $answer = $this->call('GET', 'app/v1/ui-test/throws', server: ['HTTP_ACCEPT' => 'text/html']);

        $answer->assertStatus(500);
        $answer->assertHeader('content-type', 'application/json');
    }
}
