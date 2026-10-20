<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

/**
 * Jen nová aplikace. Stará Kohana se neupravuje — běží dál beze změny.
 */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        earlyReturn: true,
    );
