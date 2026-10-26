<?php

declare(strict_types=1);

use App\Support\Locale\Locales;

$locales = new Locales(['cs', 'en'], 'cs');

it('takes the first accepted language it knows, by weight', function () use ($locales): void {
    expect($locales->negotiate(null, ['de_DE', 'de', 'en_US', 'en']))->toBe('en');
});

it('reads a regional variant as its language, as the old version did', function () use ($locales): void {
    expect($locales->negotiate(null, ['cs_CZ']))->toBe('cs');
});

it('lets an explicit lang win over the header', function () use ($locales): void {
    expect($locales->negotiate('en', ['cs_CZ', 'cs']))->toBe('en');
});

it('ignores an explicit lang it does not know', function () use ($locales): void {
    expect($locales->negotiate('xx', ['en']))->toBe('en');
});

it('falls back to the default when nothing matches', function () use ($locales): void {
    expect($locales->negotiate(null, ['de', 'fr']))->toBe('cs');
});

it('does not fall back to a default that is not allowed', function (): void {
    expect((new Locales(['cs', 'en'], 'de'))->default())->toBe('cs');
});
