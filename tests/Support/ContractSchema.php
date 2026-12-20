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
 * The frozen shape of the answers the new version is measured against.
 *
 * The schemas come from the zod definitions of the frontend, whose
 * `npm run contract:build` writes them; they are copied beside the tests
 * because the backend's pipeline does not see the frontend's repository;
 * `ContractSchemaTest` watches that the copy says what the source does.
 */
final class ContractSchema
{
    public const string DIRECTORY = __DIR__.'/../Contract/schema';

    /**
     * The source of the contract, which a pipeline may not have at all.
     *
     * The frontend of the new version need not stand in the main checkout:
     * `main` is production against the old version and the rewrite is on
     * `develop-laravel`, perhaps in a worktree; `FREENETIS_FRONTEND` says where.
     */
    public static function source(): string
    {
        $frontend = getenv('FREENETIS_FRONTEND');

        return is_string($frontend) && $frontend !== ''
            ? rtrim($frontend, '/').'/contract/schema'
            : __DIR__.'/../../../Freenetis/frontend/contract/schema';
    }

    /** The copies of the schemas of `/app/v1`, each describing a whole answer; read as `app/{name}`. */
    public const string APP_DIRECTORY = self::DIRECTORY.'/app';

    /** Where the frontend generates the schemas of `/app/v1`, which a pipeline may not have beside it. */
    public static function appSource(): string
    {
        $frontend = getenv('FREENETIS_FRONTEND');

        return (is_string($frontend) && $frontend !== ''
            ? rtrim($frontend, '/')
            : dirname(__DIR__, 3).'/freenetis-frontend-laravel').'/contract/app/schema';
    }

    /**
     * The version of the contract the schemas of a directory carry (`$id`).
     *
     * The frontend's checkout may stand on any branch, so the source is
     * compared only when it speaks of the same contract.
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

    /** @param  mixed  $payload  finished JSON as a string, or data to encode */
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
            throw new RuntimeException("The schema `{$name}` does not exist: {$path}");
        }

        // Without `true`, because `{}` of a schema has to stay an object for the validator.
        return (object) self::withoutStringKeyNames(json_decode((string) file_get_contents($path)));
    }

    /**
     * Drops `propertyNames: {type: "string"}`.
     *
     * A property name is always a string in JSON, so the rule limits
     * nothing; in PHP the key `"1"` turns into a number on its way through
     * `get_object_vars()` and the validator then refuses an answer the old
     * version sends every day, which a captured answer has shown.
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
     * A PHP array has to become an object, or the validator does not know a map.
     *
     * Finished JSON is therefore handed over as a string: its `{}` stays a
     * map, while through an array it would become `[]`.
     */
    private static function asJson(mixed $payload): mixed
    {
        return is_string($payload)
            ? json_decode($payload)
            : json_decode((string) json_encode($payload));
    }
}
