<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

/**
 * Jedno změřené číslo po převodu: co se čekalo a co v nové databázi je.
 *
 * Nese jen čísla, nikdy obsah řádků — report se čte, ukládá a přeposílá,
 * a stará databáze je kopie produkce s osobními údaji členů.
 */
final readonly class Measurement
{
    /** Peníze se porovnávají na haléř; půlhaléř je práh, ne tolerance. */
    private const float HALER = 0.005;

    public function __construct(
        public string $code,
        public string $subject,
        public ?float $expected,
        public ?float $measured,
        public ?string $note = null,
    ) {}

    /** Nezměřené není chyba — jen se neví, proti čemu by se to porovnávalo. */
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
