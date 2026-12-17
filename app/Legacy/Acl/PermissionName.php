<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

/**
 * Builds a permission name from the legacy triple section × value × action.
 *
 * The same rule that built the catalogue (`docs/permissions/rules.py`),
 * here over live data; if the two sides diverged, permissions nobody
 * checks would be granted, so a test measures them against each other.
 *
 * The name carries both section and value: seventeen values repeat across
 * sections, and `Members_Controller` × `members` is a different right than
 * `Notifications_Controller` × `members`. The section is left out only
 * where it equals the value.
 */
final class PermissionName
{
    /**
     * `Dns_Contoller` is a typo in the legacy documentation (`axo_doc.xml`);
     * live data do not have it and `rules.py` fixes it after them. It is cut
     * here only to keep the rule the same on both sides.
     */
    private const array SECTION_TAILS = ['_Controller', '_Contoller'];

    private const string SUFFIX_OWN = 'own';

    public static function of(string $section, string $value, string $action, bool $own): string
    {
        $resource = self::resource($section);
        $value = mb_strtolower($value);
        $parts = $resource === $value ? [$resource] : [$resource, $value];
        $parts[] = $action;

        if ($own) {
            $parts[] = self::SUFFIX_OWN;
        }

        return implode('.', $parts);
    }

    /**
     * `view_all` is the action `view` on others' records, `view_own` on one's own.
     *
     * A value without the `_all`/`_own` suffix is the action as a whole, so
     * a grant is not lost over an unusual `aco` value. The catalogue generator
     * differs here: `build.py` cuts at the last underscore whatever follows
     * and fails on a value without one. Production has only the eight standard
     * values, so both sides meet; another installation gets an extra name,
     * not a missing grant.
     *
     * @return array{string, bool}
     */
    public static function action(string $aco): array
    {
        $cut = mb_strrpos($aco, '_');

        if ($cut === false) {
            return [$aco, false];
        }

        $suffix = mb_substr($aco, $cut + 1);

        return in_array($suffix, [self::SUFFIX_OWN, 'all'], true)
            ? [mb_substr($aco, 0, $cut), $suffix === self::SUFFIX_OWN]
            : [$aco, false];
    }

    private static function resource(string $section): string
    {
        foreach (self::SECTION_TAILS as $tail) {
            if (str_ends_with($section, $tail)) {
                $section = mb_substr($section, 0, -mb_strlen($tail));

                break;
            }
        }

        return mb_strtolower($section);
    }
}
