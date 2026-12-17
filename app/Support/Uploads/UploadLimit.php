<?php

declare(strict_types=1);

namespace App\Support\Uploads;

/**
 * The largest file this server takes, in bytes; zero when nothing limits it.
 *
 * A file travels inside a request, so the smaller of PHP's two caps decides.
 */
final class UploadLimit
{
    public function bytes(): int
    {
        return self::smallest((string) ini_get('upload_max_filesize'), (string) ini_get('post_max_size'));
    }

    /** The smallest of the ini sizes that limit anything. */
    public static function smallest(string ...$sizes): int
    {
        $caps = array_filter(array_map(self::iniBytes(...), $sizes));

        return $caps === [] ? 0 : min($caps);
    }

    /** An ini size such as "16M" in bytes. */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
