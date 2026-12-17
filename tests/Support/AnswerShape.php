<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The shape of an answer: key names and value types, without the values.
 *
 * Objects in the schema are open, so a renamed or vanished key passes it;
 * a captured answer says what really appeared, and this compares the two
 * without the values that differ between data sets.
 *
 * `null` matches anything: an empty value in one data set says nothing
 * about the shape.
 */
final class AnswerShape
{
    /** @return array<string, mixed>|string */
    public static function of(mixed $value): array|string
    {
        if (is_array($value)) {
            return array_is_list($value)
                ? ['[]' => $value === [] ? 'prázdné' : self::of($value[0])]
                : self::ofMap($value);
        }

        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_float($value) => 'float',
            default => 'string',
        };
    }

    /** @return list<string> places where the shapes differ */
    public static function differences(mixed $captured, mixed $live, string $path = ''): array
    {
        $expected = self::of($captured);
        $actual = self::of($live);

        if (is_string($expected) || is_string($actual)) {
            return self::leaf($expected, $actual, $path);
        }

        $differences = [];

        foreach (array_unique([...array_keys($expected), ...array_keys($actual)]) as $key) {
            $where = $path === '' ? (string) $key : $path.'.'.$key;

            if (! array_key_exists($key, $expected)) {
                $differences[] = $where.' je navíc';
            } elseif (! array_key_exists($key, $actual)) {
                $differences[] = $where.' chybí';
            } else {
                array_push($differences, ...self::differences(
                    self::at($captured, $key),
                    self::at($live, $key),
                    $where,
                ));
            }
        }

        return $differences;
    }

    /**
     * @param  array<string, mixed>|string  $expected
     * @param  array<string, mixed>|string  $actual
     * @return list<string>
     */
    private static function leaf(array|string $expected, array|string $actual, string $path): array
    {
        if ($expected === $actual || $expected === 'null' || $actual === 'null') {
            return [];
        }

        if (is_array($expected) || is_array($actual)) {
            return [sprintf('%s je %s, zachycený byl %s', $path, is_array($actual) ? 'složený' : $actual, is_array($expected) ? 'složený' : $expected)];
        }

        // Counts come from the database as a number or as text; the contract
        // allows both.
        $numbers = ['int', 'float', 'string'];

        return in_array($expected, $numbers, true) && in_array($actual, $numbers, true)
            ? []
            : [sprintf('%s je %s, zachycený byl %s', $path, $actual, $expected)];
    }

    private static function at(mixed $value, int|string $key): mixed
    {
        if (! is_array($value)) {
            return null;
        }

        return $key === '[]' ? ($value[0] ?? null) : ($value[$key] ?? null);
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<string, mixed>
     */
    private static function ofMap(array $value): array
    {
        $shape = [];

        foreach ($value as $key => $item) {
            $shape[(string) $key] = self::of($item);
        }

        ksort($shape);

        return $shape;
    }
}
