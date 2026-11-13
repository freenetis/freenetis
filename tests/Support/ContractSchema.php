<?php

declare(strict_types=1);

namespace Tests\Support;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\ValidationResult;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Assert;
use RuntimeException;

/**
 * Zmrazený tvar odpovědí, proti kterému se nová verze měří.
 *
 * Schémata vznikají ze zod definic ve frontendu a kopii vedle testů dělá
 * `python3 docs/contract/build.py`. Kopie je tu proto, že pipeline
 * backendu frontendový repozitář nevidí; že se od předlohy neliší,
 * hlídá `ContractSchemaTest`.
 */
final class ContractSchema
{
    public const string DIRECTORY = __DIR__.'/../Contract/schema';

    /**
     * Předloha s kontraktem — v pipeline nemusí být vůbec.
     *
     * Frontend nové verze nemusí stát v hlavním checkoutu: na `main` je
     * produkce proti staré verzi, přepis se dělá na `develop-laravel`,
     * klidně ve worktree vedle. `FREENETIS_FRONTEND` řekne kde.
     */
    public static function source(): string
    {
        $frontend = getenv('FREENETIS_FRONTEND');

        return is_string($frontend) && $frontend !== ''
            ? rtrim($frontend, '/').'/contract/schema'
            : __DIR__.'/../../../Freenetis/frontend/contract/schema';
    }

    /**
     * Verze kontraktu, kterou schémata v adresáři nesou (`$id`).
     *
     * Vedlejší checkout frontendu může stát na kterékoli větvi — na `main`
     * je produkce proti staré verzi, kontrakt přepisu je na `develop-laravel`
     * —, takže se předloha porovnává jen tehdy, když mluví o témž kontraktu.
     */
    public static function versionOf(string $directory): ?string
    {
        $file = $directory.'/envelope.json';

        if (! is_file($file)) {
            return null;
        }

        $schema = json_decode((string) file_get_contents($file), true);
        $id = is_array($schema) && is_string($schema['$id'] ?? null) ? $schema['$id'] : '';

        return preg_match('#/contract/([^/]+)/#', $id, $matches) === 1 ? $matches[1] : null;
    }

    /** @param  mixed  $payload  Hotový JSON jako řetězec, nebo data k zakódování. */
    public static function assertMatches(string $name, mixed $payload, string $message = ''): void
    {
        $result = (new Validator)->validate(
            self::asJson($payload),
            self::read($name),
        );

        Assert::assertTrue($result->isValid(), trim($message."\n".self::explain($result)));
    }

    private static function explain(ValidationResult $result): string
    {
        $error = $result->error();

        if (! $error instanceof ValidationError) {
            return '';
        }

        return json_encode(
            (new ErrorFormatter)->format($error),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ) ?: '';
    }

    private static function read(string $name): \stdClass
    {
        $path = self::DIRECTORY.'/'.$name.'.json';

        if (! is_file($path)) {
            throw new RuntimeException("Schéma `{$name}` neexistuje: {$path}");
        }

        // Bez `true`: `{}` ve schématu musí zůstat objektem, jinak z něj
        // po cestě přes pole vznikne `[]` a validátor ho odmítne.
        return (object) self::withoutStringKeyNames(json_decode((string) file_get_contents($path)));
    }

    /**
     * Zahodí `propertyNames: {type: "string"}`.
     *
     * V JSON je jméno vlastnosti řetězec vždycky, takže to pravidlo
     * nic neomezuje. V PHP ale `{"1": "…"}` projde přes `get_object_vars()`
     * a klíč `"1"` se stane číslem — validátor pak odmítne i odpověď,
     * kterou stará verze posílá každý den a frontend ji vykresluje.
     * Ověřeno na zachycené odpovědi: padá na ní stejně.
     */
    private static function withoutStringKeyNames(mixed $schema): mixed
    {
        if (is_array($schema)) {
            return array_map(self::withoutStringKeyNames(...), $schema);
        }

        if (! $schema instanceof \stdClass) {
            return $schema;
        }

        $names = $schema->propertyNames ?? null;

        if ($names instanceof \stdClass && (array) $names === ['type' => 'string']) {
            unset($schema->propertyNames);
        }

        foreach (get_object_vars($schema) as $key => $value) {
            $schema->{$key} = self::withoutStringKeyNames($value);
        }

        return $schema;
    }

    /**
     * Pole z PHP se musí stát objektem, jinak validátor mapu nepozná.
     *
     * Hotový JSON se proto předává jako řetězec: `{}` v něm zůstane mapou,
     * kdežto přes pole by se z něj stalo `[]` a tvar by se tím změnil.
     */
    private static function asJson(mixed $payload): mixed
    {
        return is_string($payload)
            ? json_decode($payload)
            : json_decode((string) json_encode($payload));
    }
}
