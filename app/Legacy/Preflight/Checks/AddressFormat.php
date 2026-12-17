<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

/**
 * What Postgres `inet`, `macaddr` and `cidr` accept. MariaDB 10.1 has no
 * function matching them exactly (`INET_ATON` takes even `127.1`), so
 * values are verified here.
 */
final class AddressFormat
{
    public static function isIp(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * The start of an IPv6 address missing its rest, valid once padded with
     * colons: `2a05:2100:87a0:` is a prefix, `192.168.10.1:80` is not.
     */
    public static function isIpv6Prefix(string $value): bool
    {
        return filter_var(rtrim($value, ':').'::', FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    }

    /** Notations `macaddr` accepts: `08:00:2b:01:02:03`, `08-00-…`, `0800.2b01.0203`, `08002b010203` … */
    public static function isMac(string $value): bool
    {
        return preg_match('/^[0-9a-f]{2}([:-])(?:[0-9a-f]{2}\1){4}[0-9a-f]{2}$/i', $value) === 1
            || preg_match('/^[0-9a-f]{6}[:-]?[0-9a-f]{6}$/i', $value) === 1
            || preg_match('/^[0-9a-f]{4}([.-])[0-9a-f]{4}\1[0-9a-f]{4}$/i', $value) === 1;
    }

    /**
     * A network from address and mask, which legacy tables keep in two
     * columns. `cidr` rejects a network with host bits set (`10.0.0.5/24`).
     */
    public static function isNetwork(string $address, string $mask): bool
    {
        $network = ip2long($address);
        $bits = ip2long($mask);

        if ($network === false || $bits === false || ! self::isIp($address)) {
            return false;
        }

        $inverted = ~$bits & 0xFFFFFFFF;

        // The mask must be a contiguous run of ones from the left: 0…01…1 when inverted.
        return ($inverted & ($inverted + 1)) === 0 && ($network & $inverted) === 0;
    }
}
