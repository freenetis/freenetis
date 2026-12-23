<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

/**
 * The part of a field's rules the frontend checks while the reader types. Everything else (`unique`, `exists`,
 * a rule object) stays with the backend and reaches the frontend as a 422.
 */
final class RuleDescription
{
    /**
     * @param  list<mixed>  $rules
     * @return array<string, bool|int|float>
     */
    public static function of(array $rules, bool $counted, bool $alwaysRequired = true): array
    {
        $described = $alwaysRequired ? ['required' => false] : [];
        $lower = $counted ? 'min_length' : 'min';
        $upper = $counted ? 'max_length' : 'max';

        foreach ($rules as $rule) {
            if (! is_string($rule)) {
                continue;
            }

            [$name, $argument] = array_pad(explode(':', $rule, 2), 2, '');
            $bounds = array_map(self::number(...), explode(',', $argument));

            match ($name) {
                'required' => $described['required'] = true,
                'confirmed' => $described['confirmed'] = true,
                'min' => $described[$lower] = $bounds[0],
                'max' => $described[$upper] = $bounds[0],
                'size' => $described = [...$described, $lower => $bounds[0], $upper => $bounds[0]],
                'between' => $described = [...$described, $lower => $bounds[0], $upper => $bounds[1] ?? $bounds[0]],
                default => null,
            };
        }

        return $described;
    }

    private static function number(string $text): int|float
    {
        return str_contains($text, '.') ? (float) $text : (int) $text;
    }
}
