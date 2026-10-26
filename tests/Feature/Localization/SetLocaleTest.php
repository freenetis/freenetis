<?php

declare(strict_types=1);

namespace Tests\Feature\Localization;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Jazyk přišel z URL do hlavičky (4.2): frontend si `/{lang}/` ve svých
 * adresách nechává, backendu ho posílá v `Accept-Language`.
 */
class SetLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'cs']);
        Route::get('test-locale', fn (): string => App::getLocale());
    }

    public function test_the_request_speaks_the_language_the_header_asks_for(): void
    {
        $this->get('test-locale', ['Accept-Language' => 'en-US,en;q=0.9,cs;q=0.5'])
            ->assertSeeText('en')
            ->assertHeader('Content-Language', 'en');
    }

    public function test_without_a_header_it_speaks_czech(): void
    {
        // Prázdná, ne vynechaná: testovací požadavek Symfony jinak sám
        // doplní `en-us`.
        $this->get('test-locale', ['Accept-Language' => ''])->assertSeeText('cs');
    }

    public function test_lang_in_the_query_overrides_the_header(): void
    {
        $this->get('test-locale?lang=en', ['Accept-Language' => 'cs'])->assertSeeText('en');
    }

    public function test_a_cache_in_between_is_told_the_answer_depends_on_the_language(): void
    {
        $vary = (string) $this->get('test-locale')->headers->get('Vary');

        $this->assertStringContainsString('Accept-Language', $vary);
    }

    public function test_messages_come_out_in_that_language(): void
    {
        Route::get('test-message', fn (): string => __('auth.denied'));

        $this->get('test-message', ['Accept-Language' => 'cs'])->assertSeeText('Přístup odepřen.');
        $this->get('test-message', ['Accept-Language' => 'en'])->assertSeeText('Access denied.');
    }
}
