<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Locale\Locales;
use PHPUnit\Framework\TestCase;

final class LocalesTest extends TestCase
{
    private Locales $locales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->locales = new Locales(['cs', 'en'], 'cs');
    }

    public function test_it_takes_the_first_accepted_language_it_knows_by_weight(): void
    {
        $this->assertSame('en', $this->locales->negotiate(null, ['de_DE', 'de', 'en_US', 'en']));
    }

    public function test_it_reads_a_regional_variant_as_its_language_as_the_old_version_did(): void
    {
        $this->assertSame('cs', $this->locales->negotiate(null, ['cs_CZ']));
    }

    public function test_it_lets_an_explicit_lang_win_over_the_header(): void
    {
        $this->assertSame('en', $this->locales->negotiate('en', ['cs_CZ', 'cs']));
    }

    public function test_it_ignores_an_explicit_lang_it_does_not_know(): void
    {
        $this->assertSame('en', $this->locales->negotiate('xx', ['en']));
    }

    public function test_it_falls_back_to_the_default_when_nothing_matches(): void
    {
        $this->assertSame('cs', $this->locales->negotiate(null, ['de', 'fr']));
    }

    public function test_it_does_not_fall_back_to_a_default_that_is_not_allowed(): void
    {
        $this->assertSame('cs', (new Locales(['cs', 'en'], 'de'))->default());
    }
}
