<?php

declare(strict_types=1);

/**
 * Syntaxe, která v Postgresu neexistuje, nebo tam znamená něco jiného.
 *
 * Používá to dvakrát: `check-conventions.php` ji hledá v novém kódu
 * a `count-mysql-sql.php` ji počítá ve staré verzi, aby čísla v katalogu
 * `docs/porting/postgres-traps.md` a pravidla kontroly měřila totéž.
 *
 * - `instead` je to, co se píše místo toho; `ambiguous` znamená, že vzor má
 *   i nevinné použití (`MONTH (1-12)` v popisku, `IF` v české větě), takže
 *   se hlásí jen v řetězci, který vypadá jako dotaz.
 * - `legacyOk` je pravda u syntaxe, kterou `app/Legacy` opravdu potřebuje:
 *   ta vrstva se ptá staré databáze MySQL.
 *
 * @return array<string, array{pattern: string, instead: string, ambiguous?: true, legacyOk?: true}>
 */
return [
    'IFNULL()' => ['pattern' => '/IFNULL\s*\(/i', 'instead' => 'COALESCE()'],
    'GROUP_CONCAT()' => ['pattern' => '/GROUP_CONCAT\s*\(/i', 'instead' => "string_agg(x::text, ',' ORDER BY …)"],
    'INET_ATON()/INET_NTOA()' => ['pattern' => '/INET_[AN]TO[NA]\s*\(/i', 'instead' => 'typ `inet` sám, nebo `masklen()`, `network()`, `broadcast()`'],
    'CURDATE()' => ['pattern' => '/CURDATE\s*\(/i', 'instead' => 'CURRENT_DATE'],
    'SUBSTRING_INDEX()' => ['pattern' => '/SUBSTRING_INDEX\s*\(/i', 'instead' => '`split_part()` jen pro n = 1, jinak `(array_agg(x ORDER BY y))[1]`'],
    'UNIX_TIMESTAMP()' => ['pattern' => '/UNIX_TIMESTAMP\s*\(/i', 'instead' => 'EXTRACT(EPOCH FROM …)'],
    'FROM_UNIXTIME()' => ['pattern' => '/FROM_UNIXTIME\s*\(/i', 'instead' => 'to_timestamp()'],
    'DATE_FORMAT()' => ['pattern' => '/DATE_FORMAT\s*\(/i', 'instead' => 'to_char() — jiný jazyk formátu'],
    'STR_TO_DATE()' => ['pattern' => '/STR_TO_DATE\s*\(/i', 'instead' => 'to_date()'],
    'DATEDIFF()' => ['pattern' => '/DATEDIFF\s*\(/i', 'instead' => 'rozdíl dat (`a::date - b::date`)'],
    'DATE_ADD()/DATE_SUB()' => ['pattern' => '/DATE_(?:ADD|SUB)\s*\(/i', 'instead' => "± INTERVAL '…', u vázané hodnoty `? * INTERVAL '1 day'`"],
    'FIND_IN_SET()' => ['pattern' => '/FIND_IN_SET\s*\(/i', 'instead' => "x = ANY(string_to_array(s, ','))"],
    'ON DUPLICATE KEY UPDATE' => ['pattern' => '/ON\s+DUPLICATE\s+KEY/i', 'instead' => 'ON CONFLICT (…) DO UPDATE'],
    'AUTO_INCREMENT' => ['pattern' => '/AUTO_INCREMENT/i', 'instead' => 'identita sloupce, hodnotu vrací RETURNING', 'ambiguous' => true],
    'LAST_INSERT_ID()' => ['pattern' => '/LAST_INSERT_ID\s*\(/i', 'instead' => 'RETURNING id'],
    'proměnná @x :=' => ['pattern' => '/@[A-Za-z_][A-Za-z_0-9]*\s*:=/', 'instead' => 'rekurzivní CTE (`WITH RECURSIVE`)'],
    'COLLATE utf8_*' => ['pattern' => '/COLLATE\s+utf8/i', 'instead' => 'typ `citext` nebo `ILIKE`; kolace `cs-CZ-x-icu` řadí, ale na velikost písmen se dívá', 'legacyOk' => true],
    'MONTH()/YEAR()' => ['pattern' => '/\b(?:MONTH|YEAR)\s*\(/i', 'instead' => 'EXTRACT(MONTH FROM …), která vrací `numeric`', 'ambiguous' => true, 'legacyOk' => true],
    'RAND()' => ['pattern' => '/\bRAND\s*\(\s*\)/i', 'instead' => 'random()', 'ambiguous' => true],
    'IF(a, b, c)' => ['pattern' => '/(?<![_A-Za-z.])IF\s*\(/i', 'instead' => 'CASE WHEN a THEN b ELSE c END', 'ambiguous' => true],
    'LIMIT a, b' => ['pattern' => '/LIMIT\s+[^\s,;]+\s*,/i', 'instead' => 'LIMIT b OFFSET a', 'ambiguous' => true],
    'INTERVAL n UNIT' => ['pattern' => '/INTERVAL\s+[^\s\']+\s+(?:DAY|MONTH|YEAR|HOUR|MINUTE|SECOND|WEEK)/i', 'instead' => "INTERVAL 'n unit', u vázané hodnoty `? * INTERVAL '1 minute'`", 'ambiguous' => true],
    'zpětný apostrof' => ['pattern' => '/`/', 'instead' => 'dvojité uvozovky', 'ambiguous' => true, 'legacyOk' => true],
];
