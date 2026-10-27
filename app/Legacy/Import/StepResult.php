<?php

declare(strict_types=1);

namespace App\Legacy\Import;

/**
 * Protokol jednoho kroku: kolik řádků se přečetlo a zapsalo a kolik jich
 * změnil který nález. Jen počty — protokol se čte a přeposílá.
 */
final readonly class StepResult
{
    /** @param  array<string, int>  $changes  nález (kód, místo, akce) => řádků */
    public function __construct(
        public string $step,
        public int $read,
        public int $written,
        public array $changes,
        public float $seconds,
    ) {}

    /** @param  array<mixed>  $saved */
    public static function fromArray(string $step, array $saved): self
    {
        $changes = [];

        foreach (is_array($saved['changes'] ?? null) ? $saved['changes'] : [] as $key => $count) {
            $changes[(string) $key] = is_int($count) ? $count : 0;
        }

        return new self(
            $step,
            is_int($saved['read'] ?? null) ? $saved['read'] : 0,
            is_int($saved['written'] ?? null) ? $saved['written'] : 0,
            $changes,
            is_float($saved['seconds'] ?? null) || is_int($saved['seconds'] ?? null) ? (float) $saved['seconds'] : 0.0,
        );
    }

    /** @return array{read: int, written: int, changes: array<string, int>, seconds: float} */
    public function toArray(): array
    {
        return ['read' => $this->read, 'written' => $this->written, 'changes' => $this->changes, 'seconds' => round($this->seconds, 1)];
    }
}
