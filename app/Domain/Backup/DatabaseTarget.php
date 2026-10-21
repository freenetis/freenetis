<?php

declare(strict_types=1);

namespace App\Domain\Backup;

/** Databáze, ze které se zálohuje a do které se obnovuje. */
final readonly class DatabaseTarget
{
    public function __construct(
        public string $host,
        public string $port,
        public string $username,
        public string $password,
        public string $database,
    ) {}

    /** @param array<string, mixed> $connection konfigurace z `config/database.php` */
    public static function fromConfig(array $connection): self
    {
        return new self(
            self::text($connection, 'host', '127.0.0.1'),
            self::text($connection, 'port', '5432'),
            self::text($connection, 'username', ''),
            self::text($connection, 'password', ''),
            self::text($connection, 'database', ''),
        );
    }

    /** @param array<string, mixed> $connection */
    private static function text(array $connection, string $key, string $default): string
    {
        $value = $connection[$key] ?? null;

        return is_scalar($value) ? (string) $value : $default;
    }
}
