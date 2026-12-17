<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

/**
 * Which columns make up the card a row becomes on a narrow screen.
 */
final class Mobile
{
    /** @var list<string> */
    private array $badges = [];

    /** @var list<string> */
    private array $lines = [];

    private function __construct(
        private readonly string $title,
        private readonly ?string $identifier,
    ) {}

    public static function card(string $title, ?string $identifier = null): self
    {
        return new self($title, $identifier);
    }

    public function badges(string ...$columns): self
    {
        $this->badges = array_values($columns);

        return $this;
    }

    public function lines(string ...$columns): self
    {
        $this->lines = array_values($columns);

        return $this;
    }

    /** @return array{title: string, identifier: string|null, badges: list<string>, lines: list<string>} */
    public function toMeta(): array
    {
        return [
            'title' => $this->title,
            'identifier' => $this->identifier,
            'badges' => $this->badges,
            'lines' => $this->lines,
        ];
    }

    /** @return list<string> */
    public function columns(): array
    {
        return array_values(array_filter([$this->title, $this->identifier, ...$this->badges, ...$this->lines]));
    }
}
