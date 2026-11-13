<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

/**
 * Jméno oprávnění ze staré trojice sekce × hodnota × akce (5.5).
 *
 * Totéž pravidlo, podle kterého vznikl katalog (`docs/permissions/rules.py`),
 * jen tady nad živými daty: katalog se staví jednou u vývojáře, převod běží
 * u každé instalace. Kdyby se obě strany rozešly, udělila by se oprávnění,
 * která nikdo nekontroluje — test je proto měří proti sobě.
 *
 * Jméno nese **sekci i hodnotu**: sedmnáct hodnot se opakuje ve víc sekcích
 * a `Members_Controller` × `members` je jiné právo než `Notifications_Controller`
 * × `members`. Sekce se vynechá jen tam, kde se s hodnotou kryje.
 */
final class PermissionName
{
    /**
     * `Dns_Contoller` je překlep v dokumentaci (`axo_doc.xml`), ne náš;
     * živá data ho nemají a `rules.py` ho opravuje podle nich. Odřezává se
     * tu jen proto, aby pravidlo bylo stejné na obou stranách.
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
     * `view_all` → akce `view` na cizí, `view_own` → na vlastní záznamy.
     *
     * Hodnota bez přípony `_all`/`_own` je celá akcí: udělení se nesmí
     * ztratit proto, že instalace má v `aco` něco, co tenhle tvar nemá.
     * **Tady se generátor katalogu liší** — `build.py` odřízne poslední
     * podtržítko bez ohledu na to, co za ním je, a na hodnotě bez
     * podtržítka spadne. V produkci je jen osm standardních hodnot, takže
     * se obě strany potkávají; jiná instalace dostane jméno navíc, ne
     * udělení míň.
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
