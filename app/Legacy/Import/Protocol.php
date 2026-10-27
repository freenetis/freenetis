<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use RuntimeException;

/**
 * Protokol importu (5.8): po krocích, kolik řádků se přečetlo a zapsalo
 * a co změnila která rozhodnutí a deterministické převody.
 */
final class Protocol
{
    public const array HEADERS = ['krok', 'přečteno', 'zapsáno', 'změněno', 's'];

    /** @param  list<StepResult>  $results */
    public static function save(string $path, array $results): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0o750, true) && ! is_dir($directory)) {
            throw new RuntimeException("Adresář {$directory} nejde založit.");
        }

        $steps = [];

        foreach ($results as $result) {
            $steps[$result->step] = $result->toArray();
        }

        file_put_contents($path, json_encode(['steps' => $steps], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    /**
     * @param  list<StepResult>  $results
     * @return list<list<string>>
     */
    public static function rows(array $results): array
    {
        return array_map(static fn (StepResult $result): array => [
            $result->step,
            number_format($result->read, 0, ',', ' '),
            number_format($result->written, 0, ',', ' '),
            number_format(array_sum($result->changes), 0, ',', ' '),
            number_format($result->seconds, 1, ',', ' '),
        ], $results);
    }

    /**
     * @param  list<StepResult>  $results
     * @return list<list<string>> nález, akce a počet řádků — co import změnil
     */
    public static function changes(array $results): array
    {
        $rows = [];

        foreach ($results as $result) {
            foreach ($result->changes as $change => $count) {
                $rows[] = [$change, number_format($count, 0, ',', ' ')];
            }
        }

        return $rows;
    }
}
