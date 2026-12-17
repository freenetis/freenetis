<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

/**
 * One number measured after the conversion: expected and found.
 *
 * Numbers only, never row content: the report is read, stored and
 * forwarded, and the legacy database is a production copy with members'
 * personal data.
 */
final readonly class Measurement
{
    /** Money is compared to the haléř; half a haléř is the threshold, not a tolerance. */
    private const float HALER = 0.005;

    public function __construct(
        public string $code,
        public string $subject,
        public ?float $expected,
        public ?float $measured,
        public ?string $note = null,
    ) {}

    /** Not measured is not a failure: there was nothing to compare against. */
    public function measured(): bool
    {
        return $this->expected !== null && $this->measured !== null;
    }

    public function matches(): bool
    {
        return ! $this->measured() || abs((float) $this->measured - (float) $this->expected) < self::HALER;
    }

    public function difference(): ?float
    {
        return $this->measured() ? (float) $this->measured - (float) $this->expected : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'subject' => $this->subject,
            'expected' => $this->expected,
            'measured' => $this->measured,
            'difference' => $this->difference(),
            'matches' => $this->matches(),
            'note' => $this->note,
        ];
    }
}
