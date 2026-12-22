<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

/** An address a search offers, as the fields of a form take it. */
final readonly class FoundAddress
{
    public const string OURS = 'ours';

    public const string REGISTER = 'register';

    /** @param  array<string, array{value: bool|int|string|null, label?: string}>  $values */
    public function __construct(public string $label, public string $source, public array $values) {}
}
