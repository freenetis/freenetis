<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

/**
 * Co přijmou typy `inet`, `macaddr` a `cidr` v Postgresu.
 *
 * MariaDB 10.1 nemá funkci, která by odpovídala právě jim (`INET_ATON`
 * vezme i `127.1`), takže se hodnoty ověřují tady.
 */
final class AddressFormat
{
    public static function isIp(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * Začátek IPv6 adresy, kterému chybí zbytek: doplní se dvojtečkami do
     * konce. `2a05:2100:87a0:` prefix je, `192.168.10.1:80` ne.
     */
    public static function isIpv6Prefix(string $value): bool
    {
        return filter_var(rtrim($value, ':').'::', FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    }

    /** Zápisy, které `macaddr` přijme: `08:00:2b:01:02:03`, `08-00-…`, `0800.2b01.0203`, `08002b010203` … */
    public static function isMac(string $value): bool
    {
        return preg_match('/^[0-9a-f]{2}([:-])(?:[0-9a-f]{2}\1){4}[0-9a-f]{2}$/i', $value) === 1
            || preg_match('/^[0-9a-f]{6}[:-]?[0-9a-f]{6}$/i', $value) === 1
            || preg_match('/^[0-9a-f]{4}([.-])[0-9a-f]{4}\1[0-9a-f]{4}$/i', $value) === 1;
    }

    /**
     * Síť z adresy a masky, jak ji staré tabulky drží ve dvou sloupcích.
     * `cidr` odmítne síť s nastavenými bity hostitele (`10.0.0.5/24`).
     */
    public static function isNetwork(string $address, string $mask): bool
    {
        $network = ip2long($address);
        $bits = ip2long($mask);

        if ($network === false || $bits === false || ! self::isIp($address)) {
            return false;
        }

        $inverted = ~$bits & 0xFFFFFFFF;

        // Maska musí být souvislá řada jedniček zleva: po inverzi 0…01…1.
        return ($inverted & ($inverted + 1)) === 0 && ($network & $inverted) === 0;
    }
}
