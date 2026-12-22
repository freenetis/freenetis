<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Queries;

use App\Domain\Tenants\TenantColor;
use App\Models\Tenant;

/** The colour and the initials a tenant is told by; the initials are its own in the installation, archived ones too. */
final readonly class TenantMark
{
    /** Two or three capital letters or digits. */
    public const string SHORT = '/^[\p{Lu}0-9]{2,3}$/u';

    /** The first letters of the words of a name, or the start of its only word. */
    public function initials(string $name): string
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtoupper($name), $found);
        $words = $found[0];
        $initials = count($words) > 1
            ? implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 3)))
            : mb_substr($words[0] ?? '', 0, 2);
        $initials = str_pad($initials, strlen($initials) + max(0, 2 - mb_strlen($initials)), 'X');

        return preg_match(self::SHORT, $initials) === 1 ? $initials : 'XX';
    }

    public function isFree(string $short, ?Tenant $except = null): bool
    {
        return ! Tenant::withTrashed()->where('short', $short)
            ->when($except, static fn ($others) => $others->whereKeyNot($except?->id))
            ->exists();
    }

    /** The initials of the name, else its first letter and the first free number. */
    public function free(string $name): string
    {
        $initials = $this->initials($name);
        if ($this->isFree($initials)) {
            return $initials;
        }

        $taken = Tenant::withTrashed()->pluck('short')->all();
        $first = mb_substr($initials, 0, 1);
        $numbered = [...array_map(static fn (int $number): string => $first.$number, range(1, 99)), ...array_map(strval(...), range(100, 999))];

        return array_find($numbered, static fn (string $short): bool => ! in_array($short, $taken, true)) ?? $initials;
    }

    /** The first colour the fewest tenants have. */
    public function color(): TenantColor
    {
        $used = [];
        foreach (Tenant::query()->toBase()->pluck('color') as $color) {
            if (is_string($color)) {
                $used[$color] = ($used[$color] ?? 0) + 1;
            }
        }

        $least = TenantColor::Indigo;

        foreach (TenantColor::cases() as $color) {
            if (($used[$color->value] ?? 0) < ($used[$least->value] ?? 0)) {
                $least = $color;
            }
        }

        return $least;
    }
}
