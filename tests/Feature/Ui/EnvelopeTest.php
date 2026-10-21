<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Ui\Envelope\StatusMessage;
use App\Ui\Envelope\StatusMessages;
use App\Ui\Envelope\UiPayload;
use App\Ui\Envelope\UiView;
use Illuminate\Support\Facades\Route;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/**
 * Obálka odpovědi (5.2).
 *
 * Frontend nečte endpoint po endpointu — spoléhá na to, že každá odpověď
 * vypadá stejně. Testy proto měří tvar proti zmrazenému schématu, ne proti
 * tomu, co se zrovna napsalo.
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

            Route::get('ui-test/says', function (): UiView {
                app(StatusMessages::class)->success('Člen byl přidán.');

                return UiView::make('members/show');
            })->withoutAuthorization('testovací routa');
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
     * Stará verze posílala do `_global.uri` tři různé věci — absolutní URL
     * s hostitelem i jazykem, cestu s jazykem a holou cestu —, takže si je
     * frontend přepisoval. Nově je to vždy cesta, kam umí navigovat.
     */
    public function test_the_uri_is_relative_and_carries_neither_language_nor_the_api_prefix(): void
    {
        $this->get('/app/v1/ui-test/page')
            ->assertJsonPath('_global.uri', 'ui-test/page');
    }

    /** PHP mezi prázdným polem a prázdnou mapou nerozlišuje, kontrakt ano. */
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

    public function test_a_message_the_action_left_behind_travels_with_the_answer(): void
    {
        $response = $this->get('/app/v1/ui-test/says');

        $response->assertJsonPath('_global.status_messages', [
            ['message' => 'Člen byl přidán.', 'type' => 0],
        ]);
        ContractSchema::assertMatches('statusMessage', $response->json('_global.status_messages.0'));
    }

    /**
     * Hláška z akce, která skončila přesměrováním, čeká v relaci. Vybrat
     * se smí jednou — jinak by ji viděl i další požadavek.
     */
    public function test_a_message_that_survived_a_redirect_is_delivered_once(): void
    {
        $this->session([StatusMessages::SESSION_KEY => [
            StatusMessage::success('Člen byl přidán.')->toArray(),
        ]]);

        $this->get('/app/v1/ui-test/page')
            ->assertJsonCount(1, '_global.status_messages');

        $this->get('/app/v1/ui-test/page')
            ->assertJsonPath('_global.status_messages', []);
    }

    public function test_a_grid_or_a_form_inside_the_page_unrolls_itself(): void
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
