<?php

declare(strict_types=1);

/**
 * Checks that the dependencies shipped with the application may go out under
 * GPLv3.
 *
 *     php tools/check-licenses.php [installed.json]
 *
 * The path argument is for the test that tries the check on planted packages.
 *
 * FreenetIS is `GPL-3.0-or-later` (`COPYING`). Dev dependencies are not
 * distributed, so they are skipped. A package with several licences offers a
 * choice: one compatible licence is enough.
 *
 * A licence missing here is a decision to make: add it with a reason, or
 * replace the dependency. `GPL-2.0-only` is absent on purpose, it is not
 * compatible with GPLv3.
 */
const COMPATIBLE = [
    'MIT',
    'BSD-2-Clause',
    'BSD-3-Clause',
    'ISC',
    'Zlib',
    'Apache-2.0',
    'MPL-2.0',
    // Its section 3 lets a copy be taken under any later version of the GPL.
    'LGPL-2.1',
    'LGPL-2.1-only',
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
