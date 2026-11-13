<?php

declare(strict_types=1);

namespace App\Support\Settings;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Nastavení aplikace — typovaně, nad tabulkou `settings` (5.5).
 *
 * Proti `config()` je rozdíl v tom, kdo hodnotu mění: tyhle klíče přenastavuje
 * správce za běhu, takže musí být v databázi. Proti staré `Settings::get()`
 * je rozdíl v tom, že vrací typ, ne text, a neznámý klíč ohlásí.
 */
final class Settings
{
    /** @var array<string, bool|int|string>|null */
    private ?array $values = null;

    public function __construct(private readonly SettingCatalogue $catalogue) {}

    public function bool(string $key): bool
    {
        return (bool) $this->valueOf($key, SettingType::Bool);
    }

    public function int(string $key): int
    {
        return (int) $this->valueOf($key, SettingType::Int);
    }

    public function string(string $key): string
    {
        return (string) $this->valueOf($key, SettingType::String);
    }

    public function set(string $key, bool|int|string $value): void
    {
        $definition = $this->catalogue->get($key);
        $stored = $definition->type->toStorage($value);

        if ($definition->secret) {
            $stored = Crypt::encryptString($stored);
        }

        DB::table('settings')->upsert(
            [['name' => $key, 'value' => $stored, 'updated_at' => now()]],
            ['name'],
            ['value', 'updated_at'],
        );

        $this->forget();
    }

    /** Zahodí načtené hodnoty; další čtení sáhne do databáze. */
    public function forget(): void
    {
        $this->values = null;
    }

    private function valueOf(string $key, SettingType $expected): bool|int|string
    {
        $definition = $this->catalogue->get($key);

        if ($definition->type !== $expected) {
            throw new InvalidArgumentException(
                "Nastavení `{$key}` je `{$definition->type->value}`, ne `{$expected->value}`."
            );
        }

        return $this->load()[$key] ?? $definition->default;
    }

    /** @return array<string, bool|int|string> */
    private function load(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $values = [];
        foreach (DB::table('settings')->pluck('value', 'name') as $name => $value) {
            $key = (string) $name;
            if (! $this->catalogue->has($key) || ! is_string($value)) {
                continue;
            }

            $definition = $this->catalogue->get($key);
            $stored = $value;

            if ($definition->secret) {
                try {
                    $stored = Crypt::decryptString($stored);
                } catch (DecryptException $failed) {
                    throw new RuntimeException("Nastavení `{$key}` nejde rozšifrovat; `APP_KEY` je jiný, než když se ukládalo.", $failed->getCode(), previous: $failed);
                }
            }

            try {
                $values[$key] = $definition->type->fromStorage($stored);
            } catch (InvalidArgumentException $wrongType) {
                throw new InvalidArgumentException("Nastavení `{$key}`: ".$wrongType->getMessage(), $wrongType->getCode(), previous: $wrongType);
            }
        }

        return $this->values = $values;
    }
}
