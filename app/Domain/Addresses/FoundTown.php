<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

use App\Models\Town;

/** A town as the register names it. One without parts has its own name as the quarter, as most of ours do. */
final readonly class FoundTown
{
    public string $quarter;

    public function __construct(public string $zipCode, public string $town, string $quarter = '')
    {
        $this->quarter = $quarter === '' ? $town : $quarter;
    }

    public static function of(Town $town): self
    {
        return new self($town->zip_code, $town->town, (string) $town->quarter);
    }

    public function isSameAs(self $other): bool
    {
        return [$this->zipCode, $this->town, $this->quarter] === [$other->zipCode, $other->town, $other->quarter];
    }

    /** `Brumov-Bylnice - Bylnice, 76331`; a quarter named as the town is not said twice. */
    public function label(): string
    {
        return $this->town.($this->quarter === $this->town ? '' : ' - '.$this->quarter).', '.$this->zipCode;
    }
}
