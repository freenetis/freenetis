<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Ui\Envelope\UiPayload;
use App\Ui\Envelope\UiView;
use Illuminate\Support\Facades\Route;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * The answer envelope.
 *
 * The frontend relies on every answer looking the same, so the shape is
 * measured against the frozen schema, not against what was just written.
 */
class EnvelopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->prefix('app/v1')->group(function (): void {
            Route::get('ui-test/page', fn (): UiView => UiView::make('members/show', [
                'title' => 'Člen',
            ]))->withoutAuthorization('testovací routa');

            Route::get('ui-test/empty', fn (): UiView => UiView::make('members/show'))
                ->withoutAuthorization('testovací routa');

            Route::get('ui-test/refused', fn (): UiView => UiView::refused('Záznam neexistuje.', 404))
                ->withoutAuthorization('testovací routa');

        });
    }

    public function test_a_page_arrives_in_the_shape_the_frontend_has_frozen(): void
    {
        $response = $this->get('/app/v1/ui-test/page');

        $response->assertOk();
        ContractSchema::assertMatches('envelope', $response->getContent());

        $response->assertExactJson([
            'data' => ['title' => 'Člen'],
            '_global' => ['uri' => 'ui-test/page', 'status_messages' => []],
            '_view' => ['name' => 'members/show'],
        ]);
    }

    /**
     * The legacy app sent three things in `_global.uri` (an absolute URL with
     * host and language, a path with language, a bare path), which the
     * frontend rewrote. Now it is always a path it can navigate to.
     */
    public function test_the_uri_is_relative_and_carries_neither_language_nor_the_api_prefix(): void
    {
        $this->get('/app/v1/ui-test/page')
            ->assertJsonPath('_global.uri', 'ui-test/page');
    }

    /** PHP does not tell an empty list from an empty map; the contract does. */
    public function test_a_page_without_data_sends_an_object_not_an_empty_list(): void
    {
        $response = $this->get('/app/v1/ui-test/empty');

        ContractSchema::assertMatches('envelope', $response->getContent());
        $this->assertStringContainsString('"data":{}', (string) $response->getContent());
    }

    public function test_a_refused_request_carries_its_sentence_and_its_status(): void
    {
        $response = $this->get('/app/v1/ui-test/refused');

        $response->assertNotFound();
        $response->assertJsonPath('_view.name', 'statesbox');
        $response->assertJsonPath('data.message', 'Záznam neexistuje.');
        ContractSchema::assertMatches('envelope', $response->getContent());
    }

    public function test_a_payload_inside_the_page_unrolls_itself(): void
    {
        $payload = new class implements UiPayload
        {
            /** @return array<string, mixed> */
            public function toUiArray(): array
            {
                return ['id' => 'members-show-all-grid'];
            }
        };

        $this->assertSame(
            ['table' => ['id' => 'members-show-all-grid']],
            UiView::make('members/show_all', ['table' => $payload])->toUiArray(),
        );
    }
}
