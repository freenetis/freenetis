<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\StringKeys;
use PHPUnit\Framework\Assert;

/**
 * Čtení serializované odpovědi v testech.
 *
 * `toUiArray()` vrací `array<string, mixed>`, protože tvar odpovědi
 * popisuje kontraktové schéma, ne typ v PHP. Testy proto do pole nesahají
 * přímo — tohle je jediné místo, kde se mixed zužuje, a dělá to s
 * tvrzením, takže špatný tvar spadne na testu, ne na typové chybě.
 */
final class PayloadReader
{
    /** @param array<string, mixed> $payload */
    private function __construct(private array $payload) {}

    /** @param array<string, mixed> $payload */
    public static function of(array $payload): self
    {
        return new self($payload);
    }

    /** @return array<string, array<string, mixed>> Pole podle jména sloupce. */
    public function fields(): array
    {
        $fields = [];

        foreach ($this->listAt('fields') as $field) {
            $name = $field['name'] ?? null;
            Assert::assertIsString($name, 'Pole gridu nemá jméno.');
            $fields[$name] = $field;
        }

        return $fields;
    }

    /** @return list<string> Jména polí v pořadí, ve kterém odešla. */
    public function fieldNames(): array
    {
        return array_keys($this->fields());
    }

    /** @return list<array<string, mixed>> */
    public function rows(): array
    {
        return $this->listAt('datasource');
    }

    /** @return array<string, mixed> */
    public function row(int $index): array
    {
        $rows = $this->rows();
        Assert::assertArrayHasKey($index, $rows, "Řádek {$index} v odpovědi není.");

        return $rows[$index];
    }

    /** @return array<string, mixed> */
    public function mapAt(string $key): array
    {
        $value = $this->payload[$key] ?? null;
        Assert::assertIsArray($value, "Klíč `{$key}` není objekt.");

        $map = [];

        foreach ($value as $name => $item) {
            $map[(string) $name] = $item;
        }

        return $map;
    }

    public function integerIn(string $key, string $inner): int
    {
        $value = $this->mapAt($key)[$inner] ?? null;
        Assert::assertIsNumeric($value, "Klíč `{$key}.{$inner}` není číslo.");

        return (int) $value;
    }

    /** Hodnota na tečkové cestě, např. `inputs.0.data.type`. */
    public function at(string $path): mixed
    {
        return data_get($this->payload, $path);
    }

    public function stringAt(string $path): string
    {
        $value = $this->at($path);
        Assert::assertIsString($value, "Na cestě `{$path}` není řetězec.");

        return $value;
    }

    /** @return array<string, mixed> */
    public function objectAt(string $path): array
    {
        $value = $this->at($path);
        Assert::assertIsArray($value, "Na cestě `{$path}` není objekt.");

        return StringKeys::of($value);
    }

    /** @return list<array<string, mixed>> */
    public function listAt(string $key): array
    {
        $value = $this->at($key);
        Assert::assertIsArray($value, "Klíč `{$key}` není seznam.");

        $items = [];

        foreach ($value as $item) {
            Assert::assertIsArray($item, "Položka v `{$key}` není objekt.");
            /** @var array<string, mixed> $item */
            $items[] = $item;
        }

        return $items;
    }

    /** @param array<string, mixed> $from */
    public static function stringIn(array $from, string $key): string
    {
        $value = $from[$key] ?? null;
        Assert::assertIsString($value, "Klíč `{$key}` není řetězec.");

        return $value;
    }
}
