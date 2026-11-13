<?php

declare(strict_types=1);

/**
 * Hlídá, že závislosti, které jdou s aplikací ven, smí jít pod GPLv3 (P8).
 *
 *     php tools/check-licenses.php [installed.json]
 *
 * Bez argumentu se čte `vendor/composer/installed.json`; cestu bere test,
 * který kontrolu samotnou zkouší na nastrčených balíčcích.
 *
 * FreenetIS je `GPL-3.0-or-later` (`COPYING`). Vývojové závislosti se
 * nedistribuují, takže se nekontrolují. Balíček s víc licencemi je nabízí
 * na výběr — stačí, když se dá použít pod jednou z nich.
 *
 * Licence, která tu není, neznamená zákaz, ale rozhodnutí: přidat ji sem
 * s důvodem, nebo závislost nahradit. `GPL-2.0-only` tu záměrně chybí —
 * s GPLv3 slučitelná není.
 */
const COMPATIBLE = [
    'MIT',
    'BSD-2-Clause',
    'BSD-3-Clause',
    'ISC',
    'Zlib',
    'Apache-2.0',
    'MPL-2.0',
    'LGPL-2.1-or-later',
    'LGPL-3.0-only',
    'LGPL-3.0-or-later',
    'GPL-2.0-or-later',
    'GPL-3.0-only',
    'GPL-3.0-or-later',
];

$path = isset($argv[1]) && is_string($argv[1]) ? $argv[1] : __DIR__.'/../vendor/composer/installed.json';
$installed = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

if (! is_array($installed) || ! is_array($installed['packages'] ?? null)) {
    echo "CHYBA: {$path} chybí nebo není seznam balíčků — nejdřív composer install\n";
    exit(1);
}

$development = is_array($installed['dev-package-names'] ?? null) ? $installed['dev-package-names'] : [];
$errors = [];
$checked = 0;

foreach ($installed['packages'] as $package) {
    if (! is_array($package) || in_array($package['name'] ?? null, $development, true)) {
        continue;
    }

    $checked++;
    $licenses = is_array($package['license'] ?? null) ? $package['license'] : [];

    if (array_intersect($licenses, COMPATIBLE) === []) {
        $errors[] = sprintf('%s — %s', (string) ($package['name'] ?? '?'), $licenses === [] ? 'bez licence' : implode(' | ', $licenses));
    }
}

foreach ($errors as $error) {
    echo "CHYBA: {$error}\n";
}

echo sprintf("\nkontrola licencí: %d závislostí, %d bez licence slučitelné s GPLv3\n", $checked, count($errors));

exit($errors === [] ? 0 : 1);
